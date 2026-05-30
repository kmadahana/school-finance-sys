<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Payees with NO login: BOM teachers, cooks, cleaners, security, drivers, matrons,
 * farm workers, and TSC teachers with extra school duties. They receive payments
 * (expenses) but never authenticate — distinct from User.
 */
class Staff extends Model
{
    /** Categories the school recognises for payees. */
    public const CATEGORIES = [
        'bom_teacher', 'tsc_teacher', 'cook', 'cleaner', 'security', 'driver', 'matron', 'farm_worker', 'other',
    ];

    protected $table = 'staff';

    protected $fillable = ['name', 'category', 'phone', 'id_number', 'is_active', 'base_salary', 'extra_duty', 'allowance'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'base_salary' => 'decimal:2',
            'allowance' => 'decimal:2',
        ];
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * What the SCHOOL pays this person monthly = base salary + extra-duty allowance.
     * Computed, never stored. For TSC teachers base_salary is 0, so this is just the allowance.
     */
    protected function monthlyPay(): Attribute
    {
        return Attribute::make(
            get: fn (): string => number_format((float) $this->base_salary + (float) $this->allowance, 2, '.', ''),
        );
    }
}
