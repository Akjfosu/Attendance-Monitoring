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
        Schema::table('schedule_sessions', function (Blueprint $table) {
            $table->string('block')->nullable()->after('end_time');
        });
    }

    public function down()
    {
        Schema::table('schedule_sessions', function (Blueprint $table) {
            $table->dropColumn('block');
        });
    }

};
