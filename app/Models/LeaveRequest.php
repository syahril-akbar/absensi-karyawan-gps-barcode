<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class LeaveRequest extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'type',
        'from_date',
        'to_date',
        'note',
        'attachment',
        'latitude',
        'longitude',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'from_date' => 'date:Y-m-d',
            'to_date' => 'date:Y-m-d',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getDurationDaysAttribute(): int
    {
        if (! $this->from_date || ! $this->to_date) {
            return 1;
        }

        return (int) $this->from_date->diffInDays($this->to_date) + 1;
    }

    public function scopeFilter(
        Builder $query,
        ?string $status = null,
        ?string $type = null,
        ?string $month = null,
        ?string $week = null,
        ?string $date = null,
        ?string $division = null,
        ?string $jobTitle = null,
        ?string $search = null,
    ): Builder {
        $query->when($status && $status !== 'all', fn (Builder $q) => $q->where('status', $status));
        $query->when($type && $type !== 'all', fn (Builder $q) => $q->where('type', $type));

        try {
            if ($date) {
                $targetDate = Carbon::parse($date)->toDateString();
                $query->whereDate('from_date', '<=', $targetDate)
                    ->whereDate('to_date', '>=', $targetDate);
            } elseif ($week) {
                $start = Carbon::parse($week)->startOfWeek()->toDateString();
                $end = Carbon::parse($week)->endOfWeek()->toDateString();
                $query->whereDate('from_date', '<=', $end)
                    ->whereDate('to_date', '>=', $start);
            } elseif ($month) {
                $start = Carbon::parse($month)->startOfMonth()->toDateString();
                $end = Carbon::parse($month)->endOfMonth()->toDateString();
                $query->whereDate('from_date', '<=', $end)
                    ->whereDate('to_date', '>=', $start);
            }
        } catch (\Throwable) {
            // Ignore malformed date/week/month filter input
        }

        $query->when($division, fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('division_id', $division)));
        $query->when($jobTitle, fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('job_title_id', $jobTitle)));

        $query->when($search, function (Builder $q) use ($search) {
            $term = '%' . trim($search) . '%';
            $q->where(function (Builder $sub) use ($term) {
                $sub->where('note', 'like', $term)
                    ->orWhere('rejection_reason', 'like', $term)
                    ->orWhereHas('user', function (Builder $u) use ($term) {
                        $u->where('name', 'like', $term)
                            ->orWhere('nip', 'like', $term);
                    });
            });
        });

        return $query;
    }
}
