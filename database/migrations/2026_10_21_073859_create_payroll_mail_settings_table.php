<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payroll_mail_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 30);
            $table->string('host');
            $table->unsignedSmallInteger('port');
            $table->string('scheme', 10);
            $table->string('username');
            $table->text('password');
            $table->string('from_address');
            $table->string('from_name');
            $table->boolean('enabled')->default(false);
            $table->uuid('revision');
            $table->timestamp('tested_at')->nullable();
            $table->string('test_status', 30)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_mail_settings');
    }
};
