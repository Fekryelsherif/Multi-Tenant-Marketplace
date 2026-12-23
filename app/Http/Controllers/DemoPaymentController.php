<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class DemoPaymentController extends Controller
{
    /**
     * Public Stripe Payment Element demo.
     *
     * Only the publishable key is exposed to the browser. The secret and
     * webhook signing keys stay server-side; the page receives booleans and
     * the names of any missing settings so it can explain its setup state
     * without leaking credential values.
     */
    public function __invoke(): View|Response
    {
        $publishableKey = trim((string) config('services.stripe.public'));
        $missing = [];

        if ($publishableKey === '') {
            $missing[] = 'STRIPE_PUBLIC';
        }

        if (trim((string) config('services.stripe.secret')) === '') {
            $missing[] = 'STRIPE_SECRET';
        }

        if (trim((string) config('services.stripe.webhook_secret')) === '') {
            $missing[] = 'STRIPE_WEBHOOK_SECRET';
        }

        return response()
            ->view('demo.payment', [
                'publishableKey' => $publishableKey !== '' ? $publishableKey : null,
                'stripeReady' => $missing === [],
                'missingStripeSettings' => $missing,
                'currency' => strtoupper((string) config('services.stripe.currency', 'egp')),
                'demoConfig' => [
                    'publishableKey' => $publishableKey !== '' ? $publishableKey : null,
                    'stripeReady' => $missing === [],
                    'currency' => strtoupper((string) config('services.stripe.currency', 'egp')),
                ],
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
