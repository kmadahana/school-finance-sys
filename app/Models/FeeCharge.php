<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A debit on a student's ledger (what they owe). Append-only: corrections are made
 * with adjusting entries (e.g. a negative-amount charge), never by editing/deleting.
 */
class FeeCharge extends Model
{
    protected $fillable = ['student_id', 'term_id', 'fee_structure_id', 'description', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }
}
