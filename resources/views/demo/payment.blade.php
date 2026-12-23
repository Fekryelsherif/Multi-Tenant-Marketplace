<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Stripe Payment Element Demo — Multi-Tenant Marketplace</title>
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        :root { color-scheme: light; --ink:#172033; --muted:#5d6b82; --line:#dbe3ef; --brand:#635bff; --brand-dark:#4b45c6; --ok:#087f5b; --warn:#9a6700; --bad:#c92a2a; --bg:#f4f7fb; --card:#fff; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background:radial-gradient(circle at top left,#e6e4ff,transparent 34rem),var(--bg); color:var(--ink); }
        a { color:var(--brand-dark); }
        .wrap { width:min(1120px,calc(100% - 32px)); margin:0 auto; padding:42px 0 56px; }
        .hero { display:flex; justify-content:space-between; gap:24px; align-items:flex-start; margin-bottom:24px; }
        .eyebrow { color:var(--brand-dark); font-weight:800; letter-spacing:.12em; text-transform:uppercase; font-size:.78rem; }
        h1 { font-size:clamp(2rem,5vw,3.5rem); line-height:1.05; margin:.35rem 0 .7rem; letter-spacing:-.04em; }
        .lead { color:var(--muted); font-size:1.05rem; line-height:1.65; max-width:720px; margin:0; }
        .badge { flex:0 0 auto; border:1px solid #cfcaff; background:#efeeff; color:#3730a3; padding:9px 13px; border-radius:999px; font-weight:750; font-size:.88rem; }
        .grid { display:grid; grid-template-columns:minmax(0,1.05fr) minmax(340px,.95fr); gap:22px; align-items:start; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:22px; padding:24px; box-shadow:0 18px 45px rgba(23,32,51,.08); }
        .card + .card { margin-top:22px; }
        h2 { margin:0 0 8px; font-size:1.25rem; letter-spacing:-.02em; }
        h3 { margin:0 0 8px; font-size:1rem; }
        p { line-height:1.6; }
        .muted { color:var(--muted); }
        .small { font-size:.9rem; }
        label { display:block; font-weight:700; margin:16px 0 7px; }
        input, select { width:100%; border:1px solid #bfcadd; border-radius:12px; padding:12px 13px; font:inherit; background:#fff; color:var(--ink); }
        input:focus, select:focus { outline:3px solid rgba(99,91,255,.22); border-color:var(--brand); }
        .row { display:grid; grid-template-columns:1fr 130px; gap:14px; }
        .actions { display:flex; flex-wrap:wrap; gap:10px; margin-top:18px; }
        button { border:0; border-radius:12px; padding:12px 17px; font:inherit; font-weight:800; cursor:pointer; background:var(--brand); color:#fff; transition:.15s ease; }
        button:hover:not(:disabled) { background:var(--brand-dark); transform:translateY(-1px); }
        button.secondary { background:#eef2f7; color:var(--ink); border:1px solid var(--line); }
        button:disabled { opacity:.48; cursor:not-allowed; transform:none; }
        .notice { border-radius:14px; padding:14px 16px; margin:18px 0; line-height:1.55; }
        .notice.warn { background:#fff8db; border:1px solid #f1d27a; color:#664d03; }
        .notice.ok { background:#e6fcf5; border:1px solid #96f2d7; color:#075e45; }
        .notice.error { background:#fff5f5; border:1px solid #ffc9c9; color:#8f1d1d; }
        .notice.info { background:#eef4ff; border:1px solid #c5d9ff; color:#1e3a6e; }
        [hidden] { display:none !important; }
        .steps { counter-reset:step; list-style:none; padding:0; margin:18px 0 0; display:grid; gap:13px; }
        .steps li { display:grid; grid-template-columns:32px 1fr; gap:11px; align-items:start; color:var(--muted); line-height:1.5; }
        .steps li::before { counter-increment:step; content:counter(step); width:32px; height:32px; border-radius:50%; display:grid; place-items:center; background:#efeeff; color:var(--brand-dark); font-weight:850; }
        .radio-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:14px; }
        .choice { border:1px solid var(--line); border-radius:15px; padding:15px; cursor:pointer; margin:0; font-weight:750; }
        .choice:has(input:checked) { border-color:var(--brand); background:#f5f4ff; box-shadow:0 0 0 3px rgba(99,91,255,.13); }
        .choice input { width:auto; margin-right:7px; }
        .choice span { display:block; color:var(--muted); font-weight:500; font-size:.9rem; line-height:1.45; margin-top:6px; }
        .summary { display:flex; justify-content:space-between; gap:18px; border-top:1px dashed var(--line); border-bottom:1px dashed var(--line); padding:16px 0; margin:18px 0; }
        .amount { font-size:1.55rem; font-weight:900; letter-spacing:-.03em; white-space:nowrap; }
        #payment-element { min-height:210px; border:1px solid var(--line); border-radius:16px; padding:18px; background:#fbfcfe; }
        .placeholder { color:var(--muted); display:grid; place-items:center; min-height:174px; text-align:center; line-height:1.55; padding:18px; }
        .test-card { background:#172033; color:#fff; border-radius:17px; padding:19px; margin-top:18px; }
        .test-card code { display:block; font-size:1.12rem; letter-spacing:.06em; margin:9px 0; overflow-wrap:anywhere; }
        .test-card p { color:#cbd5e1; margin:0; }
        .status-line { min-height:1.6em; }
        .spinner { display:inline-block; width:15px; height:15px; border:2px solid rgba(255,255,255,.45); border-top-color:#fff; border-radius:50%; vertical-align:-2px; margin-right:7px; animation:spin .75s linear infinite; }
        @keyframes spin { to { transform:rotate(360deg); } }
        footer { color:var(--muted); margin-top:26px; line-height:1.6; }
        @media (max-width:860px) { .grid{grid-template-columns:1fr}.hero{display:block}.badge{display:inline-block;margin-top:16px}.wrap{padding-top:28px} }
        @media (max-width:560px) { .card{padding:19px}.row,.radio-grid{grid-template-columns:1fr}.summary{display:block}.amount{margin-top:7px} }
    </style>
</head>
<body>
<main class="wrap">
    <header class="hero">
        <div>
            <div class="eyebrow">Multi-Tenant Marketplace · Interactive Sandbox</div>
            <h1>Stripe Payment Element demo</h1>
            <p class="lead">Log in as a demo customer, create or select an unpaid order, and confirm a Stripe test payment. Card details are collected by Stripe — they never pass through this Laravel backend.</p>
        </div>
        <div class="badge">Stripe Test Mode only</div>
    </header>

    @unless($stripeReady)
        <div class="notice warn" role="status">
            <strong>Stripe setup required.</strong>
            This payment page is deployed, but card payment is not enabled in this environment yet.
            Missing server setting{{ count($missingStripeSettings) === 1 ? '' : 's' }}:
            <code>{{ implode(', ', $missingStripeSettings) }}</code>.
            You can still log in and inspect demo services and orders; preparing a PaymentIntent is disabled until Stripe test keys and the webhook signing secret are configured in Railway.
        </div>
    @endunless

    <div id="global-message" class="notice info" role="status" aria-live="polite" hidden></div>

    <div class="grid">
        <section>
            <div class="card">
                <h2>1. Demo customer login</h2>
                <p class="muted">The Alpha customer is prefilled. You can replace it with the Beta customer to pay inside the other tenant. The Sanctum token is kept only in <code>sessionStorage</code> for this browser tab.</p>

                <form id="login-form">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="username" value="customer@marketplace.test" required>

                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" value="Demo@Marketplace2026!" required>

                    <div class="actions">
                        <button id="login-button" type="submit">Log in</button>
                        <button id="logout-button" class="secondary" type="button" hidden>Log out</button>
                        <button id="refresh-button" class="secondary" type="button" hidden>Refresh services &amp; orders</button>
                    </div>
                </form>
                <p id="login-status" class="muted status-line" aria-live="polite">Not logged in yet.</p>
            </div>

            <div class="card">
                <h2>2. Choose what to pay</h2>
                <p class="muted">Amounts are calculated and returned by the server in <strong>{{ $currency }}</strong>, including the marketplace pricing rules. The browser cannot choose the payable total.</p>

                <div class="radio-grid" role="radiogroup" aria-label="Order source">
                    <label class="choice">
                        <input type="radio" name="order-mode" value="new" checked>
                        Create a new order
                        <span>Select a service from the logged-in customer's tenant.</span>
                    </label>
                    <label class="choice">
                        <input type="radio" name="order-mode" value="existing">
                        Pay an unpaid order
                        <span>Select one of this customer's existing Stripe orders.</span>
                    </label>
                </div>

                <div id="new-order-fields">
                    <div class="row">
                        <div>
                            <label for="service">Service</label>
                            <select id="service" disabled>
                                <option value="">Log in to load services</option>
                            </select>
                        </div>
                        <div>
                            <label for="quantity">Quantity</label>
                            <input id="quantity" type="number" min="1" max="10" step="1" value="1">
                        </div>
                    </div>
                    <p class="muted small">The service price shown is its base price. Commission, VAT, and any coupon are applied by Laravel when the order is created.</p>
                </div>

                <div id="existing-order-fields" hidden>
                    <label for="existing-order">Unpaid Stripe order</label>
                    <select id="existing-order" disabled>
                        <option value="">Log in to load orders</option>
                    </select>
                </div>

                <div class="actions">
                    <button id="prepare-button" type="button" disabled>Prepare secure payment</button>
                </div>
                <p id="prepare-status" class="muted status-line" aria-live="polite"></p>
            </div>

            <div class="card">
                <h2>How confirmation works</h2>
                <ol class="steps">
                    <li><div>Laravel creates or selects the order and asks Stripe for a PaymentIntent using the server-side order total.</div></li>
                    <li><div>Stripe Payment Element collects and confirms the card, including 3D Secure redirects when required.</div></li>
                    <li><div>The signed Stripe webhook is the source of truth that marks the order paid and creates wallet and invoice effects.</div></li>
                    <li><div>This page polls the order status. If the webhook is delayed, the verify button asks Laravel to re-retrieve the PaymentIntent from Stripe and process it idempotently.</div></li>
                </ol>
            </div>
        </section>

        <aside>
            <div class="card">
                <h2>3. Pay securely with Stripe</h2>
                <p class="muted">Use only a Stripe test card in this sandbox. Never enter a real card here.</p>

                <div class="summary">
                    <div>
                        <div class="muted small">Selected order</div>
                        <strong id="summary-order">No order prepared yet</strong>
                        <div id="summary-status" class="muted small">Prepare a payment to load Stripe Payment Element.</div>
                    </div>
                    <div id="summary-amount" class="amount">— {{ $currency }}</div>
                </div>

                <form id="payment-form">
                    <div id="payment-element">
                        <div class="placeholder">Stripe Payment Element will appear here after you log in and prepare an order.</div>
                    </div>
                    <div id="payment-message" class="notice info" role="status" aria-live="polite" hidden></div>
                    <div class="actions">
                        <button id="pay-button" type="submit" disabled>Pay now</button>
                        <button id="verify-button" class="secondary" type="button" hidden>Verify with server</button>
                    </div>
                </form>

                <div class="test-card">
                    <strong>Stripe test card</strong>
                    <code>4242 4242 4242 4242</code>
                    <p>Use any future expiry date, any 3-digit CVC, and any name/postal code requested by Stripe.</p>
                </div>
            </div>

            <div class="card">
                <h3>Demo links</h3>
                <p class="muted">Inspect the same flow through the API documentation, or compare Alpha and Beta customers to see tenant isolation.</p>
                <p><a href="/api/documentation">Open Swagger</a> · <a href="https://github.com/Fekryelsherif/Multi-Tenant-Marketplace#live-demo" target="_blank" rel="noopener noreferrer">README Live Demo</a></p>
            </div>
        </aside>
    </div>

    <footer>
        Demo-only data may be changed by other visitors or reset. A successful browser confirmation is not treated as final proof by itself: Laravel confirms the order through the signed webhook, with an authenticated server-side verification fallback.
    </footer>
</main>

<script>
(() => {
    'use strict';

    const config = @json($demoConfig);

    const TOKEN_KEY = 'multiTenantDemoToken';
    const USER_KEY = 'multiTenantDemoUser';
    const ORDER_KEY = 'multiTenantDemoPaymentOrderId';
    const PAYMENT_KEY = 'multiTenantDemoPaymentId';

    const $ = (id) => document.getElementById(id);
    const loginForm = $('login-form');
    const loginButton = $('login-button');
    const logoutButton = $('logout-button');
    const refreshButton = $('refresh-button');
    const loginStatus = $('login-status');
    const serviceSelect = $('service');
    const quantityInput = $('quantity');
    const existingOrderSelect = $('existing-order');
    const prepareButton = $('prepare-button');
    const prepareStatus = $('prepare-status');
    const paymentForm = $('payment-form');
    const payButton = $('pay-button');
    const verifyButton = $('verify-button');
    const paymentMessage = $('payment-message');
    const globalMessage = $('global-message');

    let stripe = null;
    let elements = null;
    let paymentElement = null;
    let clientSecret = null;
    let currentOrder = null;
    let currentPayment = null;
    let services = [];
    let unpaidOrders = [];
    let busy = false;
    let polling = false;

    if (config.publishableKey && window.Stripe) {
        stripe = window.Stripe(config.publishableKey);
    }

    function token() {
        return sessionStorage.getItem(TOKEN_KEY);
    }

    function setBusy(value, button, label) {
        busy = value;
        if (button) {
            if (value) {
                button.dataset.originalLabel = button.innerHTML;
                button.innerHTML = '<span class="spinner" aria-hidden="true"></span>' + label;
            } else if (button.dataset.originalLabel) {
                button.innerHTML = button.dataset.originalLabel;
                delete button.dataset.originalLabel;
            }
        }
        syncButtons();
    }

    function syncButtons() {
        const loggedIn = Boolean(token());
        loginButton.disabled = busy;
        logoutButton.hidden = !loggedIn;
        refreshButton.hidden = !loggedIn;
        refreshButton.disabled = busy;
        prepareButton.disabled = busy || !loggedIn || !config.stripeReady || !stripe;
        payButton.disabled = busy || !clientSecret || !paymentElement;
        verifyButton.disabled = busy || !currentPayment;
    }

    function showMessage(element, message, type = 'info') {
        element.textContent = message;
        element.className = 'notice ' + type;
        element.hidden = false;
    }

    function hideMessage(element) {
        element.hidden = true;
        element.textContent = '';
    }

    function errorMessage(payload, fallback) {
        if (!payload) return fallback;
        if (typeof payload.message === 'string' && payload.message) return payload.message;
        if (payload.errors && typeof payload.errors === 'object') {
            const first = Object.values(payload.errors).flat()[0];
            if (first) return String(first);
        }
        return fallback;
    }

    async function api(path, options = {}) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        const headers = {
            'Accept': 'application/json',
            ...(csrfToken ? {'X-CSRF-TOKEN': csrfToken} : {}),
            ...(options.body ? {'Content-Type': 'application/json'} : {}),
            ...(options.headers || {}),
        };
        const authToken = token();
        if (authToken && options.auth !== false) {
            headers.Authorization = 'Bearer ' + authToken;
        }

        const response = await fetch(path, {
            method: options.method || 'GET',
            headers,
            body: options.body ? JSON.stringify(options.body) : undefined,
            credentials: 'same-origin',
        });

        let payload = null;
        const text = await response.text();
        if (text) {
            try { payload = JSON.parse(text); } catch (_) { payload = {message: text}; }
        }

        if (!response.ok) {
            const error = new Error(errorMessage(payload, 'Request failed with status ' + response.status + '.'));
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    }

    function extractList(payload, keys) {
        for (const key of keys) {
            const value = payload?.[key];
            if (Array.isArray(value)) return value;
            if (Array.isArray(value?.data)) return value.data;
        }
        if (Array.isArray(payload?.data)) return payload.data;
        if (Array.isArray(payload)) return payload;
        return [];
    }

    function money(amount, currency = config.currency) {
        const value = Number(amount);
        if (!Number.isFinite(value)) return '— ' + currency;
        return new Intl.NumberFormat('en-EG', {
            style: 'currency',
            currency: currency || 'EGP',
            minimumFractionDigits: 2,
        }).format(value);
    }

    function selectedMode() {
        return document.querySelector('input[name="order-mode"]:checked')?.value || 'new';
    }

    function updateMode() {
        const existing = selectedMode() === 'existing';
        $('new-order-fields').hidden = existing;
        $('existing-order-fields').hidden = !existing;
    }

    document.querySelectorAll('input[name="order-mode"]').forEach((radio) => {
        radio.addEventListener('change', updateMode);
    });
    updateMode();

    function renderServices() {
        serviceSelect.innerHTML = '';
        if (!services.length) {
            serviceSelect.innerHTML = '<option value="">No active services found for this tenant</option>';
            serviceSelect.disabled = true;
            return;
        }
        for (const service of services) {
            const option = document.createElement('option');
            option.value = service.id;
            option.textContent = service.name + ' — base ' + money(service.base_price ?? service.price);
            serviceSelect.appendChild(option);
        }
        serviceSelect.disabled = false;
    }

    function renderOrders() {
        existingOrderSelect.innerHTML = '';
        if (!unpaidOrders.length) {
            existingOrderSelect.innerHTML = '<option value="">No unpaid Stripe orders found</option>';
            existingOrderSelect.disabled = true;
            return;
        }
        for (const order of unpaidOrders) {
            const option = document.createElement('option');
            option.value = order.id;
            option.textContent = 'Order #' + order.id + ' — ' + money(order.total_amount) + ' — ' + (order.payment_status || order.status || 'unpaid');
            existingOrderSelect.appendChild(option);
        }
        existingOrderSelect.disabled = false;
    }

    async function loadCatalogAndOrders() {
        if (!token()) return;
        loginStatus.textContent = 'Loading this tenant\'s services and your unpaid orders…';

        const [servicePayload, orderPayload] = await Promise.all([
            api('/api/services?per_page=50'),
            api('/api/tenant/my-orders?per_page=50'),
        ]);

        services = extractList(servicePayload, ['services', 'data'])
            .filter((service) => service.is_active === undefined || Boolean(Number(service.is_active)));
        unpaidOrders = extractList(orderPayload, ['orders', 'data'])
            .filter((order) => order.payment_method === 'stripe')
            .filter((order) => !['paid', 'refunded'].includes(String(order.payment_status || '').toLowerCase()))
            .filter((order) => !['paid', 'completed', 'cancelled', 'refunded'].includes(String(order.status || '').toLowerCase()));

        renderServices();
        renderOrders();

        const user = JSON.parse(sessionStorage.getItem(USER_KEY) || 'null');
        loginStatus.textContent = user
            ? 'Logged in as ' + user.email + ' (' + user.type + ', tenant #' + user.tenant_id + ').'
            : 'Logged in.';
        syncButtons();
    }

    function clearSession(message) {
        sessionStorage.removeItem(TOKEN_KEY);
        sessionStorage.removeItem(USER_KEY);
        services = [];
        unpaidOrders = [];
        serviceSelect.innerHTML = '<option value="">Log in to load services</option>';
        serviceSelect.disabled = true;
        existingOrderSelect.innerHTML = '<option value="">Log in to load orders</option>';
        existingOrderSelect.disabled = true;
        loginStatus.textContent = message || 'Not logged in yet.';
        syncButtons();
    }

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        hideMessage(globalMessage);
        setBusy(true, loginButton, 'Logging in…');

        try {
            const payload = await api('/api/auth/login', {
                method: 'POST',
                auth: false,
                body: {
                    email: $('email').value.trim(),
                    password: $('password').value,
                },
            });

            if (!payload.token) throw new Error('Login succeeded but no Sanctum token was returned.');
            if (payload.user?.type !== 'customer') {
                throw new Error('Please use a demo customer account for this payment flow.');
            }

            sessionStorage.setItem(TOKEN_KEY, payload.token);
            sessionStorage.setItem(USER_KEY, JSON.stringify({
                email: payload.user.email,
                type: payload.user.type,
                tenant_id: payload.user.tenant_id,
            }));

            await loadCatalogAndOrders();
            showMessage(globalMessage, 'Login successful. Choose a service or an unpaid order, then prepare the secure payment.', 'ok');

            const pendingOrderId = sessionStorage.getItem(ORDER_KEY);
            if (pendingOrderId) {
                await pollOrderStatus(Number(pendingOrderId), 8);
            }
        } catch (error) {
            clearSession('Login failed.');
            showMessage(globalMessage, error.message || 'Login failed.', 'error');
        } finally {
            setBusy(false, loginButton);
        }
    });

    logoutButton.addEventListener('click', async () => {
        if (busy) return;
        setBusy(true, logoutButton, 'Logging out…');
        try {
            await api('/api/auth/logout', {method: 'POST'});
        } catch (_) {
            // The local tab session is cleared even if the token already expired.
        } finally {
            clearSession('Logged out.');
            setBusy(false, logoutButton);
        }
    });

    refreshButton.addEventListener('click', async () => {
        if (busy) return;
        setBusy(true, refreshButton, 'Refreshing…');
        try {
            await loadCatalogAndOrders();
        } catch (error) {
            handleAuthError(error);
            showMessage(globalMessage, error.message || 'Could not refresh demo data.', 'error');
        } finally {
            setBusy(false, refreshButton);
        }
    });

    function handleAuthError(error) {
        if (error.status === 401) {
            clearSession('Your demo session expired. Please log in again.');
        }
    }

    function setSummary(order, amount, currency, statusText) {
        currentOrder = order || currentOrder;
        $('summary-order').textContent = order ? 'Order #' + order.id : 'No order prepared yet';
        $('summary-amount').textContent = money(amount ?? order?.total_amount, currency || config.currency);
        $('summary-status').textContent = statusText || '';
    }

    async function createOrder() {
        const serviceId = Number(serviceSelect.value);
        const quantity = Math.max(1, Math.min(10, Number(quantityInput.value) || 1));
        if (!serviceId) throw new Error('Choose a service first.');

        const payload = await api('/api/tenant/orders', {
            method: 'POST',
            body: {
                service_id: serviceId,
                quantity,
                payment_method: 'stripe',
                notes: 'Demo Stripe Payment Element order',
            },
        });

        const order = payload.data || payload.order || payload;
        if (!order?.id) throw new Error('The order was created but its ID was not returned.');
        return order;
    }

    function chosenExistingOrder() {
        const id = Number(existingOrderSelect.value);
        const order = unpaidOrders.find((item) => Number(item.id) === id);
        if (!order) throw new Error('Choose an unpaid Stripe order first.');
        return order;
    }

    prepareButton.addEventListener('click', async () => {
        if (busy) return;
        hideMessage(globalMessage);
        hideMessage(paymentMessage);
        verifyButton.hidden = true;

        if (!config.stripeReady || !stripe) {
            showMessage(globalMessage, 'Stripe test configuration is required before a PaymentIntent can be prepared.', 'warn');
            return;
        }

        setBusy(true, prepareButton, 'Preparing…');
        prepareStatus.textContent = selectedMode() === 'new'
            ? 'Creating the order on the server…'
            : 'Loading the selected order…';

        try {
            const order = selectedMode() === 'new' ? await createOrder() : chosenExistingOrder();
            currentOrder = order;
            sessionStorage.setItem(ORDER_KEY, String(order.id));
            setSummary(order, order.total_amount, config.currency, 'Order ready. Creating a Stripe PaymentIntent…');
            prepareStatus.textContent = 'Creating a Stripe PaymentIntent for order #' + order.id + '…';

            const idempotencyKey = window.crypto?.randomUUID
                ? window.crypto.randomUUID()
                : 'demo-' + Date.now() + '-' + Math.random().toString(16).slice(2);

            const payload = await api('/api/payments/orders/payment-intent/create', {
                method: 'POST',
                headers: {'Idempotency-Key': idempotencyKey},
                body: {order_id: order.id},
            });

            clientSecret = payload.client_secret || payload.payment?.client_secret;
            currentPayment = payload.payment || null;
            if (!clientSecret || !currentPayment?.id) {
                throw new Error('Stripe PaymentIntent was not returned correctly.');
            }

            sessionStorage.setItem(PAYMENT_KEY, String(currentPayment.id));

            if (paymentElement) {
                paymentElement.destroy();
                paymentElement = null;
            }
            $('payment-element').innerHTML = '';

            elements = stripe.elements({
                clientSecret,
                appearance: {
                    theme: 'stripe',
                    variables: {
                        colorPrimary: '#635bff',
                        borderRadius: '12px',
                        fontFamily: 'Inter, system-ui, sans-serif',
                    },
                },
            });
            paymentElement = elements.create('payment', {layout: 'tabs'});
            paymentElement.on('ready', () => syncButtons());
            paymentElement.mount('#payment-element');

            const amount = currentPayment.amount ?? order.total_amount;
            const currency = payload.currency || currentPayment.currency || config.currency;
            setSummary(order, amount, currency, 'PaymentIntent ready. Enter a Stripe test card below.');
            prepareStatus.textContent = 'Secure payment form ready for order #' + order.id + '.';
            showMessage(paymentMessage, 'Stripe Payment Element is ready. Use test card 4242 4242 4242 4242.', 'info');
            await loadCatalogAndOrders().catch(() => {});
        } catch (error) {
            handleAuthError(error);
            clientSecret = null;
            currentPayment = null;
            prepareStatus.textContent = '';
            showMessage(globalMessage, error.message || 'Could not prepare the payment.', 'error');
        } finally {
            setBusy(false, prepareButton);
        }
    });

    async function fetchOrder(orderId) {
        const payload = await api('/api/tenant/orders/' + encodeURIComponent(orderId));
        return payload.data || payload.order || payload;
    }

    function isPaid(order) {
        return String(order?.payment_status || '').toLowerCase() === 'paid'
            || ['paid', 'completed'].includes(String(order?.status || '').toLowerCase());
    }

    async function pollOrderStatus(orderId, attempts = 15) {
        if (!orderId || polling || !token()) return null;
        polling = true;
        verifyButton.hidden = true;

        try {
            for (let attempt = 1; attempt <= attempts; attempt++) {
                try {
                    const order = await fetchOrder(orderId);
                    currentOrder = order;
                    setSummary(
                        order,
                        order.total_amount,
                        config.currency,
                        isPaid(order)
                            ? 'Confirmed paid by the server.'
                            : 'Waiting for the signed Stripe webhook to confirm this order…'
                    );

                    if (isPaid(order)) {
                        showMessage(paymentMessage, 'Payment confirmed. Order #' + order.id + ' is paid; wallet and invoice effects are handled by Laravel after the webhook.', 'ok');
                        sessionStorage.removeItem(ORDER_KEY);
                        sessionStorage.removeItem(PAYMENT_KEY);
                        await loadCatalogAndOrders().catch(() => {});
                        return order;
                    }
                } catch (error) {
                    handleAuthError(error);
                    if (error.status === 401) return null;
                }

                if (attempt < attempts) {
                    await new Promise((resolve) => setTimeout(resolve, 2000));
                }
            }

            showMessage(
                paymentMessage,
                'Stripe accepted the payment, but the order is not marked paid yet. The webhook may still be delayed; use “Verify with server” to ask Laravel to re-retrieve the PaymentIntent from Stripe.',
                'warn'
            );
            verifyButton.hidden = !currentPayment && !sessionStorage.getItem(PAYMENT_KEY);
            return null;
        } finally {
            polling = false;
            syncButtons();
        }
    }

    paymentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy || !stripe || !elements || !clientSecret) return;

        hideMessage(paymentMessage);
        setBusy(true, payButton, 'Processing…');

        try {
            const submitResult = await elements.submit();
            if (submitResult.error) {
                throw new Error(submitResult.error.message || 'Please check the payment details.');
            }

            const result = await stripe.confirmPayment({
                elements,
                clientSecret,
                confirmParams: {
                    return_url: window.location.origin + window.location.pathname,
                },
                redirect: 'if_required',
            });

            if (result.error) {
                throw new Error(result.error.message || 'Stripe could not confirm this payment.');
            }

            const intent = result.paymentIntent;
            if (!intent) {
                showMessage(paymentMessage, 'Stripe is redirecting you to complete authentication…', 'info');
                return;
            }

            if (intent.status === 'succeeded' || intent.status === 'processing') {
                showMessage(
                    paymentMessage,
                    intent.status === 'succeeded'
                        ? 'Stripe confirmed the test payment. Waiting for Laravel webhook confirmation…'
                        : 'Stripe is processing the payment. Waiting for Laravel confirmation…',
                    'info'
                );
                setBusy(false, payButton);
                await pollOrderStatus(currentOrder?.id || Number(sessionStorage.getItem(ORDER_KEY)));
                return;
            }

            showMessage(paymentMessage, 'Payment status: ' + intent.status + '. Please follow Stripe\'s instructions or try another test card.', 'warn');
        } catch (error) {
            showMessage(paymentMessage, error.message || 'Payment failed. Please try again.', 'error');
        } finally {
            setBusy(false, payButton);
        }
    });

    verifyButton.addEventListener('click', async () => {
        if (busy) return;
        const paymentId = currentPayment?.id || sessionStorage.getItem(PAYMENT_KEY);
        const orderId = currentOrder?.id || Number(sessionStorage.getItem(ORDER_KEY));
        if (!paymentId) {
            showMessage(paymentMessage, 'Prepare a payment first so the server knows which PaymentIntent to verify.', 'warn');
            return;
        }

        setBusy(true, verifyButton, 'Verifying…');
        try {
            await api('/api/manual-payment-complete/' + encodeURIComponent(paymentId), {method: 'POST'});
            showMessage(paymentMessage, 'Server verification completed. Checking the order status…', 'info');
            setBusy(false, verifyButton);
            await pollOrderStatus(orderId, 5);
        } catch (error) {
            handleAuthError(error);
            showMessage(paymentMessage, error.message || 'Server verification could not complete yet.', 'error');
        } finally {
            setBusy(false, verifyButton);
        }
    });

    async function handleStripeReturn() {
        const params = new URLSearchParams(window.location.search);
        const returnedClientSecret = params.get('payment_intent_client_secret');
        const redirectStatus = params.get('redirect_status');
        if (!returnedClientSecret) return;

        // Remove the client secret from the visible URL/history as soon as it
        // has been read. It is never stored by this page.
        window.history.replaceState({}, document.title, window.location.pathname);

        if (!stripe) {
            showMessage(globalMessage, 'You returned from Stripe, but Stripe.js could not be initialized because the publishable key is missing.', 'warn');
            return;
        }

        showMessage(paymentMessage, 'Checking the payment result returned by Stripe…', 'info');

        try {
            const {paymentIntent, error} = await stripe.retrievePaymentIntent(returnedClientSecret);
            if (error) throw new Error(error.message || 'Could not retrieve the PaymentIntent.');
            if (!paymentIntent) throw new Error('Stripe did not return a PaymentIntent.');

            const orderId = Number(paymentIntent.metadata?.reference_id || sessionStorage.getItem(ORDER_KEY));
            const amount = Number(paymentIntent.amount || 0) / 100;
            const currency = String(paymentIntent.currency || config.currency).toUpperCase();
            if (orderId) {
                sessionStorage.setItem(ORDER_KEY, String(orderId));
                currentOrder = {id: orderId, total_amount: amount};
                setSummary(currentOrder, amount, currency, 'Stripe status: ' + paymentIntent.status + '.');
            }

            if (paymentIntent.status === 'succeeded' || paymentIntent.status === 'processing') {
                showMessage(paymentMessage, 'Stripe returned a ' + paymentIntent.status + ' payment. Waiting for Laravel webhook confirmation…', 'info');
                if (token() && orderId) {
                    await pollOrderStatus(orderId);
                } else {
                    showMessage(globalMessage, 'Log in with the same demo customer to check the final order status.', 'info');
                }
            } else if (paymentIntent.status === 'requires_payment_method') {
                showMessage(paymentMessage, 'The payment was not completed. Please prepare the payment again and try another Stripe test card.', 'error');
            } else {
                showMessage(paymentMessage, 'Stripe payment status: ' + paymentIntent.status + (redirectStatus ? ' (' + redirectStatus + ')' : '') + '.', 'warn');
            }
        } catch (error) {
            showMessage(paymentMessage, error.message || 'Could not check the returned payment.', 'error');
        }
    }

    (async () => {
        syncButtons();
        if (token()) {
            try {
                await loadCatalogAndOrders();
            } catch (error) {
                handleAuthError(error);
                if (error.status !== 401) {
                    showMessage(globalMessage, error.message || 'Could not load demo data.', 'error');
                }
            }
        }
        await handleStripeReturn();
        syncButtons();
    })();
})();
</script>
</body>
</html>
