<?php

/**
 * Stripe webhook — do not browse to this URL; add it in Stripe Dashboard → Webhooks.
 * Events: checkout.session.completed, customer.subscription.updated, customer.subscription.deleted
 */

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/inc/stripe_helpers.php';
require_once __DIR__ . '/inc/stripe_subscription_sync.php';

$vendor = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_readable($vendor)) {
    http_response_code(500);
    exit;
}
require_once $vendor;

$cfg = cc_stripe_config();
if (!$cfg || ($cfg['webhook_secret'] ?? '') === '') {
    http_response_code(500);
    exit;
}

\Stripe\Stripe::setApiKey($cfg['secret_key']);

$payload = (string) @file_get_contents('php://input');
$sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    $event = \Stripe\Webhook::constructEvent($payload, $sig, $cfg['webhook_secret']);
} catch (Exception $e) {
    http_response_code(400);
    exit;
}

switch ($event->type) {
    case 'checkout.session.completed':
        $session = $event->data->object;
        $uid = (int) ($session->metadata->user_id ?? 0);
        $planId = (int) ($session->metadata->plan_id ?? 0);
        $subId = $session->subscription ?? null;
        if ($uid > 0 && $planId > 0 && is_string($subId) && $subId !== '') {
            $sub = \Stripe\Subscription::retrieve($subId);
            cc_stripe_sync_subscription_from_stripe($conn, $sub, $uid, $planId);
        }
        break;
    case 'customer.subscription.updated':
        cc_stripe_handle_subscription_updated($conn, $event->data->object);
        break;
    case 'customer.subscription.deleted':
        cc_stripe_handle_subscription_deleted($conn, $event->data->object);
        break;
    default:
        break;
}

http_response_code(200);
header('Content-Type: application/json');
echo json_encode(['received' => true]);
