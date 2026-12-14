<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'work_date', 'clocked_in_at', 'clocked_out_at'])]
class AttendanceRecord extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['work_date' => 'date', 'clocked_in_at' => 'datetime', 'clocked_out_at' => 'datetime'];
    }
}
