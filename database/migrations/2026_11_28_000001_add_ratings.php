<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->string('rating_token', 40)->nullable()->unique();
        });

        Schema::table('riders', function (Blueprint $t) {
            $t->decimal('rating_avg', 3, 2)->nullable();
            $t->unsignedInteger('rating_count')->default(0);
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('rider_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->string('comment', 300)->nullable();
            $t->string('reviewer', 40);            // first name only
            $t->boolean('is_hidden')->default(false);
            $t->timestamps();
            $t->index(['rider_id', 'is_hidden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::table('riders', fn (Blueprint $t) => $t->dropColumn(['rating_avg', 'rating_count']));
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropColumn(['accepted_at', 'completed_at', 'rating_token']);
        });
    }
};
