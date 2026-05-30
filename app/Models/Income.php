<?php

namespace App\Models;

use App\Enums\IncomeSource;
use App\Enums\IncomeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A credit (money received): M-PESA, bank, government, donation or cash.
 * Append-only ledger — corrections are made with adjusting entries, never deletes.
 */
class Income extends Model
{
    protected $table = 'income';

    protected $fillable = [
        'student_id', 'term_id', 'source', 'amount', 'status',
        'reference', 'payer_name', 'typed_admission_number', 'phone', 'paid_at', 'recorded_by',
    ];

    // Manually recorded income is matched by default; M-PESA callbacks set it explicitly.
    protected $attributes = ['status' => IncomeStatus::Matched->value];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'source' => IncomeSource::class,
            'status' => IncomeStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Payments awaiting a bursar to attach them to the right student. */
    public function scopeUnmatched(Builder $query): Builder
    {
        return $query->where('status', IncomeStatus::Unmatched->value);
    }

    public function scopeMatched(Builder $query): Builder
    {
        return $query->where('status', IncomeStatus::Matched->value);
    }
}
