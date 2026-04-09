<?php
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/stripe_helpers.php';

cc_require_login();

$uid = (int) $_SESSION['user_id'];
$msg = '';

if (!empty($_SESSION['stripe_error'])) {
    $msg = (string) $_SESSION['stripe_error'];
    unset($_SESSION['stripe_error']);
}

if (isset($_GET['stripe'])) {
    if ($_GET['stripe'] === 'success') {
        $msg = 'Checkout completed. Verifying payment...';
    } elseif ($_GET['stripe'] === 'cancel') {
        $msg = 'Checkout was cancelled. No charge was made.';
    }
}

$stripeReady = cc_stripe_enabled() && cc_stripe_config() !== null;

// Project demo mode: one-time charge to activate access immediately (no Stripe webhook needed).
if ($stripeReady && ($_GET['stripe'] ?? '') === 'success') {
    $sessionId = trim((string) ($_GET['session_id'] ?? ''));
    if ($sessionId !== '') {
        try {
            $cfg = cc_stripe_config();
            $vendor = dirname(__DIR__) . '/vendor/autoload.php';
            if (is_readable($vendor)) {
                require_once $vendor;
            }

            if ($cfg && !empty($cfg['secret_key']) && class_exists('\\Stripe\\Stripe')) {
                \Stripe\Stripe::setApiKey($cfg['secret_key']);
                $checkoutSession = \Stripe\Checkout\Session::retrieve($sessionId);

                $paymentStatus = (string) ($checkoutSession->payment_status ?? '');
                $checkoutMode = (string) ($checkoutSession->mode ?? '');
                $checkoutStatus = (string) ($checkoutSession->status ?? '');

                $metaUserId = (int) ($checkoutSession->metadata->user_id ?? 0);
                $metaPlanId = (int) ($checkoutSession->metadata->plan_id ?? 0);

                if ($checkoutMode !== 'payment') {
                    $msg = 'Payment verification failed (wrong checkout mode).';
                } elseif ($metaUserId !== $uid) {
                    $msg = 'Payment verification failed (user mismatch).';
                } elseif (!in_array($paymentStatus, ['paid'], true) && $checkoutStatus !== 'complete') {
                    $msg = 'Payment not marked as paid yet. Please try again in a moment.';
                } elseif ($metaPlanId <= 0) {
                    $msg = 'Payment verification failed (missing plan).';
                } else {
                    // Idempotency: do not grant twice for the same checkout session.
                    $dup = $conn->prepare('SELECT id FROM user_subscriptions WHERE user_id = ? AND external_ref = ? LIMIT 1');
                    $dup->bind_param('is', $uid, $sessionId);
                    $dup->execute();
                    $dupRow = $dup->get_result()->fetch_assoc();
                    $dup->close();

                    if (!$dupRow) {
                        $planId = $metaPlanId;
                        $start = date('Y-m-d');
                        $end = date('Y-m-d', strtotime('+1 month'));

                        // Update existing active row if present; otherwise insert.
                        $up = $conn->prepare('UPDATE user_subscriptions
                            SET plan_id = ?, current_period_start = ?, current_period_end = ?, status = "active", external_ref = ?
                            WHERE user_id = ? AND status = "active"');
                        $up->bind_param('isssi', $planId, $start, $end, $sessionId, $uid);
                        $up->execute();

                        if ($up->affected_rows === 0) {
                            $up->close();
                            $ins = $conn->prepare('INSERT INTO user_subscriptions (user_id, plan_id, status, current_period_start, current_period_end, external_ref)
                                VALUES (?, ?, "active", ?, ?, ?)');
                            $ins->bind_param('iisss', $uid, $planId, $start, $end, $sessionId);
                            $ins->execute();
                            $ins->close();
                        } else {
                            $up->close();
                        }
                    }

                    $msg = 'Payment successful. Your plan has been activated.';
                }
            }
        } catch (Exception $e) {
            $msg = 'Payment verification failed. Please try again.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upgrade') {
    $pid = (int) ($_POST['plan_id'] ?? 0);
    $chk = $conn->prepare('SELECT id, price_monthly_cents, stripe_price_id FROM subscription_plans WHERE id = ?');
    $chk->bind_param('i', $pid);
    $chk->execute();
    $prow = $chk->get_result()->fetch_assoc();
    $chk->close();
    if ($prow && (int) $prow['price_monthly_cents'] === 0) {
        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime('+1 month'));
        $up = $conn->prepare('UPDATE user_subscriptions SET plan_id = ?, current_period_start = ?, current_period_end = ?, status = "active" WHERE user_id = ? AND status = "active"');
        $up->bind_param('issi', $pid, $start, $end, $uid);
        if ($up->execute() && $up->affected_rows === 0) {
            $ins = $conn->prepare('INSERT INTO user_subscriptions (user_id, plan_id, status, current_period_start, current_period_end) VALUES (?, ?, "active", ?, ?)');
            $ins->bind_param('iiss', $uid, $pid, $start, $end);
            $ins->execute();
            $ins->close();
        }
        $up->close();
        $msg = 'Plan set to Basic (no payment).';
    } elseif ($prow && $stripeReady) {
        $msg = 'Use the Pay with Stripe button for paid plans.';
    } elseif ($prow) {
        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime('+1 month'));
        $up = $conn->prepare('UPDATE user_subscriptions SET plan_id = ?, current_period_start = ?, current_period_end = ?, status = "active" WHERE user_id = ? AND status = "active"');
        $up->bind_param('issi', $pid, $start, $end, $uid);
        if ($up->execute() && $up->affected_rows === 0) {
            $ins = $conn->prepare('INSERT INTO user_subscriptions (user_id, plan_id, status, current_period_start, current_period_end) VALUES (?, ?, "active", ?, ?)');
            $ins->bind_param('iiss', $uid, $pid, $start, $end);
            $ins->execute();
            $ins->close();
        }
        $up->close();
        $msg = 'Plan updated (demo — configure Stripe for real billing).';
    }
}

$current = cc_active_subscription($conn, $uid);
$plans = $conn->query('SELECT * FROM subscription_plans ORDER BY price_monthly_cents ASC');

$pageTitle = 'Subscription';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-info"><?php echo cc_h($msg); ?></div><?php endif; ?>

<?php if ($stripeReady): ?>
    <p class="small text-muted-cc mb-3">Paid plans use <strong class="text-warning">Stripe Checkout</strong>. For this project demo, we activate access right after a successful card payment (no webhook required).</p>
<?php else: ?>
    <p class="small text-muted-cc mb-3">Stripe is not configured.</p>
<?php endif; ?>

<?php if ($current): ?>
    <p class="text-light">Current plan: <strong class="text-warning"><?php echo cc_h($current['name']); ?></strong>
        until <?php echo cc_h($current['current_period_end']); ?>.
        <?php if (!empty($current['external_ref'])): ?>
            <span class="small text-muted-cc">(Stripe payment)</span>
        <?php endif; ?>
    </p>
<?php else: ?>
    <p class="text-muted-cc">No active subscription row; Basic entitlements apply.</p>
<?php endif; ?>

<div class="row">
    <?php if ($plans): while ($p = $plans->fetch_assoc()): ?>
        <?php
        $pid = (int) $p['id'];
        $priceCents = (int) $p['price_monthly_cents'];
        $useStripe = $stripeReady && $priceCents > 0;
        ?>
        <div class="col-md-4 mb-4">
            <div class="card cc-card h-100">
                <div class="card-header"><?php echo cc_h($p['name']); ?>
                    <?php if ($priceCents === 0): ?>
                        <span class="badge badge-secondary">Free</span>
                    <?php else: ?>
                        <span class="badge badge-warning">$<?php echo number_format($priceCents / 100, 2); ?>/mo</span>
                    <?php endif; ?>
                </div>
                <div class="card-body small text-muted-cc">
                    <ul class="pl-3 mb-3">
                        <li>Resume (max <?php echo (int) $p['resume_template_max'] >= 9999 ? 'unlimited' : (int) $p['resume_template_max']; ?>)</li>
                        <li>AI suggestions / mo: <?php echo (int) $p['ai_suggestions_monthly'] >= 9999 ? 'unlimited' : (int) $p['ai_suggestions_monthly']; ?></li>
                        <li>Coach sessions / mo: <?php echo (int) $p['coach_sessions_monthly'] >= 9999 ? 'unlimited' : (int) $p['coach_sessions_monthly']; ?></li>
                        <li>Mentor consultations / mo: <?php echo (int) $p['mentor_consultations_monthly'] >= 9999 ? 'unlimited' : (int) $p['mentor_consultations_monthly']; ?></li>
                        <li>Job search: <?php echo cc_h($p['job_search_level']); ?></li>
                        <li>Resource library: <?php echo !empty($p['resource_library']) ? 'Yes' : 'No'; ?></li>
                        <li>Progress reports: <?php echo !empty($p['progress_reports']) ? 'Yes' : 'No'; ?></li>
                        <li>Priority booking: <?php echo !empty($p['priority_booking']) ? 'Yes' : 'No'; ?></li>
                    </ul>
                    <?php if ($useStripe): ?>
                        <form method="post" action="stripe-checkout.php">
                            <input type="hidden" name="action" value="stripe_checkout">
                            <input type="hidden" name="plan_id" value="<?php echo $pid; ?>">
                            <button type="submit" class="btn btn-warning btn-block">Pay with Stripe</button>
                        </form>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="action" value="upgrade">
                            <input type="hidden" name="plan_id" value="<?php echo $pid; ?>">
                            <button type="submit" class="btn btn-outline-warning btn-block"><?php echo $priceCents === 0 ? 'Use Basic' : 'Select plan (demo)'; ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endwhile; endif; ?>
</div>

<h5 class="text-warning mt-3">Extra paid services</h5>
<p class="small text-muted-cc">Book add-ons from the database table <code>extra_services</code> (resume review, mock interview). You can add Stripe Payment Links or Checkout for one-time payments separately.</p>
<?php
$xs = $conn->query('SELECT name, price_cents, duration_minutes FROM extra_services ORDER BY price_cents');
if ($xs && $xs->num_rows):
?>
<ul class="list-unstyled">
    <?php while ($x = $xs->fetch_assoc()): ?>
        <li class="mb-1"><?php echo cc_h($x['name']); ?> — $<?php echo number_format($x['price_cents'] / 100, 2); ?>
            <?php if ($x['duration_minutes']): ?>(<?php echo (int) $x['duration_minutes']; ?> min)<?php endif; ?>
        </li>
    <?php endwhile; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
