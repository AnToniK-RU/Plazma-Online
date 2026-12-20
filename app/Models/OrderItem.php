<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'source_item_id',
        'sort_order',
        'client_name',
        'matching_status',
        'supplier_name',
        'supplier_sku',
        'quantity',
        'unit',
        'unit_price_kopecks',
        'shipping_eta',
    ];

    protected function casts(): array
    {
        return [
            'source_item_id' => 'integer',
            'sort_order' => 'integer',
            'quantity' => 'integer',
            'unit_price_kopecks' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Стоимость позиции в копейках.
     * NULL, если товар ещё не подобран или цена неизвестна.
     */
    public function lineTotalKopecks(): ?int
    {
        if (
            $this->matching_status !== 'matched'
            || $this->unit_price_kopecks === null
        ) {
            return null;
        }

        return $this->quantity * $this->unit_price_kopecks;
    }
}
