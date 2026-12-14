<?php

namespace App\Support;

class HrCapabilities
{
    /** @return array<string, array{label: string, description: string, types: array<string, string>}> */
    public static function areas(): array
    {
        return [
            'core_people' => ['label' => 'Core people', 'description' => 'Profiles, organisation, contracts, documents and custom employee data.', 'types' => [
                'job_history' => 'Job history', 'contract' => 'Contract', 'employee_document' => 'Employee document', 'custom_field' => 'Custom field', 'bulk_import' => 'Bulk import', 'organisation_change' => 'Organisation change',
            ]],
            'workforce' => ['label' => 'Attendance & scheduling', 'description' => 'Shifts, rotations, punches, geofencing, regularisation and overtime.', 'types' => [
                'shift' => 'Shift', 'rotation' => 'Rotation', 'location_holiday' => 'Location holiday', 'biometric_punch' => 'Mobile / biometric punch', 'geofence' => 'Geofence', 'regularisation' => 'Regularisation request', 'overtime' => 'Overtime approval',
            ]],
            'leave_policy' => ['label' => 'Leave management', 'description' => 'Policies, accrual, calendars, approvals and encashment.', 'types' => [
                'leave_policy' => 'Leave policy', 'accrual_rule' => 'Accrual rule', 'holiday_calendar' => 'Holiday calendar', 'approval_chain' => 'Approval chain', 'team_calendar' => 'Team calendar', 'leave_encashment' => 'Leave encashment',
            ]],
            'payroll' => ['label' => 'Payroll & compliance', 'description' => 'Salary structures, tax, statutory deductions, payments and settlements.', 'types' => [
                'salary_component' => 'Salary component', 'ctc_structure' => 'CTC structure', 'pay_cycle' => 'Pay cycle', 'tax_declaration' => 'Tax declaration', 'statutory_deduction' => 'Statutory deduction', 'payslip' => 'Payslip', 'bank_payment' => 'Bank payment file', 'payroll_revision' => 'Payroll revision', 'full_final' => 'Full-and-final settlement',
            ]],
            'self_service' => ['label' => 'Employee self-service', 'description' => 'Profile updates, documents, requests, approvals and team schedules.', 'types' => [
                'profile_update' => 'Profile update request', 'document_request' => 'Document request', 'manager_approval' => 'Manager approval', 'team_schedule' => 'Team schedule', 'benefit' => 'Benefit record',
            ]],
            'recruitment_onboarding' => ['label' => 'Recruitment & onboarding', 'description' => 'Hiring pipeline, interviews, offers, onboarding and equipment allocation.', 'types' => [
                'requisition' => 'Job requisition', 'applicant' => 'Applicant', 'interview' => 'Interview', 'offer_letter' => 'Offer letter', 'candidate_document' => 'Candidate document', 'onboarding_task' => 'Onboarding task', 'equipment_allocation' => 'Equipment allocation',
            ]],
            'performance_growth' => ['label' => 'Performance & growth', 'description' => 'Goals, reviews, feedback, competencies, promotions, skills and training.', 'types' => [
                'goal' => 'Goal', 'review_cycle' => 'Review cycle', 'feedback' => 'Feedback', 'competency' => 'Competency assessment', 'promotion' => 'Promotion recommendation', 'skill' => 'Skill', 'training' => 'Training record',
            ]],
            'expenses_assets' => ['label' => 'Expenses & assets', 'description' => 'Claims, approval limits, assignments, returns and exit recovery.', 'types' => [
                'expense_claim' => 'Expense claim', 'approval_limit' => 'Approval limit', 'asset_assignment' => 'Asset assignment', 'asset_return' => 'Asset return', 'asset_recovery' => 'Exit asset recovery',
            ]],
            'hr_operations' => ['label' => 'HR operations', 'description' => 'Policies, letters, helpdesk, restricted discipline and offboarding.', 'types' => [
                'policy_acknowledgement' => 'Policy acknowledgement', 'letter_template' => 'Letter / template', 'helpdesk' => 'Employee helpdesk', 'disciplinary' => 'Disciplinary record', 'offboarding' => 'Offboarding case',
            ]],
            'reporting_integrations' => ['label' => 'Reporting & integrations', 'description' => 'Dashboards, reports, exports, integrations, APIs and multi-company setup.', 'types' => [
                'dashboard' => 'Custom dashboard', 'scheduled_report' => 'Scheduled report', 'accounting_export' => 'Accounting export', 'banking_export' => 'Banking export', 'biometric_integration' => 'Biometric integration', 'api_webhook' => 'API / webhook', 'company' => 'Company configuration',
            ]],
        ];
    }

    /** @return array<string, string> */
    public static function typesFor(string $area): array
    {
        return self::areas()[$area]['types'] ?? [];
    }

    /** @return list<string> */
    public static function employeeRequestTypes(): array
    {
        return ['regularisation', 'overtime', 'leave_encashment', 'tax_declaration', 'profile_update', 'document_request', 'feedback', 'expense_claim', 'helpdesk', 'policy_acknowledgement'];
    }

    /** @return array{label: string, description: string, types: array<string, string>}|null */
    public static function area(string $key): ?array
    {
        return self::areas()[$key] ?? null;
    }

    public static function typeLabel(string $area, ?string $type): string
    {
        return self::typesFor($area)[$type ?? ''] ?? str($type ?: 'general')->replace('_', ' ')->title()->toString();
    }
}
