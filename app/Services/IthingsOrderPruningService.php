<?php

namespace App\Services;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Mail\IthingsOrderAutoCancelledMail;
use App\Mail\IthingsPaymentReminderMail;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Models\IthingsPromo;
use App\Models\PortalNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class IthingsOrderPruningService
{
    public function __construct(
        private readonly IthingsSettingsService $settingsService,
    ) {}

    /**
     * Send payment reminders and hard-delete unpaid QRIS orders past the configured deadline.
     *
     * @return array{reminded: int, cancelled: int}
     */
    public function pruneAndRemind(): array
    {
        $days = (int) ($this->settingsService->get()['auto_cancel_unpaid_days'] ?? 3);
        if ($days <= 0) {
            return ['reminded' => 0, 'cancelled' => 0];
        }

        $now = now();
        $cancelCutoff = $now->copy()->subDays($days);
        $reminderLeadHours = $days >= 2 ? 24 : 12;
        $reminderCutoff = $cancelCutoff->copy()->addHours($reminderLeadHours);

        $cancelled = $this->pruneExpiredOrders($cancelCutoff, $days);
        $reminded = $this->sendUpcomingReminders($cancelCutoff, $reminderCutoff, $days);

        return [
            'reminded' => $reminded,
            'cancelled' => $cancelled,
        ];
    }

    /**
     * Eligible orders: Pending + Unpaid + QRIS + no payment proof uploaded.
     * Cash (COD) orders and orders with uploaded payment proof are strictly excluded.
     *
     * @return Builder<IthingsOrder>
     */
    private function baseEligibleQuery(): Builder
    {
        return IthingsOrder::query()
            ->where('status', IthingsOrderStatus::Pending->value)
            ->where('payment_status', IthingsPaymentStatus::Unpaid->value)
            ->where('payment_method', 'qris')
            ->where(function (Builder $q): void {
                $q->whereNull('payment_proof_path')
                    ->orWhere('payment_proof_path', '');
            });
    }

    private function pruneExpiredOrders(Carbon $cancelCutoff, int $days): int
    {
        $expiredIds = $this->baseEligibleQuery()
            ->where('created_at', '<=', $cancelCutoff)
            ->pluck('id');

        $cancelledCount = 0;

        foreach ($expiredIds as $orderId) {
            $snapshot = DB::transaction(function () use ($orderId, $cancelCutoff, $days): ?array {
                $order = IthingsOrder::query()
                    ->with('items')
                    ->whereKey($orderId)
                    ->lockForUpdate()
                    ->first();

                if (! $order) {
                    return null;
                }

                // Re-verify all conditions under row lock to prevent races with concurrent payment upload or admin update
                if (
                    $order->status !== IthingsOrderStatus::Pending
                    || $order->payment_status !== IthingsPaymentStatus::Unpaid
                    || strtolower(trim((string) $order->payment_method)) !== 'qris'
                    || filled($order->payment_proof_path)
                    || $order->created_at === null
                    || $order->created_at->gt($cancelCutoff)
                ) {
                    return null;
                }

                $snapshot = [
                    'order_code' => $order->order_code,
                    'buyer_name' => $order->buyer_name,
                    'buyer_email' => $order->buyer_email,
                    'formatted_total' => $order->formatted_total_amount,
                    'auto_cancel_days' => $days,
                    'items' => $order->items->map(fn ($item): array => [
                        'product_name' => $item->product_name,
                        'variant' => $item->variant,
                        'quantity' => (int) $item->quantity,
                        'formatted_subtotal' => $item->formatted_subtotal,
                    ])->values()->all(),
                ];

                // Restore ready-stock quantities
                foreach ($order->items as $item) {
                    $product = IthingsProduct::query()->whereKey($item->product_id)->lockForUpdate()->first();
                    if ($product && $product->order_type === 'ready' && $product->stock !== null) {
                        $product->increment('stock', (int) $item->quantity);
                    }
                }

                // Restore promo usage count
                if ($order->promo_id) {
                    $promo = IthingsPromo::query()->whereKey($order->promo_id)->lockForUpdate()->first();
                    if ($promo && (int) $promo->used_count > 0) {
                        $promo->update([
                            'used_count' => max(0, (int) $promo->used_count - 1),
                        ]);
                    }
                }

                // Clean up related bell notifications
                PortalNotification::query()
                    ->where('related_type', 'ithings_order')
                    ->where('related_id', $order->id)
                    ->delete();

                $order->items()->delete();
                $order->delete();

                return $snapshot;
            });

            if ($snapshot === null) {
                continue;
            }

            $cancelledCount++;

            if (filled($snapshot['buyer_email'] ?? null)) {
                try {
                    Mail::to((string) $snapshot['buyer_email'])
                        ->send(new IthingsOrderAutoCancelledMail($snapshot));
                } catch (\Throwable $e) {
                    Log::warning('Failed to send iThings auto-cancellation email.', [
                        'order_code' => $snapshot['order_code'],
                        'email' => $snapshot['buyer_email'],
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $cancelledCount;
    }

    private function sendUpcomingReminders(
        Carbon $cancelCutoff,
        Carbon $reminderCutoff,
        int $days,
    ): int {
        $reminderIds = $this->baseEligibleQuery()
            ->whereNull('payment_reminder_sent_at')
            ->where('created_at', '>', $cancelCutoff)
            ->where('created_at', '<=', $reminderCutoff)
            ->pluck('id');

        $remindedCount = 0;

        foreach ($reminderIds as $orderId) {
            $orderToNotify = DB::transaction(function () use ($orderId, $cancelCutoff, $reminderCutoff): ?IthingsOrder {
                $order = IthingsOrder::query()
                    ->with('items')
                    ->whereKey($orderId)
                    ->lockForUpdate()
                    ->first();

                if (! $order) {
                    return null;
                }

                if (
                    $order->payment_reminder_sent_at !== null
                    || $order->status !== IthingsOrderStatus::Pending
                    || $order->payment_status !== IthingsPaymentStatus::Unpaid
                    || strtolower(trim((string) $order->payment_method)) !== 'qris'
                    || filled($order->payment_proof_path)
                    || $order->created_at === null
                    || $order->created_at->lte($cancelCutoff)
                    || $order->created_at->gt($reminderCutoff)
                ) {
                    return null;
                }

                $order->update(['payment_reminder_sent_at' => now()]);

                return $order;
            });

            if (! $orderToNotify) {
                continue;
            }

            $remindedCount++;

            if (filled($orderToNotify->buyer_email)) {
                try {
                    $deadlineAt = $orderToNotify->created_at->copy()->addDays($days);
                    Mail::to($orderToNotify->buyer_email)
                        ->send(new IthingsPaymentReminderMail($orderToNotify, $deadlineAt, $days));
                } catch (\Throwable $e) {
                    Log::warning('Failed to send iThings payment reminder email.', [
                        'order_code' => $orderToNotify->order_code,
                        'email' => $orderToNotify->buyer_email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $remindedCount;
    }
}
