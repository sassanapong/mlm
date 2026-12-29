<?php

namespace Tests\Feature;

use App\Services\PromoRightService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * รับ PV จากสิทธิ์โปรเข้าบัญชีตัวเอง
 * ต้องใช้ MariaDB/MySQL ทิ้งได้: ตั้ง PROMO_TEST_DB_HOST (ฐานชื่อ promo_test, user root ไม่มีรหัส)
 * ถ้าไม่ตั้งจะข้าม เพราะเทสต์ลบและสร้างตารางใหม่
 */
class PromoRightTakePvTest extends TestCase
{
    const TABLES = ['customers', 'promo_rights', 'products_cost', 'products_details', 'jang_pv', 'db_code_pv', 'running_counters'];

    protected function setUp(): void
    {
        parent::setUp();

        $host = getenv('PROMO_TEST_DB_HOST');
        if (!$host) {
            $this->markTestSkipped('ต้องตั้ง PROMO_TEST_DB_HOST');
        }

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $host,
            'database.connections.mysql.port' => 3306,
            'database.connections.mysql.database' => 'promo_test',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
            'database.connections.mysql.unix_socket' => '',
        ]);
        DB::purge('mysql');

        foreach (self::TABLES as $t) {
            Schema::dropIfExists($t);
        }
        $this->createTables();
    }

    private function createTables(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->increments('id');
            $t->string('user_name');
            $t->string('qualification_id')->nullable();
            $t->decimal('pv', 12, 2)->nullable();
        });
        Schema::create('promo_rights', function (Blueprint $t) {
            $t->increments('id');
            $t->string('owner_user_name');
            $t->integer('product_id');
            $t->string('promo_type');
            $t->string('source_code_order');
            $t->string('status')->default('held');
            $t->dateTime('expire_at');
            $t->string('used_for_user_name')->nullable();
            $t->string('used_code_order')->nullable();
            $t->dateTime('used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('products_cost', function (Blueprint $t) {
            $t->integer('product_id_fk');
            $t->integer('business_location_id');
            $t->decimal('pv', 12, 2);
        });
        Schema::create('products_details', function (Blueprint $t) {
            $t->integer('product_id_fk');
            $t->integer('lang_id');
            $t->string('product_name');
        });
        Schema::create('jang_pv', function (Blueprint $t) {
            $t->increments('id');
            foreach (['code', 'code_order', 'customer_username', 'to_customer_username', 'customers_username_tranfer', 'position', 'status', 'note_orther'] as $c) {
                $t->string($c)->nullable();
            }
            foreach (['pv_old', 'pv_old_recive', 'pv', 'pv_balance', 'pv_balance_recive'] as $c) {
                $t->decimal($c, 12, 2)->nullable();
            }
            $t->integer('type');
            $t->timestamps();
        });
        Schema::create('db_code_pv', function (Blueprint $t) {
            $t->string('code')->nullable();
        });
        Schema::create('running_counters', function (Blueprint $t) {
            $t->string('prefix')->primary();
            $t->unsignedBigInteger('current_number');
            $t->timestamps();
        });
    }

    private function seedRight(array $override = [], float $productPv = 400): int
    {
        DB::table('customers')->insert(['user_name' => 'OWNER', 'qualification_id' => 'STAR', 'pv' => 100]);
        DB::table('products_cost')->insert(['product_id_fk' => 7, 'business_location_id' => 1, 'pv' => $productPv]);

        return (int) DB::table('promo_rights')->insertGetId(array_merge([
            'owner_user_name' => 'OWNER',
            'product_id' => 7,
            'promo_type' => 'star_upgrade',
            'source_code_order' => 'ON-TEST',
            'status' => 'held',
            'expire_at' => now()->addDays(5),
        ], $override));
    }

    private function ownerPv(): float
    {
        return (float) DB::table('customers')->where('user_name', 'OWNER')->value('pv');
    }

    private function status(int $id): string
    {
        return DB::table('promo_rights')->where('id', $id)->value('status');
    }

    public function test_adds_pv_to_owner_and_logs_type_6()
    {
        $id = $this->seedRight();

        $result = PromoRightService::takeRightPv('OWNER', $id);

        $this->assertSame('success', $result['status'], $result['message']);
        $this->assertSame(500.0, $this->ownerPv());

        $right = DB::table('promo_rights')->where('id', $id)->first();
        $this->assertSame('used', $right->status);
        $this->assertSame('OWNER', $right->used_for_user_name);
        $this->assertNotNull($right->used_at);

        $row = DB::table('jang_pv')->first();
        $this->assertEquals(6, $row->type);
        $this->assertSame('OWNER', $row->customer_username);
        $this->assertSame('OWNER', $row->to_customer_username);
        $this->assertEquals(400, $row->pv);
        $this->assertEquals(100, $row->pv_old);
        $this->assertEquals(500, $row->pv_balance);
        $this->assertSame('Success', $row->status);
    }

    public function test_second_click_adds_nothing()
    {
        $id = $this->seedRight();
        PromoRightService::takeRightPv('OWNER', $id);

        $result = PromoRightService::takeRightPv('OWNER', $id);

        $this->assertSame('fail', $result['status']);
        $this->assertSame(500.0, $this->ownerPv());
        $this->assertSame(1, DB::table('jang_pv')->count());
    }

    public function test_rejects_other_members_right()
    {
        $id = $this->seedRight(['owner_user_name' => 'SOMEONE']);

        $this->assertSame('fail', PromoRightService::takeRightPv('OWNER', $id)['status']);
        $this->assertSame(100.0, $this->ownerPv());
        $this->assertSame('held', $this->status($id));
    }

    public function test_rejects_expired_right()
    {
        $id = $this->seedRight(['expire_at' => now()->subMinute()]);

        $this->assertSame('fail', PromoRightService::takeRightPv('OWNER', $id)['status']);
        $this->assertSame(100.0, $this->ownerPv());
    }

    public function test_rejects_product_without_pv()
    {
        $id = $this->seedRight([], 0);

        $this->assertSame('fail', PromoRightService::takeRightPv('OWNER', $id)['status']);
        $this->assertSame('held', $this->status($id));
    }

    public function test_keeps_right_when_pv_log_fails()
    {
        $id = $this->seedRight();
        Schema::table('jang_pv', function (Blueprint $t) {
            $t->dropColumn('note_orther');
        });

        $this->assertSame('fail', PromoRightService::takeRightPv('OWNER', $id)['status']);
        $this->assertSame('held', $this->status($id));
        $this->assertSame(100.0, $this->ownerPv());
    }

    public function test_active_rights_show_product_pv()
    {
        $this->seedRight();

        $this->assertEquals(400, PromoRightService::activeRights('OWNER')->first()->pv);
    }
}
