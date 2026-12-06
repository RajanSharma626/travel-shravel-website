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
        Schema::table('master_data_items', function (Blueprint $table) {
            if (!Schema::hasColumn('master_data_items', 'meta')) {
                $table->json('meta')->nullable()->after('code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_data_items', function (Blueprint $table) {
            if (Schema::hasColumn('master_data_items', 'meta')) {
                $table->dropColumn('meta');
            }
        });
    }
};
