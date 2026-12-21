<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'demo_client_id',
        'number',
        'currency',
        'processing_status',
        'payment_status',
        'payer_name',
        'payer_inn',
        'payer_kpp',
        'payer_address',
        'payer_email',
        'payer_note',
        'payer_is_fictional',
        'invoice_number',
        'invoice_is_training',
        'invoice_note',
        'processing_note',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'payer_is_fictional' => 'boolean',
            'invoice_is_training' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function demoClient(): BelongsTo
    {
        return $this->belongsTo(DemoClient::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort_order');
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    /**
     * Общая стоимость подобранных позиций в копейках.
     */
    public function totalKopecks(): int
    {
        return $this->items()
            ->where('matching_status', 'matched')
            ->whereNotNull('unit_price_kopecks')
            ->get(['quantity', 'unit_price_kopecks'])
            ->sum(fn (OrderItem $item) =>
                $item->quantity * $item->unit_price_kopecks
            );
    }

    public function matchedItemsCount(): int
    {
        return $this->items()
            ->where('matching_status', 'matched')
            ->count();
    }

    public function pendingItemsCount(): int
    {
        return $this->items()
            ->where('matching_status', 'pending')
            ->count();
    }
	
	
    /**
     * Счёт можно скачать, если подобрана хотя бы одна позиция и заказ не отменён.
     */
    public function invoiceAvailable(int $matchedCount): bool
    {
        return $matchedCount > 0 && $this->processing_status !== 'cancelled';
    }

    /**
     * Счёт предварительный, пока идёт подбор или остались позиции без подбора.
     */
    public function invoiceIsPreliminary(int $pendingCount): bool
    {
        return $this->processing_status === 'processing' || $pendingCount > 0;
    }
}