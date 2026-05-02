<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Drop the existing unique constraint first (if it exists)
            DB::statement('ALTER TABLE students DROP INDEX students_rfid_uid_unique');

            // Now safely make it nullable and unique again
            $table->string('rfid_uid')->nullable()->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Revert the column to NOT NULL unique
            $table->string('rfid_uid')->nullable(false)->unique()->change();
        });
    }
};
