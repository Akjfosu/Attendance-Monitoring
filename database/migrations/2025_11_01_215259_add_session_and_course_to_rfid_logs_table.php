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
        Schema::table('rfid_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('session_id')->nullable()->after('schedule_id');
            $table->unsignedBigInteger('course_id')->nullable()->after('session_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('rfid_logs', function (Blueprint $table) {
            //
        });
    }
};
