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
        // Check if 'rfid_tag' exists and 'rfid_uid' does not exist before renaming
        if (Schema::hasColumn('instructors', 'rfid_tag') && !Schema::hasColumn('instructors', 'rfid_uid')) {
            Schema::table('instructors', function (Blueprint $table) {
                $table->renameColumn('rfid_tag', 'rfid_uid');
            });
        }
    }
    
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Check if 'rfid_uid' exists before renaming it back to 'rfid_tag'
        if (Schema::hasColumn('instructors', 'rfid_uid')) {
            Schema::table('instructors', function (Blueprint $table) {
                $table->renameColumn('rfid_uid', 'rfid_tag');
            });
        }
    }
};

