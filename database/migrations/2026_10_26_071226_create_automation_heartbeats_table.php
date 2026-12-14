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
        Schema::create('automation_heartbeats', function (Blueprint $table): void {
            $table->string('component', 190)->primary();
            $table->timestamp('seen_at')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->boolean('pending')->default(false);
            $table->uuid('token')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('automation_heartbeats');
    }
};
