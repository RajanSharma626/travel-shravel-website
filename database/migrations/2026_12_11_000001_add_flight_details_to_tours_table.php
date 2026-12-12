<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            if (!Schema::hasColumn('tours', 'has_flights')) {
                $table->boolean('has_flights')->default(false)->after('exclusions');
            }
            if (!Schema::hasColumn('tours', 'flight_details')) {
                $table->json('flight_details')->nullable()->after('has_flights');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            if (Schema::hasColumn('tours', 'flight_details')) {
                $table->dropColumn('flight_details');
            }
            if (Schema::hasColumn('tours', 'has_flights')) {
                $table->dropColumn('has_flights');
            }
        });
    }
};
