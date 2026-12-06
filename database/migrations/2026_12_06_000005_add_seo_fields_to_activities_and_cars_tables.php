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
        Schema::table('activities', function (Blueprint $table) {
            if (!Schema::hasColumn('activities', 'seo')) {
                $table->json('seo')->nullable()->after('map_url');
            }
        });

        Schema::table('cars', function (Blueprint $table) {
            if (!Schema::hasColumn('cars', 'seo')) {
                $table->json('seo')->nullable()->after('map_url');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (Schema::hasColumn('activities', 'seo')) {
                $table->dropColumn('seo');
            }
        });

        Schema::table('cars', function (Blueprint $table) {
            if (Schema::hasColumn('cars', 'seo')) {
                $table->dropColumn('seo');
            }
        });
    }
};
