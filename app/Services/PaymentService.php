<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private PaymentNumberGenerator $numberGenerator,
        private CashSessionService $cashSessionService,
    ) {}

    /**
     * @param array{
     *     payment_method_id: int|string,
     *     amount: int|string,
     *     idempotency_key: string,
     *     reference_number?: ?string,
     *     notes?: ?string
     * } $data
     */
    public function recordPayment(Order $order, array $data, int $userId): Payment
    {
        $idempotencyKey = trim($data['idempotency_key'] ?? '');

        if ($idempotencyKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci idempotency wajib ada.',
            ]);
        }

        $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            return $this->ensurePaymentMatchesOrder($existing, $order);
        }

        try {
            return DB::transaction(function () use ($order, $data, $userId, $idempotencyKey): Payment {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
                $existingPayment = Payment::query()->where('idempotency_key', $idempotencyKey)->first();

                if ($existingPayment !== null) {
                    return $this->ensurePaymentMatchesOrder($existingPayment, $lockedOrder);
                }

                if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                    throw ValidationException::withMessages([
                        'amount' => 'Order dibatalkan dan tidak dapat menerima pembayaran.',
                    ]);
                }

                try {
                    $paymentMethod = PaymentMethod::query()
                        ->where('is_active', true)
                        ->findOrFail((int) $data['payment_method_id']);
                } catch (ModelNotFoundException) {
                    throw ValidationException::withMessages([
                        'payment_method_id' => 'Metode pembayaran tidak tersedia.',
                    ]);
                }

                $amount = (int) $data['amount'];

                if ($amount <= 0) {
                    throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari nol.']);
                }

                $remainingAmount = $lockedOrder->remainingAmount();

                if ($remainingAmount === 0) {
                    throw ValidationException::withMessages(['amount' => 'Order ini sudah lunas.']);
                }

                if ($amount > $remainingAmount) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal melebihi sisa tagihan (Rp '
                            .number_format($remainingAmount, 0, ',', '.').').',
                    ]);
                }

                $cashSessionId = null;

                if ($paymentMethod->type === 'cash') {
                    $cashSessionId = $this->cashSessionService
                        ->requireOpenSession($lockedOrder->branch_id, $userId)
                        ->id;
                }

                $payment = Payment::query()->create([
                    'order_id' => $lockedOrder->id,
                    'branch_id' => $lockedOrder->branch_id,
                    'payment_method_id' => $paymentMethod->id,
                    'cash_session_id' => $cashSessionId,
                    'payment_number' => $this->numberGenerator->generate($lockedOrder->branch_id),
                    'amount' => $amount,
                    'paid_at' => now(),
                    'reference_number' => $data['reference_number'] ?? null,
                    'status' => Payment::STATUS_SUCCESS,
                    'idempotency_key' => $idempotencyKey,
                    'notes' => $data['notes'] ?? null,
                    'received_by' => $userId,
                ]);

                $this->refreshPaymentStatus($lockedOrder);

                return $payment;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existingPayment = Payment::query()->where('idempotency_key', $idempotencyKey)->first();

            if ($existingPayment === null) {
                throw $exception;
            }

            return $this->ensurePaymentMatchesOrder($existingPayment, $order);
        }
    }

    public function refreshPaymentStatus(Order $order): void
    {
        $paidAmount = $order->paidAmount();
        $paymentStatus = match (true) {
            $paidAmount <= 0 => Order::PAYMENT_UNPAID,
            $paidAmount >= (int) $order->total_amount => Order::PAYMENT_PAID,
            default => Order::PAYMENT_PARTIAL,
        };

        if ($order->payment_status !== $paymentStatus) {
            $order->update(['payment_status' => $paymentStatus]);
        }
    }

    private function ensurePaymentMatchesOrder(Payment $payment, Order $order): Payment
    {
        if ($payment->order_id !== $order->id) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci pembayaran ini sudah digunakan untuk order lain.',
            ]);
        }

        return $payment;
    }
}
