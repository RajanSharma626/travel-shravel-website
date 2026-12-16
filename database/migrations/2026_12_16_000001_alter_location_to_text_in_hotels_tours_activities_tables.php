<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['hotels', 'tours', 'activities'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('location')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['hotels', 'tours', 'activities'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('location', 255)->nullable()->change();
            });
        }
    }
};
