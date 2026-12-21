<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateAdminPositionsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('admin_positions')) {
            Schema::create('admin_positions', function (Blueprint $t) {
                $t->increments('id');
                $t->string('name', 50)->unique();
                $t->integer('sort')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('admin_position_menus')) {
            Schema::create('admin_position_menus', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('position_id')->index();
                $t->string('menu_key', 80);
                $t->unique(['position_id', 'menu_key']);
            });
        }
        if (!Schema::hasColumn('member', 'position_id')) {
            Schema::table('member', function (Blueprint $t) {
                $t->unsignedInteger('position_id')->nullable()->after('role')->index();
            });
        }

        // ตำแหน่งเดิม (MB/MO/MG ที่ผู้ดูแลใช้อยู่) -> สร้างเป็นตำแหน่ง พร้อมสิทธิ์ทุกเมนู เพื่อไม่ให้ใครเสียสิทธิ์ตอนเริ่มใช้
        $keys = [];
        foreach (config('admin_menu.groups', []) as $g) {
            foreach ($g['items'] as $i) {
                $keys[] = $i['key'];
            }
        }
        $names = array_values(array_unique(array_merge(['MB', 'MO', 'MG'], DB::table('member')->whereNotNull('role')->where('role', '!=', '')->pluck('role')->all())));
        foreach ($names as $i => $n) {
            DB::table('admin_positions')->insertOrIgnore(['name' => $n, 'sort' => $i, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach (DB::table('admin_positions')->whereIn('name', $names)->get() as $p) {
            if (!DB::table('admin_position_menus')->where('position_id', $p->id)->exists()) {
                DB::table('admin_position_menus')->insert(array_map(function ($k) use ($p) {
                    return ['position_id' => $p->id, 'menu_key' => $k];
                }, $keys));
            }
        }
        DB::statement('UPDATE member m JOIN admin_positions p ON p.name = m.role SET m.position_id = p.id WHERE m.position_id IS NULL');
    }

    public function down()
    {
        Schema::dropIfExists('admin_position_menus');
        Schema::dropIfExists('admin_positions');
        if (Schema::hasColumn('member', 'position_id')) {
            Schema::table('member', function (Blueprint $t) {
                $t->dropColumn('position_id');
            });
        }
    }
}
