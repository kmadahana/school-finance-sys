<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'admission_number', 'name', 'form', 'stream', 'guardian_name', 'guardian_phone', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Debits — what the student owes. */
    public function feeCharges(): HasMany
    {
        return $this->hasMany(FeeCharge::class);
    }

    /** Credits — income rows attributed to this student count as fee payments. */
    public function payments(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * The fee balance is ALWAYS computed from the ledger and NEVER stored:
     *   balance = SUM(fee_charges) - SUM(payments)
     * Unmatched M-PESA payments have no student_id, so they don't count here
     * until a bursar assigns them.
     */
    protected function feeBalance(): Attribute
    {
        return Attribute::make(
            get: fn (): string => number_format(
                (float) $this->feeCharges()->sum('amount') - (float) $this->payments()->sum('amount'),
                2, '.', '',
            ),
        );
    }
}
