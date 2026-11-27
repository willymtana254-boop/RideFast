<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rider_id')->constrained()->cascadeOnDelete();
            $t->string('passenger_name', 80);
            $t->string('passenger_phone', 12);
            $t->string('pickup', 120);
            $t->string('dropoff', 120)->nullable();
            $t->decimal('distance_km', 5, 1)->nullable();
            $t->unsignedInteger('estimated_fare')->nullable();
            $t->string('note', 255)->nullable();
            $t->string('status', 12)->default('pending')->index(); // pending|accepted|declined|completed
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('bookings'); }
};
