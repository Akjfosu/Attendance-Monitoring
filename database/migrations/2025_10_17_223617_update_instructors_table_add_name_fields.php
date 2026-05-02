<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instructors', function (Blueprint $table) {
            if (!Schema::hasColumn('instructors', 'employee_id')) {
                $table->string('employee_id')->after('id');
            }

            if (!Schema::hasColumn('instructors', 'last_name')) {
                $table->string('last_name')->after('employee_id');
            }

            if (!Schema::hasColumn('instructors', 'first_name')) {
                $table->string('first_name')->after('last_name');
            }

            if (!Schema::hasColumn('instructors', 'middle_initial')) {
                $table->string('middle_initial', 5)->nullable()->after('first_name');
            }

            if (!Schema::hasColumn('instructors', 'created_by')) {
                $table->unsignedBigInteger('created_by')->after('middle_initial');
            }
        });
    }

    public function down(): void
    {
        Schema::table('instructors', function (Blueprint $table) {
            $table->dropColumn(['employee_id', 'last_name', 'first_name', 'middle_initial', 'created_by']);
        });
    }
};

