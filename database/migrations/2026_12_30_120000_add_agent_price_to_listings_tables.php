<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['hotels', 'tours', 'activities', 'cars'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'agent_price')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->decimal('agent_price', 10, 2)->nullable()->after('price');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['hotels', 'tours', 'activities', 'cars'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'agent_price')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('agent_price');
                });
            }
        }
    }
};
