<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riders', function (Blueprint $t) {
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->timestamp('location_updated_at')->nullable();
            $t->index(['lat', 'lng']);
        });
    }

    public function down(): void
    {
        Schema::table('riders', function (Blueprint $t) {
            $t->dropIndex(['lat', 'lng']);
            $t->dropColumn(['lat', 'lng', 'location_updated_at']);
        });
    }
};
