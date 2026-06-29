<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['order_item_id', 'attribute_option_id', 'option_price_at_sale'])]
class OrderItemOption extends Model
{
    // Disable standard Eloquent timestamps since the table doesn't have them
    public $timestamps = false;

    /**
     * Get the order item that owns this option selection.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Get the attribute option that was selected.
     */
    public function attributeOption(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'option_price_at_sale' => 'decimal:2',
        ];
    }
}
