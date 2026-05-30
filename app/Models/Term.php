<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Term extends Model
{
    protected $fillable = ['name', 'year', 'starts_on', 'ends_on', 'is_current'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Enforce a single current term: whenever a term is saved as current, clear
        // the flag on every other term. Uses a query (not model events) to avoid
        // recursion. Holds no matter where is_current gets set.
        static::saved(function (self $term): void {
            if ($term->is_current) {
                static::where('id', '!=', $term->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }
        });
    }

    /** Promote this term to be the current one (unsets the others via the saved hook). */
    public function makeCurrent(): void
    {
        $this->update(['is_current' => true]);
    }

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function feeCharges(): HasMany
    {
        return $this->hasMany(FeeCharge::class);
    }

    public function income(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }
}
