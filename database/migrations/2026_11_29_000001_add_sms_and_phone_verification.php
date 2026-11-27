<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->timestamp('phone_verified_at')->nullable());
        Schema::table('riders', fn (Blueprint $t) => $t->boolean('sms_alerts')->default(true));
    }

    public function down(): void
    {
        Schema::table('riders', fn (Blueprint $t) => $t->dropColumn('sms_alerts'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('phone_verified_at'));
    }
};
