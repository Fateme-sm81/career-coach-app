<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['student']);

$uid = (int) $_SESSION['user_id'];
$plan = cc_effective_plan($conn, $uid);
$mentorLimit = (int) ($plan['mentor_consultations_monthly'] ?? 0);
$usage = cc_usage_row($conn, $uid, cc_current_ym());
$mentorUsed = (int) $usage['mentor_sessions_used'];
$msg = '';

$staff = $conn->query('SELECT u.id, u.email, s.headline, p.first_name, p.last_name FROM users u JOIN staff_profiles s ON s.user_id = u.id JOIN user_profiles p ON p.user_id = u.id WHERE u.role = "mentor" AND u.status = "active" AND s.accepting_bookings = 1 ORDER BY p.last_name, p.first_name');
$mentorId = isset($_GET['mentor']) ? (int) $_GET['mentor'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mid = (int) ($_POST['mentor_id'] ?? 0);
    $body = trim($_POST['body'] ?? '');
    if ($mid <= 0 || $body === '') {
        $msg = 'Choose a mentor and enter a message.';
    } elseif ($mentorLimit <= 0) {
        $msg = 'Mentor consultations are not included in your plan.';
    } elseif ($mentorUsed >= $mentorLimit) {
        $msg = 'Monthly mentor message limit reached.';
    } else {
        $chk = $conn->prepare('SELECT u.id FROM users u WHERE u.id = ? AND u.role = "mentor"');
        $chk->bind_param('i', $mid);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            $ins = $conn->prepare('INSERT INTO consultation_messages (student_user_id, mentor_user_id, body, sender_role) VALUES (?, ?, ?, "student")');
            $ins->bind_param('iis', $uid, $mid, $body);
            $ins->execute();
            $ins->close();

            // Notify mentor about the new message (alerts/notifications requirement).
            $p = $conn->prepare('SELECT first_name, last_name FROM user_profiles WHERE user_id = ?');
            $p->bind_param('i', $uid);
            $p->execute();
            $pr = $p->get_result()->fetch_assoc();
            $p->close();
            $studentName = trim(($pr['first_name'] ?? '') . ' ' . ($pr['last_name'] ?? ''));
            if ($studentName === '') {
                $studentName = (string) ($_SESSION['email'] ?? 'Student');
            }
            $not = $conn->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (?, "consultation", ?, ?)');
            $title = 'New message';
            $bodyNot = 'You received a message from ' . $studentName . '.';
            $not->bind_param('iss', $mid, $title, $bodyNot);
            $not->execute();
            $not->close();

            cc_increment_usage($conn, $uid, cc_current_ym(), 'mentor');
            $mentorUsed++;
            $msg = 'Message sent.';
            $mentorId = $mid;
        }
        $chk->close();
    }
}

$threadRes = null;
if ($mentorId) {
    $tq = $conn->prepare('
        SELECT
            cm.body,
            cm.sender_role,
            cm.created_at,
            CASE WHEN cm.sender_role = "student" THEN up_s.first_name ELSE up_m.first_name END AS sender_first_name,
            CASE WHEN cm.sender_role = "student" THEN up_s.last_name ELSE up_m.last_name END AS sender_last_name,
            CASE WHEN cm.sender_role = "student" THEN u_s.email ELSE u_m.email END AS sender_email
        FROM consultation_messages cm
        JOIN users u_s ON u_s.id = cm.student_user_id
        JOIN user_profiles up_s ON up_s.user_id = cm.student_user_id
        JOIN users u_m ON u_m.id = cm.mentor_user_id
        JOIN user_profiles up_m ON up_m.user_id = cm.mentor_user_id
        WHERE cm.student_user_id = ? AND cm.mentor_user_id = ?
        ORDER BY cm.created_at ASC');
    $tq->bind_param('ii', $uid, $mentorId);
    $tq->execute();
    $threadRes = $tq->get_result();
    $tq->close();
}

$pageTitle = 'Mentor consultation';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-info"><?php echo cc_h($msg); ?></div><?php endif; ?>
<p class="text-muted-cc">Mentor threads this month: <strong class="text-warning"><?php echo $mentorUsed; ?></strong> /
    <?php echo $mentorLimit >= 9999 ? '∞' : $mentorLimit; ?>
</p>

<div class="row">
    <div class="col-md-4 mb-3">
        <div class="card cc-card">
            <div class="card-header">Mentors</div>
            <div class="card-body p-2">
                <ul class="list-unstyled mb-0 small">
                    <?php if ($staff): while ($m = $staff->fetch_assoc()): ?>
                        <li class="mb-3">
                            <a class="text-warning font-weight-bold" href="consultation.php?mentor=<?php echo (int) $m['id']; ?>"><?php echo cc_h(cc_person_name($m)); ?></a>
                            <div class="text-muted-cc small"><?php echo cc_h($m['email']); ?></div>
                            <?php if ($m['headline']): ?><div class="text-muted-cc"><?php echo cc_h($m['headline']); ?></div><?php endif; ?>
                        </li>
                    <?php endwhile; else: ?>
                        <li class="text-muted-cc">No mentors available.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card cc-card">
            <div class="card-header">Conversation</div>
            <div class="card-body">
                <?php if ($threadRes && $threadRes->num_rows): ?>
                    <?php while ($t = $threadRes->fetch_assoc()): ?>
                        <?php
                        $senderName = cc_person_name([
                            'first_name' => $t['sender_first_name'] ?? '',
                            'last_name' => $t['sender_last_name'] ?? '',
                            'email' => $t['sender_email'] ?? '',
                        ]);
                        $senderLabel = $t['sender_role'] === 'student' ? 'You' : $senderName;
                        ?>
                        <div class="mb-2 small">
                            <span class="badge badge-<?php echo $t['sender_role'] === 'student' ? 'secondary' : 'warning'; ?>"><?php echo cc_h($senderLabel); ?></span>
                            <span class="text-muted-cc ml-2"><?php echo cc_h($t['created_at']); ?></span>
                            <p class="mb-0 text-light mt-1"><?php echo nl2br(cc_h($t['body'])); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted-cc">Select a mentor or send a message below.</p>
                <?php endif; ?>
                <form method="post" class="mt-3 border-top border-secondary pt-3">
                    <div class="form-group">
                        <label class="text-light">Mentor</label>
                        <select name="mentor_id" class="form-control bg-dark text-light border-secondary" required>
                            <option value="">— Select —</option>
                            <?php
                            $staff2 = $conn->query('SELECT u.id, u.email, p.first_name, p.last_name FROM users u JOIN staff_profiles s ON s.user_id = u.id JOIN user_profiles p ON p.user_id = u.id WHERE u.role = "mentor" AND u.status = "active" ORDER BY p.last_name, p.first_name');
                            if ($staff2): while ($m = $staff2->fetch_assoc()): ?>
                                <option value="<?php echo (int) $m['id']; ?>" <?php echo $mentorId === (int) $m['id'] ? 'selected' : ''; ?>><?php echo cc_h(cc_person_name($m) . ' — ' . $m['email']); ?></option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="text-light">Message</label>
                        <textarea name="body" class="form-control bg-dark text-light border-secondary" rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm">Send</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
