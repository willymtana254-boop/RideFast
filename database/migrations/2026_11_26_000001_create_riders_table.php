<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('national_id');                       // encrypted at rest
            $t->string('national_id_hash', 64)->unique();  // HMAC, for duplicate detection only
            $t->string('plate', 12)->unique();
            $t->string('model', 60)->nullable();
            $t->string('county', 40)->index();
            $t->string('town', 80);
            $t->string('stage', 80)->nullable();           // the boda "stage" / base
            $t->unsignedTinyInteger('experience_years')->default(0);
            $t->unsignedSmallInteger('rate_per_km')->default(0);
            $t->json('services')->nullable();
            $t->text('bio')->nullable();
            $t->string('status', 12)->default('available')->index(); // available | on_trip | offline
            $t->boolean('accepts_mpesa')->default(true);
            $t->boolean('spare_helmet')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('last_active_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('riders'); }
};
