<?php

use Illuminate\Database\Migrations\Migration;

// This historical migration never added a column. Its rollback must be a no-op too.
return new class extends Migration
{
    public function up(): void {}

    public function down(): void {}
};
