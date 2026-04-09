<?php

require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/stripe_helpers.php';

cc_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'stripe_checkout') {
    header('Location: subscription.php');
    exit;
}

$cfg = cc_stripe_config();
$vendor = dirname(__DIR__) . '/vendor/autoload.php';
if (!$cfg || !is_readable($vendor)) {
    $_SESSION['stripe_error'] = 'Stripe is not configured.';
    header('Location: subscription.php');
    exit;
}

require_once $vendor;

$uid = (int) $_SESSION['user_id'];
$planId = (int) ($_POST['plan_id'] ?? 0);

$st = $conn->prepare('SELECT * FROM subscription_plans WHERE id = ?');
$st->bind_param('i', $planId);
$st->execute();
$plan = $st->get_result()->fetch_assoc();
$st->close();

if (!$plan || (int) $plan['price_monthly_cents'] <= 0) {
    $_SESSION['stripe_error'] = 'Choose a paid plan for Stripe checkout.';
    header('Location: subscription.php');
    exit;
}

$unitAmount = (int) $plan['price_monthly_cents'];
$currency = 'cad';

\Stripe\Stripe::setApiKey($cfg['secret_key']);

$emailSt = $conn->prepare('SELECT email, stripe_customer_id FROM users WHERE id = ?');
$emailSt->bind_param('i', $uid);
$emailSt->execute();
$urow = $emailSt->get_result()->fetch_assoc();
$emailSt->close();

$customerId = $urow['stripe_customer_id'] ?? null;
if ($customerId === null || $customerId === '') {
    $cu = \Stripe\Customer::create([
        'email' => $urow['email'] ?? null,
        'metadata' => ['user_id' => (string) $uid],
    ]);
    $customerId = $cu->id;
    $up = $conn->prepare('UPDATE users SET stripe_customer_id = ? WHERE id = ?');
    $up->bind_param('si', $customerId, $uid);
    $up->execute();
    $up->close();
}

$base = cc_stripe_pages_base_url();

$session = \Stripe\Checkout\Session::create([
    'mode' => 'payment',
    'customer' => $customerId,
    'line_items' => [[
        'price_data' => [
            'currency' => $currency,
            'product_data' => [
                'name' => (string) ($plan['name'] ?? 'Career Coach'),
            ],
            'unit_amount' => $unitAmount,
        ],
        'quantity' => 1,
    ]],
    'success_url' => $base . '/subscription.php?stripe=success&session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $base . '/subscription.php?stripe=cancel',
    'metadata' => [
        'user_id' => (string) $uid,
        'plan_id' => (string) $planId,
    ]
]);

header('Location: ' . $session->url);
exit;
