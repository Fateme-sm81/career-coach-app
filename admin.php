<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['admin']);

$superEmail = 'superadmin@careercoach.local';
if (($_SESSION['email'] ?? '') === $superEmail) {
    header('Location: admin-manage.php');
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $st = $_POST['new_status'] ?? '';
    if ($uid > 0 && in_array($st, ['active', 'suspended'], true)) {
        $self = (int) $_SESSION['user_id'];
        if ($uid !== $self) {
            $up = $conn->prepare('UPDATE users SET status = ? WHERE id = ?');
            $up->bind_param('si', $st, $uid);
            $up->execute();
            $up->close();
            $msg = 'User status updated.';
        } else {
            $msg = 'You cannot suspend your own account.';
        }
    }
}

$users = $conn->query('SELECT id, email, role, status, created_at FROM users ORDER BY id DESC LIMIT 200');
$stats = $conn->query('SELECT role, COUNT(*) AS c FROM users GROUP BY role');

$pageTitle = 'Admin';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-info"><?php echo cc_h($msg); ?></div><?php endif; ?>

<div class="row mb-4">
    <?php if ($stats): while ($s = $stats->fetch_assoc()): ?>
        <div class="col-auto">
            <span class="badge badge-warning"><?php echo cc_h($s['role']); ?></span>
            <span class="text-light"><?php echo (int) $s['c']; ?></span>
        </div>
    <?php endwhile; endif; ?>
</div>

<div class="card cc-card">
    <div class="card-header">Users</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-cc table-sm mb-0">
                <thead><tr><th>ID</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th></th></tr></thead>
                <tbody>
                    <?php if ($users): while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo (int) $u['id']; ?></td>
                            <td><?php echo cc_h($u['email']); ?></td>
                            <td><?php echo cc_h($u['role']); ?></td>
                            <td><?php echo cc_h($u['status']); ?></td>
                            <td class="small"><?php echo cc_h($u['created_at']); ?></td>
                            <td>
                                <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                                <form method="post" class="form-inline">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $u['id']; ?>">
                                    <select name="new_status" class="form-control form-control-sm bg-dark text-light border-secondary">
                                        <option value="active">active</option>
                                        <option value="suspended">suspended</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-danger ml-1">Apply</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
