<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class TodayTasks
{
    /** @return list<array{key: string, title: string, reason: string, count: int, route: string, parameters: array, priority: int, deadline: ?string}> */
    public function for(User $actor): array
    {
        abort_unless($actor->canAccessHrms(), 403);
        $tasks = [];
        $add = function (string $key, string $title, string $reason, int $count, string $route, array $parameters = [], int $priority = 2, ?string $deadline = null) use (&$tasks): void {
            if ($count > 0) {
                if ($deadline !== null && $deadline < today()->toDateString()) {
                    $priority = 1;
                }
                $tasks[] = compact('key', 'title', 'reason', 'count', 'route', 'parameters', 'priority', 'deadline');
            }
        };
        $attendance = DB::table('attendance_records as a')->where('a.user_id', $actor->id)->whereNull('a.finalized_at')->whereIn('a.status', ['missing_punch', 'exception'])->whereNotExists(fn ($q) => $q->selectRaw('1')->from('attendance_requests as r')->whereColumn('r.user_id', 'a.user_id')->whereColumn('r.work_date', 'a.work_date')->where('r.status', 'pending'))->count();
        $add('my-attendance', 'Check your attendance', 'These days need attention. Submit a correction or review the recorded punches; pending corrections are already excluded.', $attendance, 'attendance.review', [], 1);
        $acknowledgements = DB::table('policy_acknowledgements as a')->join('company_policy_versions as v', 'v.id', '=', 'a.version_id')->where('a.user_id', $actor->id)->where('a.status', 'pending')->where('v.status', 'published')->whereNotNull('v.published_at')->where('v.effective_on', '<=', today()->toDateString());
        $add('my-policies', 'Acknowledge your policies', 'Published policies assigned to you are waiting for acknowledgement. Open each policy to see its deadline.', (clone $acknowledgements)->count(), 'documents.policies', deadline: (clone $acknowledgements)->min('a.due_on'));
        $compliance = DB::table('compliance_cases')->where('user_id', $actor->id)->whereIn('status', ['pending_evidence', 'action_required']);
        $add('my-compliance', 'Complete your document requirements', 'Assigned requirements need evidence or a response from you. The requirement page shows the deadline and instructions.', (clone $compliance)->count(), 'documents.compliance', deadline: (clone $compliance)->min('due_on'));
        $documents = app(DocumentCompliance::class)->documents($actor)->where('user_id', $actor->id)->whereNull('superseded_at');
        $add('my-renewals', 'Review expiring documents', 'Your visible current documents expire within 30 days or have already expired. Upload a replacement through Documents.', (clone $documents)->whereNotNull('expires_on')->where('expires_on', '<=', today()->addDays(30)->toDateString())->count(), 'documents.index');
        $selfReviews = DB::table('performance_reviews as r')->join('performance_cycles as c', 'c.id', '=', 'r.cycle_id')->where('r.user_id', $actor->id)->where('r.status', 'self')->where('c.status', 'active');
        $add('my-reviews', 'Complete your self-assessment', 'Your active performance cycle is waiting for your assessment. The review page shows the submission deadline.', (clone $selfReviews)->count(), 'performance.index', deadline: (clone $selfReviews)->min('c.self_due'));
        $add('my-feedback', 'Submit assigned feedback', 'You have feedback assignments that have not been submitted for open reviews.', DB::table('performance_feedback as f')->join('performance_reviews as r', 'r.id', '=', 'f.review_id')->join('performance_cycles as c', 'c.id', '=', 'r.cycle_id')->where('c.status', 'active')->where('f.reviewer_id', $actor->id)->whereNull('f.submitted_at')->whereNotIn('r.status', ['approved', 'published', 'excluded'])->count(), 'performance.index');
        $actions = DB::table('performance_actions')->where('user_id', $actor->id)->where('status', 'open');
        $add('my-actions', 'Update your performance actions', 'Open actions assigned to you need a progress update or completion review. Their due dates are shown in Performance.', (clone $actions)->count(), 'performance.index', priority: 3, deadline: (clone $actions)->min('due_on'));

        if ($actor->can('team.view') || $actor->can('attendance.admin')) {
            $requests = app(AttendanceEngine::class)->scoped(DB::table('attendance_requests'), $actor)->where('user_id', '!=', $actor->id)->where('status', 'pending')->count();
            $add('attendance-approvals', 'Review attendance requests', 'Pending corrections and attendance requests are within your review scope. Existing review rules still apply.', $requests, 'attendance.review', [], 1);
            $leave = DB::table('leave_approvals as a')->join('leave_requests as l', 'l.id', '=', 'a.leave_request_id')->whereColumn('a.revision', 'l.revision')->where('a.status', 'pending')->where('l.status', 'pending')->where('l.user_id', '!=', $actor->id)->where(fn ($q) => $q->where('a.approver_id', $actor->id)->when($actor->can('leave.admin'), fn ($q) => $q->orWhereNull('a.approver_id')))->distinct()->count('l.id');
            $add('leave-approvals', 'Review your assigned leave requests', 'The current approval step is assigned to you or to the HR review pool. Open the request for its policy and deadline.', $leave, 'leave.index', ['status' => 'pending'], 1);
            $cancellations = app(LeaveWorkflow::class)->scoped(DB::table('leave_requests'), $actor)->where('user_id', '!=', $actor->id)->where('cancellation_pending', true)->count();
            $add('leave-cancellations', 'Review leave cancellations', 'Approved leave has a pending cancellation that needs an authorized reviewer.', $cancellations, 'leave.index', [], 1);
        }
        if ($actor->can('team.view')) {
            $reviews = app(PerformanceWorkflow::class)->reviews($actor)->where('manager_id', $actor->id)->where('user_id', '!=', $actor->id)->where('status', 'manager')->whereIn('cycle_id', DB::table('performance_cycles')->where('status', 'active')->select('id'))->count();
            $add('team-reviews', 'Complete team assessments', 'Your assigned employee reviews are waiting for the manager assessment.', $reviews, 'performance.index');
        }
        if (app(DocumentCompliance::class)->admin($actor)) {
            $documentReviews = app(DocumentCompliance::class)->documents($actor)->where('status', 'pending')->whereNull('superseded_at')->where(function ($q) use ($actor): void {
                $q->whereNotExists(fn ($category) => $category->selectRaw('1')->from('document_categories')->whereColumn('document_categories.code', 'employee_documents.type')->where('independent_review', true))->orWhere(fn ($q) => $q->where('uploaded_by', '!=', $actor->id)->where('user_id', '!=', $actor->id));
            });
            $add('document-reviews', 'Verify submitted documents', 'Current documents are waiting for HR verification. Independent-review requirements and restricted files remain protected by the document workflow.', $documentReviews->count(), 'documents.index', ['status' => 'pending']);
        }
        if ($actor->can('payroll.view')) {
            $approvals = DB::table('payroll_approvals as a')->join('payroll_periods as p', 'p.id', '=', 'a.payroll_period_id')->whereColumn('a.generation', 'p.generation')->where('a.status', 'pending')->where('a.role', $actor->role)->where('p.status', 'under_review')->whereNull('p.operation')->where('p.created_by', '!=', $actor->id)->count();
            $add('payroll-approvals', 'Review assigned payroll approvals', 'The current payroll approval step requires your role. The payroll creator cannot approve their own period.', $approvals, 'payroll.index', [], 1);
        }
        if ($actor->can('payroll.finance')) {
            $add('payroll-finalization', 'Review approved payroll for finalization', 'Approved periods are waiting for an authorized finalization action. Open payroll to inspect them before proceeding.', DB::table('payroll_periods')->where('status', 'approved')->whereNull('operation')->count(), 'payroll.index', [], 1);
        }
        if ($actor->can('payroll.manage')) {
            $add('payroll-errors', 'Resolve payroll processing issues', 'A payroll operation has recorded an error. Review its exceptions before resuming; no salary or approval is changed here.', DB::table('payroll_periods')->whereNotNull('error')->where('status', '!=', 'cancelled')->count(), 'payroll.index', [], 1);
            $attention = DB::table('payroll_deliveries as d')->join('payroll_records as r', 'r.id', '=', 'd.payroll_record_id')->join('payroll_periods as p', 'p.id', '=', 'r.payroll_period_id')->where('p.status', 'finalized')->whereColumn('r.generation', 'p.generation')->whereColumn('d.generation', 'p.generation')->whereIn('d.status', ['failed', 'uncertain'])->count();
            $add('payroll-delivery', 'Check employee report delivery', 'Some finalized payroll emails failed or have uncertain acceptance. Verify provider records before any resend.', $attention, 'payroll.index', [], 1);
        }
        if ($actor->can('payroll.settings')) {
            $sender = app(PayrollMailSettings::class)->publicSettings();
            $environmentTransport = config('mail.mailers.'.config('mail.default').'.transport');
            $needsSetup = ! $sender['password_saved'] && ! in_array($environmentTransport, ['smtp', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun'], true);
            $add('payroll-email-setup', 'Set up payroll email', 'Choose a sending account, save its credentials, and send a test from Payroll settings.', (int) $needsSetup, 'payroll.settings');
            $add('payroll-email-check', 'Check the payroll sending account', 'The saved sender is paused or has no accepted test for its current settings. Review it before relying on automatic email.', (int) ($sender['password_saved'] && (! $sender['enabled'] || $sender['test_status'] !== 'accepted')), 'payroll.settings');
        }
        usort($tasks, fn (array $a, array $b): int => [$a['priority'], $a['key']] <=> [$b['priority'], $b['key']]);

        return $tasks;
    }
}
