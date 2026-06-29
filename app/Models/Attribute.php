<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name'])]
class Attribute extends Model
{
    /**
     * Get the options for this attribute.
     */
    public function options(): HasMany
    {
        return $this->hasMany(AttributeOption::class);
    }
}
