<x-ui.card title="My tasks today" subtitle="Your next actions, based on current records" class="mb-4">
<p class="small text-secondary">Tasks disappear when their source record is resolved. Open each item to review its details and deadline. Your normal permissions and approval steps apply.</p>
<div class="row g-3">
@forelse($todayTasks as $task)
<div class="col-md-6"><article class="border rounded p-3 h-100 d-flex flex-column" data-today-task="{{ $task['key'] }}">
<div class="d-flex justify-content-between gap-3"><h3 class="h6">{{ $task['title'] }}</h3><span class="badge {{ $task['priority']===1 ? 'text-bg-warning' : 'text-bg-light' }} align-self-start">{{ $task['count'] }}</span></div>
<p class="small text-secondary flex-grow-1">{{ $task['reason'] }}</p>
@if($task['deadline'])<p class="small">Earliest deadline: <strong>{{ \Carbon\CarbonImmutable::parse($task['deadline'])->format('d M Y') }}</strong></p>@endif
<a class="btn btn-light align-self-start" href="{{ route($task['route'],$task['parameters']) }}">{{ $task['title'] }} →</a>
</article></div>
@empty
<div class="col-12"><p class="mb-0">You’re all caught up. No action items were found in your current task sources.</p></div>
@endforelse
</div>
</x-ui.card>
@if($automationStatus)
<details class="card p-3 mb-4"><summary class="fw-semibold">Automation status & setup @if($automationStatus['scheduler']['state']!=='recent' || collect($automationStatus['workers'])->contains(fn($worker)=>$worker['state']!=='recent') || collect($automationStatus['modules'])->contains(fn($module)=>$module['state']!=='successful'))<span class="badge text-bg-warning ms-2">Review needed</span>@endif</summary>
<p class="small text-secondary mt-3">These checks observe background processing without changing employee records. A recent check confirms activity; it does not confirm that every HR workflow succeeded. Open automation details for recorded results.</p>
<p><strong>Scheduled automation check:</strong> {{ ucfirst($automationStatus['scheduler']['state']) }} @if($automationStatus['scheduler']['seen_at'])<small class="text-secondary">· {{ \Carbon\CarbonImmutable::parse($automationStatus['scheduler']['seen_at'])->diffForHumans() }}</small>@endif</p>
@if($automationStatus['scheduler']['state']!=='recent')<p class="small text-secondary">No recent scheduled check is recorded. Confirm that the application scheduler is running. A manual check alone does not verify ongoing scheduling.</p>@endif
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Background processing</th><th>Observed status</th><th>Last successful check</th></tr></thead><tbody>@foreach($automationStatus['workers'] as $worker)<tr><td>{{ ucfirst($worker['queue']) }}</td><td>{{ ucfirst($worker['state']) }}</td><td>{{ $worker['seen_at'] ? \Carbon\CarbonImmutable::parse($worker['seen_at'])->diffForHumans() : 'Not recorded' }}</td></tr>@endforeach</tbody></table></div>
<p class="small text-secondary">Waiting means a check was requested but not yet acknowledged. Delayed or stale processing needs investigation. An inline queue connection cannot verify a background worker.</p>
<div class="d-flex flex-wrap gap-2 mb-3">@foreach($automationStatus['modules'] as $name=>$module)<span class="badge text-bg-light">{{ ucfirst($name) }}: {{ ucfirst($module['state']) }}</span>@endforeach</div>
<a class="btn btn-light" href="{{ route('analytics.automation') }}">Review automation details →</a>
</details>
@endif
