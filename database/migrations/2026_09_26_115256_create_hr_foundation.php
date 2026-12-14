<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->string('employee_code')->nullable()->unique();
            $table->string('role')->default('employee');
            $table->string('status')->default('active');
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('job_title')->nullable();
            $table->date('joined_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['employee_code', 'role', 'status', 'job_title', 'joined_on']);
        });
        Schema::dropIfExists('departments');
    }
};
