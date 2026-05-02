<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('rfid_logs', function (Blueprint $table) {
            $table->timestamp('time_in')->nullable()->after('schedule_id');
            $table->timestamp('time_out')->nullable()->after('time_in');
        });
    }

    public function down()
    {
        Schema::table('rfid_logs', function (Blueprint $table) {
            $table->dropColumn(['time_in', 'time_out']);
        });
    }
};
