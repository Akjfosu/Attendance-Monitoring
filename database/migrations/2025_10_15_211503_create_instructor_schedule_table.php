<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('instructor_schedule')) {
            Schema::create('instructor_schedule', function (Blueprint $table) {
                $table->id();
                $table->foreignId('instructor_id')->constrained()->onDelete('cascade');
                $table->foreignId('schedule_id')->constrained()->onDelete('cascade');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('instructor_schedule');
    }
};
