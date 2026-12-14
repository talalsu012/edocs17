<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * name_en: الاسم الإنجليزي للترويسة (من mang عند توفره).
 * parent_locked: نقلها مدير النظام يدويًا، فلا يعيد استيراد mang تبعيتها.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
            $table->boolean('parent_locked')->default(false)->after('parent_id');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['name_en', 'parent_locked']);
        });
    }
};
