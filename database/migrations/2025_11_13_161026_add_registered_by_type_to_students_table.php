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
    Schema::table('students', function ($table) {
        $table->string('registered_by_type')->nullable()->after('registered_by');
    });
}

public function down()
{
    Schema::table('students', function ($table) {
        $table->dropColumn('registered_by_type');
    });
}

};
