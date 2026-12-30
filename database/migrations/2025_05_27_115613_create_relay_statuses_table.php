<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('relay_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('Penyiraman'); // misalnya: "pompa_utama"
            $table->boolean('status'); // true = ON, false = OFF
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relay_statuses');
    }
};
