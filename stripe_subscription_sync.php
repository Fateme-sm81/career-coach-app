<?php

/**
 * Persist Stripe subscription + customer id for a user.
 *
 * @param \Stripe\Subscription $sub
 */
function cc_stripe_sync_subscription_from_stripe(mysqli $conn, $sub, int $userId, int $planId): void
{
    $userId = (int) $userId;
    $planId = (int) $planId;

    $customerId = is_string($sub->customer) ? $sub->customer : $sub->customer->id;
    $uc = $conn->prepare('UPDATE users SET stripe_customer_id = ? WHERE id = ?');
    $uc->bind_param('si', $customerId, $userId);
    $uc->execute();
    $uc->close();

    $status = cc_stripe_map_status($sub->status);
    $ps = date('Y-m-d', (int) $sub->current_period_start);
    $pe = date('Y-m-d', (int) $sub->current_period_end);
    $sid = $sub->id;

    $existing = $conn->prepare('SELECT id FROM user_subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $existing->bind_param('i', $userId);
    $existing->execute();
    $row = $existing->get_result()->fetch_assoc();
    $existing->close();

    if ($row) {
        $u = $conn->prepare('UPDATE user_subscriptions SET plan_id = ?, status = ?, current_period_start = ?, current_period_end = ?, external_ref = ? WHERE id = ?');
        $rid = (int) $row['id'];
        $u->bind_param('issssi', $planId, $status, $ps, $pe, $sid, $rid);
        $u->execute();
        $u->close();
    } else {
        $ins = $conn->prepare('INSERT INTO user_subscriptions (user_id, plan_id, status, current_period_start, current_period_end, external_ref) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->bind_param('iissss', $userId, $planId, $status, $ps, $pe, $sid);
        $ins->execute();
        $ins->close();
    }
}

/** Downgrade to Basic (plan id 1) when subscription ends or is canceled. */
function cc_stripe_downgrade_to_basic(mysqli $conn, int $userId): void
{
    $userId = (int) $userId;
    $basicId = 1;
    $st = $conn->prepare('SELECT id FROM subscription_plans WHERE code = ? LIMIT 1');
    $code = 'basic';
    $st->bind_param('s', $code);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();
    if ($r) {
        $basicId = (int) $r['id'];
    }
    $start = date('Y-m-d');
    $end = date('Y-m-d', strtotime('+10 years'));
    $ex = $conn->prepare('SELECT id FROM user_subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $ex->bind_param('i', $userId);
    $ex->execute();
    $row = $ex->get_result()->fetch_assoc();
    $ex->close();
    $active = 'active';
    if ($row) {
        $rid = (int) $row['id'];
        $u = $conn->prepare('UPDATE user_subscriptions SET plan_id = ?, status = ?, current_period_start = ?, current_period_end = ?, external_ref = NULL WHERE id = ?');
        $u->bind_param('isssi', $basicId, $active, $start, $end, $rid);
        $u->execute();
        $u->close();
    }
}

/** Resolve plan id from Stripe Price id. */
function cc_stripe_plan_id_by_price(mysqli $conn, string $priceId): ?int
{
    $st = $conn->prepare('SELECT id FROM subscription_plans WHERE stripe_price_id = ? LIMIT 1');
    $st->bind_param('s', $priceId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();

    return $r ? (int) $r['id'] : null;
}

/**
 * Sync from customer.subscription.updated (plan may change at renewal).
 *
 * @param \Stripe\Subscription $sub
 */
function cc_stripe_handle_subscription_updated(mysqli $conn, $sub): void
{
    $cid = is_string($sub->customer) ? $sub->customer : $sub->customer->id;
    $ust = $conn->prepare('SELECT id FROM users WHERE stripe_customer_id = ? LIMIT 1');
    $ust->bind_param('s', $cid);
    $ust->execute();
    $u = $ust->get_result()->fetch_assoc();
    $ust->close();
    if (!$u) {
        return;
    }
    $userId = (int) $u['id'];
    if (in_array($sub->status, ['canceled', 'incomplete_expired'], true)) {
        cc_stripe_downgrade_to_basic($conn, $userId);

        return;
    }
    $priceId = $sub->items->data[0]->price->id ?? '';
    $planId = cc_stripe_plan_id_by_price($conn, $priceId);
    if ($planId === null) {
        return;
    }
    cc_stripe_sync_subscription_from_stripe($conn, $sub, $userId, $planId);
}

/**
 * @param \Stripe\Subscription $sub
 */
function cc_stripe_handle_subscription_deleted(mysqli $conn, $sub): void
{
    $cid = is_string($sub->customer) ? $sub->customer : $sub->customer->id;
    $ust = $conn->prepare('SELECT id FROM users WHERE stripe_customer_id = ? LIMIT 1');
    $ust->bind_param('s', $cid);
    $ust->execute();
    $u = $ust->get_result()->fetch_assoc();
    $ust->close();
    if (!$u) {
        return;
    }
    cc_stripe_downgrade_to_basic($conn, (int) $u['id']);
}
