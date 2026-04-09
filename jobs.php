<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['student']);

$uid = (int) $_SESSION['user_id'];
$plan = cc_effective_plan($conn, $uid);
$level = $plan['job_search_level'] ?? 'limited';
$msg = '';

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT id, title, company, location, posted_at, apply_url, skill_tags FROM job_listings WHERE 1=1';
if ($q !== '') {
    $like = '%' . $conn->real_escape_string($q) . '%';
    $sql .= " AND (title LIKE '$like' OR company LIKE '$like' OR location LIKE '$like' OR IFNULL(skill_tags,'') LIKE '$like')";
}
if ($level === 'limited') {
    $sql .= ' ORDER BY posted_at DESC LIMIT 25';
} else {
    $sql .= ' ORDER BY posted_at DESC LIMIT 100';
}
$list = $conn->query($sql);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $jid = (int) ($_POST['job_id'] ?? 0);
    $chk = $conn->prepare('SELECT id FROM job_listings WHERE id = ?');
    $chk->bind_param('i', $jid);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        $ins = $conn->prepare('INSERT IGNORE INTO saved_jobs (user_id, job_id) VALUES (?, ?)');
        $ins->bind_param('ii', $uid, $jid);
        $ins->execute();
        $ins->close();

        // Update progress milestone: job application/save progress.
        $pm = $conn->prepare('INSERT INTO progress_milestones (user_id, key_name, label, percent, completed_at)
            VALUES (?, "apply", "Apply to roles", 20, NOW())
            ON DUPLICATE KEY UPDATE percent = VALUES(percent), completed_at = NOW()');
        $pm->bind_param('i', $uid);
        $pm->execute();
        $pm->close();

        $msg = 'Job saved.';
    }
    $chk->close();
}

$saved = $conn->query('SELECT j.id, j.title, j.company FROM saved_jobs s JOIN job_listings j ON j.id = s.job_id WHERE s.user_id = ' . $uid);

$pageTitle = 'Job search';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-success"><?php echo cc_h($msg); ?></div><?php endif; ?>
<p class="text-muted-cc">Search tier: <strong class="text-warning"><?php echo cc_h($level); ?></strong>
    <?php if ($level === 'limited'): ?><span class="small"> — Upgrade for more results and filters.</span><?php endif; ?>
</p>
<form class="form-inline mb-3" method="get" action="">
    <input class="form-control mr-2 bg-dark text-light border-secondary" type="search" name="q" placeholder="Keyword, company, location, skills" value="<?php echo cc_h($q); ?>">
    <button class="btn btn-warning" type="submit">Search</button>
</form>

<div class="table-responsive">
    <table class="table table-cc table-sm">
        <thead><tr><th>Title</th><th>Company</th><th>Location</th><th>Skills</th><th>Posted</th><th></th></tr></thead>
        <tbody>
            <?php if ($list): while ($row = $list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo cc_h($row['title']); ?></td>
                    <td><?php echo cc_h($row['company']); ?></td>
                    <td><?php echo cc_h($row['location']); ?></td>
                    <td class="small text-muted-cc"><?php echo !empty($row['skill_tags']) ? cc_h($row['skill_tags']) : '—'; ?></td>
                    <td><?php echo cc_h($row['posted_at']); ?></td>
                    <td class="text-right">
                        <?php if (!empty($row['apply_url'])): ?>
                            <a class="btn btn-sm btn-outline-light" href="<?php echo cc_h($row['apply_url']); ?>" target="_blank" rel="noopener">Apply</a>
                        <?php endif; ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="action" value="save">
                            <input type="hidden" name="job_id" value="<?php echo (int) $row['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-outline-warning">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="6" class="text-muted-cc">No listings yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<h5 class="text-warning mt-4">Saved jobs</h5>
<ul>
    <?php if ($saved && $saved->num_rows): while ($s = $saved->fetch_assoc()): ?>
        <li><?php echo cc_h($s['title']); ?> — <?php echo cc_h($s['company']); ?></li>
    <?php endwhile; else: ?>
        <li class="text-muted-cc">None saved yet.</li>
    <?php endif; ?>
</ul>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
