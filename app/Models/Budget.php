<?php

namespace App\Models;

use App\Enums\BudgetStatus;
use App\Enums\ExpenseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An allocation per category per term. A budget is allocated by a bursar but only
 * becomes ACTIVE (spendable) once a principal/deputy approves it. "Spent" is computed
 * from committed expenses (approved or paid) so we can warn before exceeding it.
 */
class Budget extends Model
{
    protected $fillable = ['term_id', 'category', 'amount', 'status', 'created_by', 'approved_by', 'approved_at'];

    // New allocations start pending in-memory too (not just via the DB default).
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => BudgetStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', BudgetStatus::Approved->value);
    }

    public function isApproved(): bool
    {
        return $this->status === BudgetStatus::Approved;
    }

    public function approve(User $approver): void
    {
        $this->update([
            'status' => BudgetStatus::Approved,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
    }

    public function reject(User $approver): void
    {
        $this->update([
            'status' => BudgetStatus::Rejected,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
    }

    /** Committed spend = approved + paid expenses (computed, never stored). */
    protected function spent(): Attribute
    {
        return Attribute::make(
            get: fn (): string => number_format((float) $this->expenses()
                ->whereIn('status', [ExpenseStatus::Approved->value, ExpenseStatus::Paid->value])
                ->sum('amount'), 2, '.', ''),
        );
    }

    protected function remaining(): Attribute
    {
        return Attribute::make(
            get: fn (): string => number_format((float) $this->amount - (float) $this->spent, 2, '.', ''),
        );
    }
}
