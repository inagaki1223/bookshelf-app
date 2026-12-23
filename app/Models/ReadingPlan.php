<?php

namespace App\Models;

use App\Enums\ReadingPlanStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'book_id',
        'status',
        'target_date',
        'completed_at',
    ];

    protected $casts = [
        'status' => ReadingPlanStatus::class,
        'target_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', ReadingPlanStatus::InProgress);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', ReadingPlanStatus::Expired);
    }

    public function scopeOverdueInProgress(Builder $query, CarbonInterface $asOfDate): Builder
    {
        return $query
            ->where('status', ReadingPlanStatus::InProgress)
            ->whereDate('target_date', '<', $asOfDate);
    }

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        if (! is_string($status) || $status === '') {
            return $query;
        }

        $enumStatus = ReadingPlanStatus::tryFrom($status);

        return $enumStatus ? $query->where('status', $enumStatus) : $query;
    }
}
