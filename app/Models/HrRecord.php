<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['module', 'user_id', 'title', 'details', 'amount', 'effective_on', 'due_on', 'status', 'created_by'])]
class HrRecord extends Model
{
    public const MODULES = ['recruitment', 'payroll', 'expenses', 'assets', 'documents', 'onboarding', 'offboarding', 'performance', 'learning', 'benefits'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'effective_on' => 'date', 'due_on' => 'date'];
    }
}
