<?php
require_once __DIR__ . '/inc/init.php';

$error = '';

if (!empty($_SESSION['user_id'])) {
    cc_redirect_role_home();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($email === '' || $pass === '') {
        $error = 'Enter email and password.';
    } else {
        $st = $conn->prepare('SELECT id, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        $st->bind_param('s', $email);
        $st->execute();
        $res = $st->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $st->close();
        if (!$row || $row['status'] !== 'active' || !password_verify($pass, $row['password_hash'])) {
            $error = 'Invalid credentials or inactive account.';
        } else {
            $_SESSION['user_id'] = (int) $row['id'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['role'] = $row['role'];
            cc_redirect_role_home();
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/inc/cc_header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card cc-card shadow">
            <div class="card-header">Log in</div>
            <div class="card-body text-light">
                <?php if ($error): ?><div class="alert alert-danger"><?php echo cc_h($error); ?></div><?php endif; ?>
                <form method="post" action="">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control bg-dark text-light border-secondary" name="email" id="email" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control bg-dark text-light border-secondary" name="password" id="password" required>
                    </div>
                    <button type="submit" class="btn btn-warning btn-block">Log in</button>
                </form>
                <p class="mt-3 mb-0 small text-muted-cc">New here? <a href="register.php" class="text-warning">Create an account</a></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
