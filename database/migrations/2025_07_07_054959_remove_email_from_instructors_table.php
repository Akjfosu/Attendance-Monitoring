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
    Schema::table('instructors', function (Blueprint $table) {
        if (Schema::hasColumn('instructors', 'email')) {
            $table->dropColumn('email');
        }
    });
}

public function down()
{
    Schema::table('instructors', function (Blueprint $table) {
        $table->string('email')->nullable(); // Only if you want to rollback
    });
}

};
