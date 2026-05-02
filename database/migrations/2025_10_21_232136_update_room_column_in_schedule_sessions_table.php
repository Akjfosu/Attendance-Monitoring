<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('schedule_sessions', 'room')) {
                $table->string('room')->default('N/A')->nullable(false)->change();
            } else {
                $table->string('room')->default('N/A')->after('end_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schedule_sessions', function (Blueprint $table) {
            // Optional rollback if needed
            $table->string('room')->nullable()->change();
        });
    }
};
