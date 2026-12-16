<?php

/*
 * Modules 7 and 8: Equipment and loans
 * Author: Ng Wei Hong (Member D)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use \App\Models\Concerns\HasImage;

    protected $table = 'equipment';

    protected $fillable = ['name', 'category', 'is_tracked', 'stock_quantity', 'max_per_loan'];

    protected $casts = ['is_tracked' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentItem::class, 'equipment_id');
    }

    public function loanLines(): HasMany
    {
        return $this->hasMany(LoanLine::class, 'equipment_id');
    }
}
