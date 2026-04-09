<?php

/**
 * @return array{secret_key: string, webhook_secret: string}|null
 */
function cc_stripe_config(): ?array
{
    $path = __DIR__ . '/stripe_config.php';
    if (!is_readable($path)) {
        // Convenience for local dev: allow using the example file if stripe_config.php isn't present.
        $path = __DIR__ . '/stripe_config.example.php';
    }
    $c = require $path;
    if (!is_array($c) || ($c['secret_key'] ?? '') === '') {
        return null;
    }

    return $c;
}

function cc_stripe_enabled(): bool
{
    return cc_stripe_config() !== null
        && is_readable(dirname(__DIR__, 2) . '/vendor/autoload.php');
}

/** Base URL for pages/ (subscription success/cancel redirects). */
function cc_stripe_pages_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/pages')), '/');

    return $scheme . '://' . $host . $dir;
}

/** Map Stripe subscription status to our user_subscriptions.status */
function cc_stripe_map_status(string $stripeStatus): string
{
    $m = [
        'active' => 'active',
        'trialing' => 'trialing',
        'past_due' => 'past_due',
        'canceled' => 'cancelled',
        'unpaid' => 'past_due',
        'incomplete' => 'past_due',
        'incomplete_expired' => 'cancelled',
        'paused' => 'past_due',
    ];

    return $m[$stripeStatus] ?? 'active';
}
