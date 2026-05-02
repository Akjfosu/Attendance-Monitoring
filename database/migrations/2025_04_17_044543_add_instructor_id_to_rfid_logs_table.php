<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('rfid_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('instructor_id')->nullable()->after('student_id');
            $table->foreign('instructor_id')->references('id')->on('instructors')->onDelete('set null');
        });
        Schema::table('instructors', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

    }
    
    public function down(): void {
        Schema::table('rfid_logs', function (Blueprint $table) {
            $table->dropForeign(['instructor_id']);
            $table->dropColumn('instructor_id');
        });
    }
};

