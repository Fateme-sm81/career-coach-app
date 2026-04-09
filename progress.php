<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['student']);

$uid = (int) $_SESSION['user_id'];
$plan = cc_effective_plan($conn, $uid);
$allowed = !empty($plan['progress_reports']);

$pageTitle = 'Progress reports';

if (!$allowed) {
    $msg = 'Progress reports are not included in your plan. Upgrade on the Subscription page.';
    require __DIR__ . '/inc/cc_header.php';
    echo '<div class="alert alert-info">' . cc_h($msg) . '</div>';
    require __DIR__ . '/inc/cc_footer.php';
    exit;
}

$miles = $conn->query('SELECT key_name, label, percent, completed_at FROM progress_milestones WHERE user_id = ' . $uid . ' ORDER BY percent DESC, key_name ASC');

require __DIR__ . '/inc/cc_header.php';
?>

<?php if ($miles && $miles->num_rows): ?>
    <div class="mb-4">
        <h4 class="text-warning mb-1">Your progress</h4>
        <p class="small text-muted-cc mb-0">Milestones update as you complete profile, resume, and application steps.</p>
    </div>

    <div class="row">
        <?php while ($m = $miles->fetch_assoc()): ?>
            <div class="col-md-6 mb-3">
                <div class="card cc-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><?php echo cc_h($m['label']); ?></span>
                        <span class="badge badge-warning"><?php echo (int) ($m['percent'] ?? 0); ?>%</span>
                    </div>
                    <div class="card-body">
                        <div class="progress" style="height: 18px;">
                            <div class="progress-bar progress-bar-striped bg-warning" role="progressbar"
                                 style="width: <?php echo (int) ($m['percent'] ?? 0); ?>%; color:#000;">
                            </div>
                        </div>
                        <?php if (!empty($m['completed_at'])): ?>
                            <div class="small text-muted-cc mt-2">Completed: <?php echo cc_h($m['completed_at']); ?></div>
                        <?php else: ?>
                            <div class="small text-muted-cc mt-2">In progress</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <p class="text-muted-cc mb-0">No progress milestones yet. Complete your <a class="text-warning" href="profile.php">profile</a> to start.</p>
<?php endif; ?>

<?php require __DIR__ . '/inc/cc_footer.php'; ?>

