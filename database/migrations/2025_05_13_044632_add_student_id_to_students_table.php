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
    Schema::table('students', function (Blueprint $table) {
        $table->string('student_id')->unique(); // Add student_id as a unique string
    });
}

public function down()
{
    Schema::table('students', function (Blueprint $table) {
        $table->dropColumn('student_id'); // Drop student_id column if rolling back
    });
}

};
