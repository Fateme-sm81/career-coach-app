<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['coach']);

$uid = (int) $_SESSION['user_id'];
$msg = '';

$reviewId = isset($_GET['review']) ? (int) $_GET['review'] : 0;
$review = null;
$reviewProgress = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'notes_staff') {
        $aid = (int) ($_POST['appointment_id'] ?? 0);
        $notes = trim($_POST['notes_staff'] ?? '');
        if ($aid > 0) {
            $up = $conn->prepare('UPDATE appointments SET notes_staff = ? WHERE id = ? AND staff_user_id = ? AND staff_role = "coach"');
            $up->bind_param('sii', $notes, $aid, $uid);
            $up->execute();
            $up->close();
            $msg = 'Coach feedback saved.';
        }

        header('Location: coach-dashboard.php?review=' . $aid);
        exit;
    }

    $aid = (int) ($_POST['appointment_id'] ?? 0);
    $st = $_POST['new_status'] ?? '';
    if ($aid && in_array($st, ['confirmed', 'completed', 'cancelled'], true)) {
        $up = $conn->prepare('UPDATE appointments SET status = ? WHERE id = ? AND staff_user_id = ? AND staff_role = "coach"');
        $up->bind_param('sii', $st, $aid, $uid);
        $up->execute();
        $up->close();
        $msg = 'Appointment updated.';

        // Notify the student about the update.
        $q = $conn->prepare('SELECT student_user_id, starts_at FROM appointments WHERE id = ? AND staff_user_id = ? AND staff_role = "coach" LIMIT 1');
        $q->bind_param('ii', $aid, $uid);
        $q->execute();
        $row = $q->get_result()->fetch_assoc();
        $q->close();
        if ($row) {
            $not = $conn->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (?, "appointment", ?, ?)');
            $title = 'Appointment updated';
            $bodyNot = 'Your appointment is now: ' . $st . '. Start: ' . ($row['starts_at'] ?? '') . '.';
            $not->bind_param('iss', $row['student_user_id'], $title, $bodyNot);
            $not->execute();
            $not->close();
        }
    }
}

