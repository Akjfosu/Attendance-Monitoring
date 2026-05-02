<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add student_id column to the rfid_logs table with a foreign key constraint
        Schema::table('rfid_logs', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->constrained()->onDelete('cascade');
        });

        // Add student_id column to the students table
        Schema::table('students', function (Blueprint $table) {
            $table->string('student_id')->unique(); // Add unique student_id column
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Drop the foreign key and the student_id column from rfid_logs
        Schema::table('rfid_logs', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropColumn('student_id');
        });

        // Drop the student_id column from the students table
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('student_id');
        });
    }
};
