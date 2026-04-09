<?php
require_once __DIR__ . '/inc/init.php';

$error = '';
$success = '';

if (!empty($_SESSION['user_id'])) {
    cc_redirect_role_home();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');

    if ($email === '' || $pass === '' || strlen($pass) < 8) {
        $error = 'Valid email and password (8+ characters) are required.';
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $st = $conn->prepare('INSERT INTO users (email, password_hash, role, status) VALUES (?, ?, "student", "active")');
        $st->bind_param('ss', $email, $hash);
        if ($st->execute()) {
            $uid = (int) $conn->insert_id;
            $st->close();

            $p = $conn->prepare('INSERT INTO user_profiles (user_id, first_name, last_name) VALUES (?, ?, ?)');
            $p->bind_param('iss', $uid, $first, $last);
            $p->execute();
            $p->close();

            $planId = 1;
            $pq = $conn->query("SELECT id FROM subscription_plans WHERE code = 'basic' LIMIT 1");
            if ($pq && $prow = $pq->fetch_assoc()) {
                $planId = (int) $prow['id'];
            }
            $start = date('Y-m-d');
            $end = date('Y-m-d', strtotime('+1 year'));
            $s = $conn->prepare('INSERT INTO user_subscriptions (user_id, plan_id, status, current_period_start, current_period_end) VALUES (?, ?, "active", ?, ?)');
            $s->bind_param('iiss', $uid, $planId, $start, $end);
            $s->execute();
            $s->close();

            $n = $conn->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (?, "welcome", "Welcome", ?)');
            $body = 'Your account is active. Complete your profile to get better recommendations.';
            $n->bind_param('is', $uid, $body);
            $n->execute();
            $n->close();

            $success = 'Account created. You can log in.';
        } else {
            $error = 'Email may already be registered.';
            $st->close();
        }
    }
}

$pageTitle = 'Register';
require __DIR__ . '/inc/cc_header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card cc-card shadow">
            <div class="card-header">Create your account</div>
            <div class="card-body text-light">
                <?php if ($error): ?><div class="alert alert-danger"><?php echo cc_h($error); ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success"><?php echo cc_h($success); ?> <a href="login.php" class="alert-link">Log in</a></div><?php endif; ?>
                <form method="post" action="">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control bg-dark text-light border-secondary" name="email" id="email" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="first_name">First name</label>
                            <input type="text" class="form-control bg-dark text-light border-secondary" name="first_name" id="first_name">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="last_name">Last name</label>
                            <input type="text" class="form-control bg-dark text-light border-secondary" name="last_name" id="last_name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password">Password (min 8 characters)</label>
                        <input type="password" class="form-control bg-dark text-light border-secondary" name="password" id="password" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn-warning btn-block">Register</button>
                </form>
                <p class="mt-3 mb-0 small text-muted-cc">Already have an account? <a href="login.php" class="text-warning">Log in</a></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
