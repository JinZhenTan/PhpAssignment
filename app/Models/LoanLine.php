<?php

/*
 * Modules 7 and 8: Equipment and loans
 * Author: Ng Wei Hong (Member D)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanLine extends Model
{
    protected $table = 'loan_lines';

    protected $fillable = ['loan_id', 'equipment_id', 'item_id', 'quantity', 'return_condition'];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(EquipmentLoan::class, 'loan_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'item_id');
    }
}
