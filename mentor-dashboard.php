<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['mentor']);

$uid = (int) $_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'reply') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($studentId > 0 && $body !== '') {
            $ins = $conn->prepare('INSERT INTO consultation_messages (student_user_id, mentor_user_id, body, sender_role) VALUES (?, ?, ?, "mentor")');
            $ins->bind_param('iis', $studentId, $uid, $body);
            $ins->execute();
            $ins->close();

                // Notify the student about the reply.
                $p = $conn->prepare('SELECT first_name, last_name FROM user_profiles WHERE user_id = ?');
                $p->bind_param('i', $uid);
                $p->execute();
                $pr = $p->get_result()->fetch_assoc();
                $p->close();
                $mentorName = trim(($pr['first_name'] ?? '') . ' ' . ($pr['last_name'] ?? ''));
                if ($mentorName === '') {
                    $mentorName = (string) ($_SESSION['email'] ?? 'Mentor');
                }
                $not = $conn->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (?, "consultation", ?, ?)');
                $title = 'Mentor replied';
                $bodyNot = 'You received a reply from ' . $mentorName . '.';
                $not->bind_param('iss', $studentId, $title, $bodyNot);
                $not->execute();
                $not->close();

            header('Location: mentor-dashboard.php?student=' . $studentId);
            exit;
        }
        $msg = 'Reply failed: missing student or message.';
    } else {
        $aid = (int) ($_POST['appointment_id'] ?? 0);
        $st = $_POST['new_status'] ?? '';
        if ($aid && in_array($st, ['confirmed', 'completed', 'cancelled'], true)) {
            $up = $conn->prepare('UPDATE appointments SET status = ? WHERE id = ? AND staff_user_id = ? AND staff_role = "mentor"');
            $up->bind_param('sii', $st, $aid, $uid);
            $up->execute();
            $up->close();
            $msg = 'Appointment updated.';

            // Notify the student about the update.
            $q = $conn->prepare('SELECT student_user_id, starts_at FROM appointments WHERE id = ? AND staff_user_id = ? AND staff_role = "mentor" LIMIT 1');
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
}

$list = $conn->prepare('SELECT a.id, a.starts_at, a.ends_at, a.status, a.notes_student, u.email AS student_email
    FROM appointments a JOIN users u ON u.id = a.student_user_id
    WHERE a.staff_user_id = ? AND a.staff_role = "mentor" ORDER BY a.starts_at DESC LIMIT 50');
$list->bind_param('i', $uid);
$list->execute();
$rows = $list->get_result();
$list->close();

$studentId = isset($_GET['student']) ? (int) $_GET['student'] : 0;

$students = $conn->prepare('
    SELECT DISTINCT
        u.id AS student_user_id,
        u.email,
        p.first_name,
        p.last_name
    FROM consultation_messages cm
    JOIN users u ON u.id = cm.student_user_id
    JOIN user_profiles p ON p.user_id = u.id
    WHERE cm.mentor_user_id = ?
    ORDER BY p.last_name, p.first_name
');
$students->bind_param('i', $uid);
$students->execute();
$studentsRes = $students->get_result();
$students->close();

$threadRes = null;
if ($studentId > 0) {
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
        ORDER BY cm.created_at ASC
    ');
    $tq->bind_param('ii', $studentId, $uid);
    $tq->execute();
    $threadRes = $tq->get_result();
    $tq->close();
}

$pageTitle = 'Mentor dashboard';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-success"><?php echo cc_h($msg); ?></div><?php endif; ?>

<div class="card cc-card mb-4">
    <div class="card-header">Mentor sessions</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-cc table-sm mb-0">
                <thead><tr><th>When</th><th>Student</th><th>Status</th><th>Notes</th><th></th></tr></thead>
                <tbody>
                    <?php if ($rows && $rows->num_rows): while ($r = $rows->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo cc_h($r['starts_at']); ?></td>
                            <td><?php echo cc_h($r['student_email']); ?></td>
                            <td><?php echo cc_h($r['status']); ?></td>
                            <td class="small"><?php echo cc_h($r['notes_student']); ?></td>
                            <td>
                                <form method="post" class="form-inline">
                                    <input type="hidden" name="appointment_id" value="<?php echo (int) $r['id']; ?>">
                                    <select name="new_status" class="form-control form-control-sm bg-dark text-light border-secondary">
                                        <option value="confirmed">confirmed</option>
                                        <option value="completed">completed</option>
                                        <option value="cancelled">cancelled</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-warning ml-1">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="5" class="text-muted-cc p-3">No mentor bookings yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card cc-card">
    <div class="card-header">Consultation</div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="small text-muted-cc mb-2">Students who messaged you</div>
                <?php if ($studentsRes && $studentsRes->num_rows): ?>
                    <ul class="list-unstyled mb-0 small">
                        <?php while ($s = $studentsRes->fetch_assoc()): ?>
                            <li class="mb-2">
                                <a class="text-warning font-weight-bold" href="mentor-dashboard.php?student=<?php echo (int) $s['student_user_id']; ?>">
                                    <?php echo cc_h(cc_person_name($s)); ?>
                                </a>
                                <div class="text-muted-cc"><?php echo cc_h($s['email']); ?></div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted-cc mb-0">No consultation threads yet.</p>
                <?php endif; ?>
            </div>
            <div class="col-md-8">
                <div class="small text-muted-cc mb-2">Conversation</div>

                <?php if ($threadRes && $threadRes->num_rows): ?>
                    <div class="mb-3">
                        <?php while ($t = $threadRes->fetch_assoc()): ?>
                            <?php
                            $senderName = cc_person_name([
                                'first_name' => $t['sender_first_name'] ?? '',
                                'last_name' => $t['sender_last_name'] ?? '',
                                'email' => $t['sender_email'] ?? '',
                            ]);
                            $senderLabel = $t['sender_role'] === 'mentor' ? 'You' : $senderName;
                            ?>
                            <div class="mb-2 small">
                                <span class="badge badge-<?php echo $t['sender_role'] === 'student' ? 'secondary' : 'warning'; ?>"><?php echo cc_h($senderLabel); ?></span>
                                <span class="text-muted-cc ml-2"><?php echo cc_h($t['created_at']); ?></span>
                                <p class="mb-0 text-light mt-1"><?php echo nl2br(cc_h($t['body'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted-cc mb-3">Select a student thread to reply.</p>
                <?php endif; ?>

                <?php if ($studentId > 0): ?>
                    <form method="post" class="border-top border-secondary pt-3">
                        <input type="hidden" name="action" value="reply">
                        <input type="hidden" name="student_id" value="<?php echo (int) $studentId; ?>">
                        <div class="form-group">
                            <label class="text-light">Reply</label>
                            <textarea name="body" class="form-control bg-dark text-light border-secondary" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm">Send reply</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
