<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** A date (or part of a date) when the laboratory cannot be booked: holidays, exams, lab maintenance. */
class LabClosure extends Model
{
    use RecordsActivity;

    protected $fillable = ['lab_id', 'closure_date', 'start_time', 'end_time', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['closure_date' => 'date'];
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    public function isWholeDay(): bool
    {
        return ! $this->start_time || ! $this->end_time;
    }

    public function timeLabel(): string
    {
        if ($this->isWholeDay()) {
            return 'Whole day';
        }

        return Carbon::createFromFormat('H:i', $this->start_time)->format('g:i A').' – '.Carbon::createFromFormat('H:i', $this->end_time)->format('g:i A');
    }

    /** Closures that block [start, end) on a date for a lab (closures with no lab apply to every lab). */
    public function scopeBlocking(Builder $query, string $date, string $start, string $end, ?int $labId): Builder
    {
        return $query->whereDate('closure_date', $date)
            ->where(fn ($q) => $q->whereNull('lab_id')->when($labId, fn ($q) => $q->orWhere('lab_id', $labId)))
            ->where(fn ($q) => $q->whereNull('start_time')->orWhereNull('end_time')
                ->orWhere(fn ($q) => $q->where('start_time', '<', $end)->where('end_time', '>', $start)));
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('closure_date', '>=', today())->orderBy('closure_date')->orderBy('start_time');
    }

    public function activityLabel(): string
    {
        return $this->closure_date->format('M j, Y').' ('.$this->reason.')';
    }
}
