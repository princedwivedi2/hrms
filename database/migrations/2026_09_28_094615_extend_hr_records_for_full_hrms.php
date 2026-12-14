<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('hr_records', function (Blueprint $table): void {
            $table->string('record_type')->nullable()->after('module');
            $table->string('reference')->nullable()->after('title');
            $table->string('priority')->default('normal')->after('status');
            $table->string('company')->nullable()->after('priority');
            $table->string('location')->nullable()->after('company');
            $table->json('metadata')->nullable()->after('location');
            $table->boolean('restricted')->default(false)->after('metadata');
            $table->foreignId('approver_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable()->after('approver_id');
            $table->index(['module', 'record_type', 'status'], 'hr_records_workspace_index');
        });

        $moduleMap = [
            'expenses' => 'expenses_assets',
            'assets' => 'expenses_assets',
            'documents' => 'core_people',
            'onboarding' => 'recruitment_onboarding',
            'offboarding' => 'hr_operations',
            'performance' => 'performance_growth',
            'learning' => 'performance_growth',
            'benefits' => 'self_service',
        ];

        foreach ($moduleMap as $from => $to) {
            DB::table('hr_records')->where('module', $from)->update([
                'module' => $to,
                'record_type' => $from,
            ]);
        }

        DB::table('hr_records')->whereNull('record_type')->update(['record_type' => 'general']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hr_records', function (Blueprint $table): void {
            $table->dropForeign(['approver_id']);
            $table->dropIndex('hr_records_workspace_index');
            $table->dropColumn([
                'record_type',
                'reference',
                'priority',
                'company',
                'location',
                'metadata',
                'restricted',
                'approver_id',
                'approved_at',
            ]);
        });
    }
};
