<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ระบบสิทธิ์หลังบ้าน — เพิ่มตาราง/คอลัมน์ใหม่เท่านั้น ไม่แตะข้อมูลเดิม
 */
class CreateAdminPermissionTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name', 100)->unique();
                $table->string('description', 500)->nullable();
                $table->boolean('is_super')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admin_role_permissions')) {
            Schema::create('admin_role_permissions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('admin_role_id');
                $table->string('permission', 100);
                $table->timestamps();
                $table->unique(['admin_role_id', 'permission']);
                $table->index('admin_role_id');
            });
        }

        if (!Schema::hasTable('admin_login_logs')) {
            Schema::create('admin_login_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('member_id')->nullable();
                $table->string('username', 191)->nullable();
                $table->boolean('success')->default(false);
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index('member_id');
                $table->index('created_at');
            });
        }

        if (!Schema::hasColumn('member', 'admin_role_id')) {
            Schema::table('member', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_role_id')->nullable()->after('role');
            });
        }
    }

    public function down()
    {
        // ตั้งใจไม่ drop อะไร เพื่อกันข้อมูลสิทธิ์/ประวัติหายจากการ rollback โดยไม่ตั้งใจ
    }
}
