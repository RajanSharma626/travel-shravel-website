<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            if (!Schema::hasColumn('hotels', 'availability')) {
                $table->json('availability')->nullable()->after('seo');
            }
        });

        Schema::table('tours', function (Blueprint $table) {
            if (!Schema::hasColumn('tours', 'availability')) {
                $table->json('availability')->nullable()->after('pricing_settings');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            if (Schema::hasColumn('hotels', 'availability')) {
                $table->dropColumn('availability');
            }
        });

        Schema::table('tours', function (Blueprint $table) {
            if (Schema::hasColumn('tours', 'availability')) {
                $table->dropColumn('availability');
            }
        });
    }
};
