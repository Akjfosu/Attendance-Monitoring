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
            $table->string('block')->nullable()->after('year_level');
        });
    }

    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('block');
        });
    }

};
