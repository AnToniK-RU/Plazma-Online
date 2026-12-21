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
        'offer_ready' => ['processing', 'completed', 'cancelled'],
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

    /**
     * Причина, по которой допустимый в принципе переход сейчас невозможен.
     * null — переход можно выполнять. Используется и страницей, и сервером.
     */
    public function processingBlocker(Order $order, string $newStatus): ?string
    {
        if ($newStatus === 'offer_ready' && $order->pendingItemsCount() > 0) {
            return 'Нельзя подготовить предложение, пока есть позиции, ожидающие подбора.';
        }

        if (
            $order->processing_status === 'offer_ready'
            && $newStatus === 'processing'
            && $order->payment_status === 'paid'
        ) {
            return 'Нельзя вернуть в работу оплаченный заказ.';
        }

        return null;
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

            if ($blocker = $this->processingBlocker($order, $newStatus)) {
                throw ValidationException::withMessages([
                    'processing_status' => $blocker,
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
    /**
     * Сохраняет комментарий менеджера для клиента (поле processing_note).
     * Пустой текст удаляет комментарий. Если текст не изменился, версия и история не трогаются.
     *
     * @return bool true, если комментарий изменился
     */
    public function updateNote(
        Order $order,
        ?string $note,
        string $actorType = 'manager',
        ?string $actorLabel = null
    ): bool {
        if ($note !== null) {
            $note = trim(str_replace(["\r\n", "\r"], "\n", $note));
            $note = $note === '' ? null : $note;
        }

        return DB::transaction(function () use ($order, $note, $actorType, $actorLabel) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            $old = $order->processing_note;

            if ($old === $note) {
                return false;
            }

            $order->processing_note = $note;
            $order->version++;
            $order->save();

            $order->events()->create([
                'event_type' => 'note_updated',
                'description' => match (true) {
                    $note === null => 'Комментарий менеджера удалён.',
                    $old === null => 'Менеджер добавил комментарий.',
                    default => 'Менеджер изменил комментарий.',
                },
                'old_values' => ['processing_note' => $old],
                'new_values' => ['processing_note' => $note],
                'actor_type' => $actorType,
                'actor_label' => $actorLabel,
            ]);

            return true;
        });
    }
}