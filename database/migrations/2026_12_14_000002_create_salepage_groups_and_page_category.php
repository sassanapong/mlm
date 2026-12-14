<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalepageGroupsAndPageCategory extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('salepage_groups')) {
            Schema::create('salepage_groups', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('category_id');          // dataset_categories.category_id
                $t->string('name', 100);                      // กลุ่มย่อย (sub lv 2) เช่น กาแฟ 39
                $t->unsignedInteger('sort')->default(0);
                $t->boolean('is_active')->default(1);
                $t->timestamps();
                $t->index('category_id');
            });
        }
        Schema::table('salepages', function (Blueprint $t) {
            if (!Schema::hasColumn('salepages', 'category_id')) {
                $t->unsignedInteger('category_id')->nullable()->index();
            }
            if (!Schema::hasColumn('salepages', 'group_id')) {
                $t->unsignedInteger('group_id')->nullable()->index();
            }
        });
    }

    public function down()
    {
        Schema::table('salepages', function (Blueprint $t) {
            $t->dropColumn(['category_id', 'group_id']);
        });
        Schema::dropIfExists('salepage_groups');
    }
}
