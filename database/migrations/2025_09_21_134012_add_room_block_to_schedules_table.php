<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('room')->after('instructor_id');
            $table->string('block')->after('room');
            $table->string('program')->nullable()->after('block');
        });
    }

    public function down(): void {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['room', 'block', 'program']);
        });
    }
};
