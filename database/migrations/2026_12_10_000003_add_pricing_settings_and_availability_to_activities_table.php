<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (!Schema::hasColumn('activities', 'pricing_settings')) {
                $table->json('pricing_settings')->nullable()->after('price');
            }
            if (!Schema::hasColumn('activities', 'availability')) {
                $table->json('availability')->nullable()->after('pricing_settings');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (Schema::hasColumn('activities', 'availability')) {
                $table->dropColumn('availability');
            }
            if (Schema::hasColumn('activities', 'pricing_settings')) {
                $table->dropColumn('pricing_settings');
            }
        });
    }
};
