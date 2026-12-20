<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['hotels', 'tours', 'activities'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'enable_booking')) {
                    $table->boolean('enable_booking')->default(true)->after('is_featured');
                }
                if (!Schema::hasColumn($tableName, 'enable_inquiry')) {
                    $table->boolean('enable_inquiry')->default(true)->after('enable_booking');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['hotels', 'tours', 'activities'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $cols = array_values(array_filter([
                    Schema::hasColumn($tableName, 'enable_booking') ? 'enable_booking' : null,
                    Schema::hasColumn($tableName, 'enable_inquiry') ? 'enable_inquiry' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
