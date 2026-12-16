<?php

/*
 * Modules 7 and 8: Equipment and loans
 * Author: Ng Wei Hong (Member D)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentItem extends Model
{
    use \App\Models\Concerns\HasImage;

    protected $table = 'equipment_items';

    protected $fillable = ['equipment_id', 'item_code', 'status', 'condition_note'];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function loanLines(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LoanLine::class, 'item_id');
    }
}
