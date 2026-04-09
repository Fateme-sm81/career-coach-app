<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['student']);

$uid = (int) $_SESSION['user_id'];
$plan = cc_effective_plan($conn, $uid);
$usage = cc_usage_row($conn, $uid, cc_current_ym());

$prof = null;
$ps = $conn->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
$ps->bind_param('i', $uid);
$ps->execute();
$pr = $ps->get_result();
$prof = $pr ? $pr->fetch_assoc() : null;
$ps->close();

$recs = $conn->query("SELECT title, summary, score FROM career_recommendations WHERE user_id = $uid ORDER BY score DESC, title ASC LIMIT 8");
$recRows = [];
if ($recs) {
    while ($row = $recs->fetch_assoc()) {
        $recRows[] = $row;
    }
}
$legacySingle = count($recRows) === 1 && (($recRows[0]['title'] ?? '') === 'Aligned career paths');
if (empty($recRows) || $legacySingle) {
    $cRow = $conn->query('SELECT (SELECT COUNT(*) FROM user_skills WHERE user_id = ' . (int) $uid . ') + (SELECT COUNT(*) FROM user_interests WHERE user_id = ' . (int) $uid . ') AS c')->fetch_assoc();
    if ((int) ($cRow['c'] ?? 0) > 0 || $legacySingle) {
        cc_refresh_career_recommendations($conn, $uid);
        $recRows = [];
        $recs = $conn->query("SELECT title, summary, score FROM career_recommendations WHERE user_id = $uid ORDER BY score DESC, title ASC LIMIT 8");
        if ($recs) {
            while ($row = $recs->fetch_assoc()) {
                $recRows[] = $row;
            }
        }
    }
}
$recAvg = 0.0;
if ($recRows) {
    $tot = 0.0;
    foreach ($recRows as $r) {
        $tot += (float) ($r['score'] ?? 0);
    }
    $recAvg = $tot / count($recRows);
}

$notifs = $conn->query("SELECT title, body, read_at, created_at FROM notifications WHERE user_id = $uid ORDER BY created_at DESC LIMIT 8");

$appts = $conn->prepare('SELECT a.starts_at, a.status, a.staff_role, u.email AS staff_email FROM appointments a JOIN users u ON u.id = a.staff_user_id WHERE a.student_user_id = ? ORDER BY a.starts_at DESC LIMIT 5');
$appts->bind_param('i', $uid);
$appts->execute();
$apRes = $appts->get_result();

$pageTitle = 'Dashboard';
require __DIR__ . '/inc/cc_header.php';
?>
<div class="mb-4">
    <h2 class="text-white">Hello<?php echo $prof && $prof['first_name'] ? ', ' . cc_h($prof['first_name']) : ''; ?></h2>
    <p class="text-muted-cc mb-0">Plan: <strong class="text-warning"><?php echo cc_h($plan['name'] ?? 'Basic'); ?></strong>
        &middot; AI used this month: <?php echo (int) $usage['ai_suggestions_used']; ?> /
        <?php echo (int) ($plan['ai_suggestions_monthly'] ?? 0); ?>
    </p>
</div>

<div class="row">
    <div class="col-lg-7 mb-4">
        <div class="card cc-card">
            <div class="card-header">Career recommendations</div>
            <div class="card-body">
                <?php if ($recRows): ?>
                    <p class="text-light mb-1">
                        <span class="text-muted-cc">Aligned career paths</span>
                        <span class="badge badge-warning ml-1"><?php echo cc_h(number_format($recAvg, 2)); ?>%</span>
                    </p>
                    <p class="small text-muted-cc mb-3">Based on your skills and interests, here are roles to explore next.</p>
                    <hr class="border-secondary mt-0 mb-3">
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($recRows as $r): ?>
                            <li class="mb-3 border-bottom border-secondary pb-3">
                                <strong class="text-warning"><?php echo cc_h($r['title']); ?></strong>
                                <?php if ($r['score'] !== null && $r['score'] !== ''): ?>
                                    <span class="badge badge-outline-cc ml-1"><?php echo cc_h(number_format((float) $r['score'], 2)); ?>%</span>
                                <?php endif; ?>
                                <?php if (!empty($r['summary'])): ?>
                                    <p class="small text-muted-cc mb-0 mt-2"><?php echo cc_h($r['summary']); ?></p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="small text-muted-cc mb-0 mt-2"><a href="profile.php" class="text-warning">Update profile</a> to refresh these paths.</p>
                <?php else: ?>
                    <p class="text-muted-cc mb-2">We will list tailored roles here once you add skills and interests.</p>
                    <p class="text-muted-cc mb-0"><a href="profile.php" class="text-warning">Complete your profile</a> to generate recommendations.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5 mb-4">
        <div class="card cc-card mb-3">
            <div class="card-header">Notifications</div>
            <div class="card-body" style="max-height:260px;overflow:auto;">
                <?php if ($notifs && $notifs->num_rows): ?>
                    <?php while ($n = $notifs->fetch_assoc()): ?>
                        <div class="mb-2 small">
                            <strong class="text-light"><?php echo cc_h($n['title']); ?></strong>
                            <p class="text-muted-cc mb-0"><?php echo cc_h($n['body']); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted-cc mb-0">No notifications yet.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="card cc-card">
            <div class="card-header">Upcoming sessions</div>
            <div class="card-body">
                <?php if ($apRes && $apRes->num_rows): ?>
                    <ul class="list-unstyled mb-0 small">
                        <?php while ($a = $apRes->fetch_assoc()): ?>
                            <li class="mb-2">
                                <?php echo cc_h($a['starts_at']); ?> —
                                <span class="text-warning"><?php echo cc_h($a['staff_role']); ?></span>
                                (<?php echo cc_h($a['staff_email']); ?>) —
                                <?php echo cc_h($a['status']); ?>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted-cc mb-0"><a href="booking.php" class="text-warning">Book a session</a> with a coach or mentor.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
