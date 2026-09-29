<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionType;
use App\Exceptions\Payments\GatewayException;
use App\Exceptions\Payments\GatewayNotConfiguredException;
use App\Exceptions\Payments\UnknownPaymentReferenceException;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * The only writer of payment state. Gateways verify and parse; this class decides what a
 * verified result means: idempotently, under a row lock, and only when the amount matches.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentManager $gateways,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Start (or restart) a payment attempt. Records the attempt before calling the gateway
     * so a callback can always be matched to it.
     *
     * @throws GatewayException
     */
    public function initiate(Payment $payment): PaymentResult
    {
        $gateway = $this->gateways->gateway($payment->method);

        if (! $gateway->isConfigured()) {
            throw new GatewayNotConfiguredException($payment->method->label());
        }

        if ($payment->status === PaymentStatus::Paid) {
            throw ValidationException::withMessages(['notice' => 'Đơn hàng này đã được thanh toán.']);
        }

        $attempt = $payment->transactions()->where('type', PaymentTransactionType::Charge)->count() + 1;
        $reference = preg_replace('/[^A-Za-z0-9]/', '', $payment->order->code).'T'.$attempt;

        $transaction = $payment->transactions()->create([
            'type' => PaymentTransactionType::Charge,
            'provider_ref' => $reference,
            'amount' => $payment->amount,
            'status' => 'initiated',
        ]);

        try {
            $result = $gateway->initiate($payment, $reference);
        } catch (GatewayException $e) {
            $transaction->update(['status' => 'error', 'response' => ['error' => $e->getMessage()]]);
            Log::warning('Payment initiation failed', ['payment_id' => $payment->id, 'method' => $payment->method->value, 'error' => $e->getMessage()]);
            throw $e;
        }

        if ($gateway->isOnline()) {
            $payment->update(['status' => PaymentStatus::Pending]);
            $payment->order->update(['payment_status' => PaymentStatus::Pending]);
        }

        return $result;
    }

    /**
     * Apply a verified gateway notification. Safe to call repeatedly with the same event.
     *
     * @throws UnknownPaymentReferenceException when the reference matches no payment attempt
     */
    public function apply(WebhookResult $result): Payment
    {
        return DB::transaction(function () use ($result): Payment {
            $attempt = PaymentTransaction::query()
                ->where('type', PaymentTransactionType::Charge)
                ->where('provider_ref', $result->reference)
                ->lockForUpdate()
                ->first();

            if ($attempt === null) {
                throw new UnknownPaymentReferenceException("Unknown payment reference [{$result->reference}].");
            }

            $payment = Payment::with('order')->whereKey($attempt->payment_id)->lockForUpdate()->firstOrFail();

            // Idempotency: the unique key means a replayed event creates nothing and changes nothing.
            $event = PaymentTransaction::firstOrCreate(
                ['idempotency_key' => $result->idempotencyKey],
                [
                    'payment_id' => $payment->id,
                    'type' => PaymentTransactionType::Webhook,
                    'provider_ref' => $result->providerRef,
                    'amount' => $result->amount,
                    'status' => $result->status->value,
                    'response' => $result->payload,
                ],
            );

            if (! $event->wasRecentlyCreated || $payment->status === PaymentStatus::Paid) {
                return $payment;
            }

            match ($result->status) {
                PaymentStatus::Paid => $this->applyPaid($payment, $attempt, $event, $result),
                PaymentStatus::Failed => $this->applyFailed($payment, $attempt),
                default => null,
            };

            return $payment->refresh();
        });
    }

    /**
     * Money received outside the system (COD handover, bank transfer). `$by` is null when the
     * system does it, e.g. COD settled automatically on delivery.
     */
    public function markPaidManually(Payment $payment, ?User $by, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($payment, $by, $note): Payment {
            $payment = Payment::with('order')->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status === PaymentStatus::Paid) {
                throw ValidationException::withMessages(['notice' => 'Khoản thanh toán này đã được ghi nhận.']);
            }

            $payment->transactions()->create([
                'type' => PaymentTransactionType::Charge,
                'amount' => $payment->amount,
                'status' => PaymentStatus::Paid->value,
                'response' => ['manual' => true, 'by' => $by?->id, 'note' => $note],
            ]);

            $this->markPaid($payment);
            $this->audit->record('payment_paid', $payment, ['status' => 'pending'], ['status' => 'paid', 'note' => $note]);

            return $payment->refresh();
        });
    }

    /**
     * Record that the money went back to the customer. Gateways are refunded by staff on the
     * gateway's own dashboard (see PaymentGateway::refund); this keeps our books in step.
     */
    public function recordRefund(Payment $payment, ?User $by, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($payment, $by, $note): Payment {
            $payment = Payment::with('order')->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== PaymentStatus::Paid) {
                throw ValidationException::withMessages(['notice' => 'Chỉ hoàn tiền được cho khoản đã thanh toán.']);
            }

            $payment->transactions()->create([
                'type' => PaymentTransactionType::Refund,
                'amount' => $payment->amount,
                'status' => PaymentStatus::Refunded->value,
                'response' => ['manual' => true, 'by' => $by?->id, 'note' => $note],
            ]);

            $payment->update(['status' => PaymentStatus::Refunded]);
            $payment->order->update(['payment_status' => PaymentStatus::Refunded]);
            $this->audit->record('payment_refund', $payment, ['status' => 'paid'], ['status' => 'refunded', 'note' => $note]);

            return $payment->refresh();
        });
    }

    /** An order was cancelled before being paid: the open attempt can no longer complete. */
    public function voidUnpaid(Payment $payment): void
    {
        if ($payment->status !== PaymentStatus::Paid && $payment->status !== PaymentStatus::Refunded) {
            $payment->update(['status' => PaymentStatus::Failed]);
        }
    }

    private function applyPaid(Payment $payment, PaymentTransaction $attempt, PaymentTransaction $event, WebhookResult $result): void
    {
        if ($result->amount !== $payment->amount) {
            // Never mark paid on a different amount; keep the evidence and flag it for staff.
            $event->update(['status' => 'amount_mismatch']);
            Log::warning('Payment amount mismatch', ['payment_id' => $payment->id, 'expected' => $payment->amount, 'received' => $result->amount]);

            return;
        }

        $attempt->update(['status' => PaymentStatus::Paid->value, 'response' => $result->payload]);
        $this->markPaid($payment);
    }

    private function applyFailed(Payment $payment, PaymentTransaction $attempt): void
    {
        $attempt->update(['status' => PaymentStatus::Failed->value]);
        $payment->update(['status' => PaymentStatus::Failed]);
        $payment->order->update(['payment_status' => PaymentStatus::Failed]);
    }

    private function markPaid(Payment $payment): void
    {
        $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
        $payment->order->update(['payment_status' => PaymentStatus::Paid]);
    }
}
