<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    private const PROCESSING_TRANSITIONS = [
        'received' => ['processing', 'cancelled'],
        'processing' => ['offer_ready', 'cancelled'],
        'offer_ready' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    private const PAYMENT_TRANSITIONS = [
        'unpaid' => ['paid'],
        'paid' => [],
    ];
	
	 /**
     * Статусы обработки, в которые можно перейти из указанного.
     *
     * @return array<int, string>
     */
    public function allowedProcessingTransitions(string $status): array
    {
        return self::PROCESSING_TRANSITIONS[$status] ?? [];
    }

    /**
     * Статусы оплаты, в которые можно перейти из указанного.
     *
     * @return array<int, string>
     */
    public function allowedPaymentTransitions(string $status): array
    {
        return self::PAYMENT_TRANSITIONS[$status] ?? [];
    }

    public function updateProcessingStatus(
        Order $order,
        string $newStatus,
        ?string $note = null,
        string $actorType = 'manager',
        ?string $actorLabel = null
    ): Order {
        return DB::transaction(function () use (
            $order,
            $newStatus,
            $note,
            $actorType,
            $actorLabel
        ) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            $oldStatus = $order->processing_status;

            if ($oldStatus === $newStatus) {
                return $order;
            }

            if (! in_array(
                $newStatus,
                self::PROCESSING_TRANSITIONS[$oldStatus] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'processing_status' => 'Недопустимый переход статуса обработки заказа.',
                ]);
            }

            $order->processing_status = $newStatus;

            if ($note !== null) {
                $order->processing_note = $note;
            }

            $order->version++;
            $order->save();

            $order->events()->create([
                'event_type' => 'processing_status_changed',
                'description' => 'Изменён статус обработки заказа.',
                'old_values' => ['processing_status' => $oldStatus],
                'new_values' => ['processing_status' => $newStatus],
                'actor_type' => $actorType,
                'actor_label' => $actorLabel,
            ]);

            return $order->fresh();
        });
    }

    public function updatePaymentStatus(
        Order $order,
        string $newStatus,
        string $actorType = 'manager',
        ?string $actorLabel = null
    ): Order {
        return DB::transaction(function () use (
            $order,
            $newStatus,
            $actorType,
            $actorLabel
        ) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            $oldStatus = $order->payment_status;

            if ($oldStatus === $newStatus) {
                return $order;
            }

            if (! in_array(
                $newStatus,
                self::PAYMENT_TRANSITIONS[$oldStatus] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Недопустимый переход статуса оплаты.',
                ]);
            }

            $order->payment_status = $newStatus;
            $order->version++;
            $order->save();

            $order->events()->create([
                'event_type' => 'payment_status_changed',
                'description' => 'Изменён статус оплаты заказа.',
                'old_values' => ['payment_status' => $oldStatus],
                'new_values' => ['payment_status' => $newStatus],
                'actor_type' => $actorType,
                'actor_label' => $actorLabel,
            ]);

            return $order->fresh();
        });
    }
}
