<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
public function up()
    {
        // 🔹 Step 1: Clean invalid rows before adding constraint

        // Case 1: Rows where both student_id and instructor_id are set
        // 👉 Keep only student_id, clear instructor_id
        DB::table('rfid_logs')
            ->whereNotNull('student_id')
            ->whereNotNull('instructor_id')
            ->update(['instructor_id' => null]);

        // Case 2: Rows where both are null
        DB::table('rfid_logs')
            ->whereNull('student_id')
            ->whereNull('instructor_id')
            ->delete();

        // 🔹 Step 2: Add the CHECK constraint
        DB::statement("
            ALTER TABLE rfid_logs
            ADD CONSTRAINT chk_only_one_role
            CHECK (
                (student_id IS NOT NULL AND instructor_id IS NULL) OR
                (student_id IS NULL AND instructor_id IS NOT NULL)
            )
        ");
    }

    public function down()
    {
        DB::statement("UPDATE rfid_logs SET instructor_id = NULL 
        WHERE student_id IS NOT NULL AND instructor_id IS NOT NULL;
        ");
    }
};