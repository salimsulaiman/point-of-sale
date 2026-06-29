<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['table_number', 'qr_code_token', 'status'])]
class Table extends Model
{
    /**
     * Get the orders associated with this table.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
