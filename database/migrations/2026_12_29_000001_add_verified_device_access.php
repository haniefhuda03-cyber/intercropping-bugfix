<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('is_admin')->default(false);
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->string('code', 48)->nullable()->unique();
            $table->string('name', 100)->nullable();
        });
        DB::table('devices')->update([
            'code' => DB::raw("CONCAT('legacy-',id)"),
            'name' => DB::raw("CONCAT('Perangkat lama ',id)"),
        ]);
        Schema::create('device_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'device_id']);
        });

        Schema::create('access_events', function (Blueprint $table) {
            $table->id();
            // Retain numeric references even if the account is deleted.
            $table->unsignedBigInteger('actor_id');
            $table->string('action', 32);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_events');
        Schema::dropIfExists('device_user');
        DB::table('devices')->where('code', 'legacy-archive')->delete();
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['code', 'name']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email', 'email_verified_at', 'is_admin']);
        });
    }
};
