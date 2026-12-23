<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoPaymentPageTest extends TestCase
{
    public function test_demo_payment_page_loads_with_stripe_payment_element(): void
    {
        config([
            'services.stripe.public' => 'publishable-key-sentinel',
            'services.stripe.secret' => 'server-secret-sentinel',
            'services.stripe.webhook_secret' => 'webhook-secret-sentinel',
            'services.stripe.currency' => 'egp',
        ]);

        $response = $this->get('/demo/payment');

        $response->assertOk()
            ->assertSee('Stripe Payment Element demo')
            ->assertSee('https://js.stripe.com/v3/', false)
            ->assertSee('id="payment-element"', false)
            ->assertSee('customer@marketplace.test')
            ->assertSee('4242 4242 4242 4242')
            ->assertSee('publishable-key-sentinel')
            ->assertSee('name="csrf-token"', false)
            ->assertSee("'X-CSRF-TOKEN': csrfToken", false)
            ->assertDontSee('server-secret-sentinel')
            ->assertDontSee('webhook-secret-sentinel')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_demo_payment_page_explains_missing_stripe_configuration(): void
    {
        config([
            'services.stripe.public' => null,
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
            'services.stripe.currency' => 'egp',
        ]);

        $response = $this->get('/demo/payment');

        $response->assertOk()
            ->assertSee('Stripe setup required')
            ->assertSee('STRIPE_PUBLIC')
            ->assertSee('STRIPE_SECRET')
            ->assertSee('STRIPE_WEBHOOK_SECRET')
            ->assertSee('id="payment-element"', false);
    }

    public function test_publishable_key_is_rendered_without_secret_values_when_backend_is_incomplete(): void
    {
        config([
            'services.stripe.public' => 'visible-publishable-key-sentinel',
            'services.stripe.secret' => 'hidden-server-secret-sentinel',
            'services.stripe.webhook_secret' => null,
            'services.stripe.currency' => 'egp',
        ]);

        $this->get('/demo/payment')
            ->assertOk()
            ->assertSee('visible-publishable-key-sentinel')
            ->assertSee('STRIPE_WEBHOOK_SECRET')
            ->assertDontSee('hidden-server-secret-sentinel');
    }
}
