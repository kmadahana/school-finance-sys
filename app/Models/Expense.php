<?php

namespace App\Models;

use App\Enums\ExpenseStatus;
use App\Exceptions\SeparationOfDutiesException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Money out, with an approval workflow. Append-only: never hard-deleted; a wrong
 * expense is corrected with a reversing entry. The creator can NEVER approve.
 */
class Expense extends Model
{
    protected $fillable = [
        'budget_id', 'staff_id', 'payee_name', 'description', 'amount', 'status',
        'created_by', 'approved_by', 'approved_at', 'paid_at', 'paid_reference', 'payroll_period',
    ];

    // New expenses start pending in-memory too (not just via the DB default).
    protected $attributes = ['status' => ExpenseStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => ExpenseStatus::class,
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    /** The user (bursar) who raised the request. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The user (principal/deputy) who approved it — must differ from the creator. */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Approve a pending expense. Enforces separation of duties: the approver must be
     * a DIFFERENT user from the one who created it.
     *
     * @throws SeparationOfDutiesException when the approver is the creator
     * @throws RuntimeException when the expense isn't pending
     */
    public function approve(User $approver): void
    {
        if ($this->status !== ExpenseStatus::Pending) {
            throw new RuntimeException('Only a pending expense can be approved.');
        }

        if ((int) $approver->getKey() === (int) $this->created_by) {
            throw new SeparationOfDutiesException('The user who created an expense cannot approve it.');
        }

        $this->update([
            'status' => ExpenseStatus::Approved,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
    }

    public function reject(User $approver): void
    {
        if ($this->status !== ExpenseStatus::Pending) {
            throw new RuntimeException('Only a pending expense can be rejected.');
        }

        if ((int) $approver->getKey() === (int) $this->created_by) {
            throw new SeparationOfDutiesException('The user who created an expense cannot reject it.');
        }

        $this->update([
            'status' => ExpenseStatus::Rejected,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
    }

    /**
     * Mark an approved expense as paid. In sandbox the M-PESA B2C payout is SIMULATED,
     * so the reference is a mock disbursement id.
     *
     * @throws RuntimeException when the expense isn't approved
     */
    public function markPaid(?string $reference = null): void
    {
        if ($this->status !== ExpenseStatus::Approved) {
            throw new RuntimeException('Only an approved expense can be marked paid.');
        }

        $this->update([
            'status' => ExpenseStatus::Paid,
            'paid_at' => now(),
            'paid_reference' => $reference,
        ]);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ExpenseStatus::Pending->value);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ExpenseStatus::Approved->value);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', ExpenseStatus::Paid->value);
    }
}
