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
        Schema::table('branches', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_meters')->default(200);
            $table->boolean('geofence_enabled')->default(false);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('remote_attendance_allowed')->default(false);
        });
        Schema::table('attendance_events', function (Blueprint $table): void {
            $table->json('location')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_events', function (Blueprint $table): void {
            $table->dropColumn('location');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('remote_attendance_allowed');
        });
        Schema::table('branches', function (Blueprint $table): void {
            $table->dropColumn(['latitude', 'longitude', 'radius_meters', 'geofence_enabled']);
        });
    }
};
