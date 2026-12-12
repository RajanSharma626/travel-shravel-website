<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('module', 20)->index(); // 'hotels' | 'tours'
            $table->foreignId('hotel_id')->nullable()->constrained('hotels')->cascadeOnDelete();
            $table->foreignId('tour_id')->nullable()->constrained('tours')->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40);
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new')->index(); // new | contacted | converted
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_inquiries');
    }
};