$list = $conn->prepare('
    SELECT
        a.id,
        a.starts_at,
        a.status,
        a.notes_student,
        a.notes_staff,
        p.first_name,
        p.last_name,
        u.email AS email
    FROM appointments a
    JOIN users u ON u.id = a.student_user_id
    JOIN user_profiles p ON p.user_id = u.id
    WHERE a.staff_user_id = ? AND a.staff_role = "coach"
    ORDER BY a.starts_at DESC
    LIMIT 50
');
$list->bind_param('i', $uid);
$list->execute();
$rows = $list->get_result();
$list->close();

if ($reviewId > 0) {
    $rq = $conn->prepare('
        SELECT
            a.id,
            a.starts_at,
            a.status,
            a.notes_student,
            a.notes_staff,
            u.id AS student_user_id,
            u.email AS email,
            p.first_name,
            p.last_name,
            p.bio AS profile_bio,
            p.education_level AS education_level,
            p.city AS city,
            p.country AS country,
            p.linkedin_url AS linkedin_url,
            r.title AS resume_title,
            r.updated_at AS resume_updated_at,
            r.content_json AS resume_content_json
        FROM appointments a
        JOIN users u ON u.id = a.student_user_id
        JOIN user_profiles p ON p.user_id = u.id
        LEFT JOIN resumes r ON r.id = (
            SELECT id FROM resumes WHERE user_id = a.student_user_id ORDER BY updated_at DESC LIMIT 1
        )
        WHERE a.id = ? AND a.staff_user_id = ? AND a.staff_role = "coach"
        LIMIT 1
    ');
    $rq->bind_param('ii', $reviewId, $uid);
    $rq->execute();
    $review = $rq->get_result()->fetch_assoc();
    $rq->close();

    if ($review) {
        $pg = $conn->prepare('SELECT key_name, label, percent, completed_at FROM progress_milestones WHERE user_id = ? ORDER BY percent DESC');
        $pg->bind_param('i', $review['student_user_id']);
        $pg->execute();
        $reviewProgress = $pg->get_result();
        $pg->close();
    }
}

$pageTitle = 'Coach dashboard';
require __DIR__ . '/inc/cc_header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?php echo cc_h($msg); ?></div><?php endif; ?>

<?php if ($review): ?>
    <div class="card cc-card mb-4">
        <div class="card-header">Review: <?php echo cc_h(cc_person_name($review)); ?></div>
        <div class="card-body text-light">
            <p class="text-muted-cc mb-2">
                When: <?php echo cc_h($review['starts_at']); ?> &middot; Status: <?php echo cc_h($review['status']); ?>
            </p>

            <div class="mb-3">
                <h5 class="text-warning mb-2">Profile snapshot</h5>
                <div class="small text-muted-cc border border-secondary rounded p-2" style="white-space:pre-wrap;">
                    <?php echo cc_h($review['education_level'] ?? ''); ?>
                    <?php if (!empty($review['city'] ?? '') || !empty($review['country'] ?? '')): ?>
                        (<?php echo cc_h($review['city'] ?? ''); ?><?php echo !empty($review['city'] ?? '') && !empty($review['country'] ?? '') ? ', ' : ''; ?><?php echo cc_h($review['country'] ?? ''); ?>)
                    <?php endif; ?>
                    <?php if (!empty($review['linkedin_url'] ?? '')): ?>
                        <br>LinkedIn: <a href="<?php echo cc_h($review['linkedin_url']); ?>" target="_blank" rel="noopener" class="text-warning">open</a>
                    <?php endif; ?>
                    <?php
                    $bio = (string) ($review['profile_bio'] ?? '');
                    if (trim($bio) !== '') {
                        echo '<br><br>' . cc_h($bio);
                    }
                    ?>
                </div>
            </div>

            <div class="mb-3">
                <h5 class="text-warning mb-2">Student notes</h5>
                <div class="small text-muted-cc border border-secondary rounded p-2" style="white-space:pre-wrap;">
                    <?php echo cc_h($review['notes_student'] ?? ''); ?>
                </div>
            </div>

            <div class="mb-3">
                <h5 class="text-warning mb-2">Latest resume</h5>
                <p class="small text-muted-cc mb-1">
                    <?php echo cc_h($review['resume_title'] ?? ''); ?>
                    <?php if (!empty($review['resume_updated_at'])): ?>
                        <span class="text-muted-cc"> — updated <?php echo cc_h($review['resume_updated_at']); ?></span>
                    <?php endif; ?>
                </p>
                <?php
                $decoded = json_decode((string) ($review['resume_content_json'] ?? '{}'), true);
                $summary = is_array($decoded) ? (string) ($decoded['summary'] ?? '') : '';
                if (trim($summary) !== ''):
                ?>
                    <div class="small text-muted-cc border border-secondary rounded p-2" style="white-space:pre-wrap;">
                        <?php echo cc_h($summary); ?>
                    </div>
                <?php else: ?>
                    <div class="small text-muted-cc">No resume summary found.</div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <h5 class="text-warning mb-2">Progress milestones</h5>
                <?php if ($reviewProgress && $reviewProgress->num_rows): ?>
                    <ul class="small text-muted-cc pl-3 mb-0">
                        <?php while ($pm = $reviewProgress->fetch_assoc()): ?>
                            <li>
                                <?php echo cc_h($pm['label']); ?> — <?php echo (int) $pm['percent']; ?>%
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <div class="small text-muted-cc">No milestones yet.</div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <h5 class="text-warning mb-2">Your feedback</h5>
                <form method="post">
                    <input type="hidden" name="action" value="notes_staff">
                    <input type="hidden" name="appointment_id" value="<?php echo (int) $review['id']; ?>">
                    <textarea name="notes_staff" class="form-control bg-dark text-light border-secondary" rows="4"><?php echo cc_h($review['notes_staff'] ?? ''); ?></textarea>
                    <div class="mt-2">
                        <button type="submit" class="btn btn-warning btn-sm">Save feedback</button>
                        <a href="coach-dashboard.php" class="btn btn-outline-secondary btn-sm ml-2">Back</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card cc-card">
    <div class="card-header">Your coaching appointments</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-cc table-sm mb-0">
                <thead>
                    <tr><th>When</th><th>Student</th><th>Status</th><th>Student notes</th><th>Your notes</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if ($rows && $rows->num_rows): while ($r = $rows->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo cc_h($r['starts_at']); ?></td>
                            <td><?php echo cc_h(cc_person_name($r)); ?></td>
                            <td><?php echo cc_h($r['status']); ?></td>
                            <td class="small text-muted-cc"><?php echo cc_h($r['notes_student'] ?? ''); ?></td>
                            <td class="small text-muted-cc"><?php echo cc_h($r['notes_staff'] ?? ''); ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-warning" href="coach-dashboard.php?review=<?php echo (int) $r['id']; ?>">Review</a>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="6" class="text-muted-cc p-3">No appointments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/inc/cc_footer.php'; ?>
