<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhook;

use App\Enums\PaymentMethod;
use App\Exceptions\Payments\InvalidSignatureException;
use App\Exceptions\Payments\UnknownPaymentReferenceException;
use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-to-server gateway notifications. Stateless (no session/CSRF): authenticity comes
 * exclusively from the gateway's signature, checked before anything is read or changed.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $driver, PaymentManager $manager, PaymentService $payments): Response
    {
        $method = PaymentMethod::tryFrom($driver);
        $gateway = $method ? $manager->gateway($method) : null;

        abort_unless($gateway !== null && $gateway->isOnline(), 404);

        try {
            $result = $gateway->handleWebhook($request);
        } catch (InvalidSignatureException $e) {
            // Log who knocked, never the payload or any secret.
            Log::warning('Rejected payment webhook', ['driver' => $driver, 'ip' => $request->ip(), 'reason' => $e->getMessage()]);

            return response()->json(['message' => 'Invalid signature'], 400);
        }

        try {
            $payments->apply($result);
        } catch (UnknownPaymentReferenceException $e) {
            Log::warning('Payment webhook for unknown reference', ['driver' => $driver, 'reference' => $result->reference]);

            return response()->json(['message' => 'Unknown reference'], 404);
        }

        return $gateway->acknowledge();
    }
}
