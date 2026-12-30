<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sensors', function (Blueprint $table) {
            $table->foreignId('device_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('message_id', 80)->collation('ascii_bin')->charset('ascii')->nullable();
            $table->unsignedTinyInteger('schema_version')->default(1);
            $table->dateTime('measured_at')->nullable();
            $table->dateTime('received_at', 6)->nullable();
            $table->dateTime('waktu_kirim')->nullable()->change();
        });

        if (DB::table('sensors')->exists()) {
            $archive = DB::table('devices')->insertGetId([
                'code' => 'legacy-archive', 'name' => 'Arsip tanpa identitas perangkat',
            ]);
            // Read old TIMESTAMP columns in UTC. Keep the original local DATETIME untouched.
            DB::table('sensors')->whereNull('device_id')->update([
                'device_id' => $archive,
                'received_at' => DB::raw('COALESCE(created_at, DATE_SUB(waktu_kirim, INTERVAL 7 HOUR))'),
            ]);
        }

        Schema::table('sensors', function (Blueprint $table) {
            $table->unsignedBigInteger('device_id')->nullable(false)->change();
            $table->dateTime('received_at', 6)->nullable(false)->change();
            $table->unique(['device_id', 'message_id']);
            $table->index(['device_id', 'received_at', 'id']);
        });
    }

    public function down(): void
    {
        DB::table('sensors')->whereNull('waktu_kirim')->update([
            'waktu_kirim' => DB::raw('DATE_ADD(COALESCE(measured_at,received_at), INTERVAL 7 HOUR)'),
        ]);
        Schema::table('sensors', function (Blueprint $table) {
            $table->dropForeign(['device_id']);
            $table->dropUnique(['device_id', 'message_id']);
            $table->dropIndex(['device_id', 'received_at', 'id']);
            $table->dropColumn(['device_id', 'message_id', 'schema_version', 'measured_at', 'received_at']);
            $table->dateTime('waktu_kirim')->nullable(false)->change();
        });
        DB::table('devices')->where('code', 'legacy-archive')->delete();
    }
};
