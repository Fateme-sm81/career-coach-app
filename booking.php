<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['student']);

$uid = (int) $_SESSION['user_id'];
$plan = cc_effective_plan($conn, $uid);
$usage = cc_usage_row($conn, $uid, cc_current_ym());
$coachLimit = (int) ($plan['coach_sessions_monthly'] ?? 0);
$coachUsed = (int) $usage['coach_sessions_used'];
$mentorLimit = (int) ($plan['mentor_consultations_monthly'] ?? 0);
$mentorUsed = (int) $usage['mentor_sessions_used'];
$priority = !empty($plan['priority_booking']);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid = (int) ($_POST['staff_id'] ?? 0);
    $role = $_POST['staff_role'] ?? '';
    $startStr = trim($_POST['starts_at'] ?? '');
    if ($sid <= 0 || !in_array($role, ['coach', 'mentor'], true) || $startStr === '') {
        $msg = 'Select staff, role, and start time.';
    } else {
        $ts = strtotime($startStr);
        if (!$ts) {
            $msg = 'Invalid date/time.';
        } else {
            $start = date('Y-m-d H:i:s', $ts);
            $end = date('Y-m-d H:i:s', strtotime($start . ' +45 minutes'));

            $chk = $conn->prepare('SELECT u.id, u.role FROM users u JOIN staff_profiles s ON s.user_id = u.id WHERE u.id = ? AND u.status = "active" AND s.accepting_bookings = 1');
            $chk->bind_param('i', $sid);
            $chk->execute();
            $row = $chk->get_result()->fetch_assoc();
            $chk->close();

            if (!$row || $row['role'] !== $role) {
                $msg = 'Invalid coach or mentor selection.';
            } elseif ($role === 'coach' && ($coachLimit <= 0 || $coachUsed >= $coachLimit)) {
                $msg = 'Coach session limit reached for this month.';
            } elseif ($role === 'mentor' && ($mentorLimit <= 0 || $mentorUsed >= $mentorLimit)) {
                $msg = 'Mentor consultation limit reached for this month.';
            } else {
                $ins = $conn->prepare('INSERT INTO appointments (student_user_id, staff_user_id, staff_role, starts_at, ends_at, status, priority_slot) VALUES (?, ?, ?, ?, ?, "pending", ?)');
                $pri = $priority ? 1 : 0;
                $ins->bind_param('iisssi', $uid, $sid, $role, $start, $end, $pri);
                $ins->execute();
                $ins->close();
                cc_increment_usage($conn, $uid, cc_current_ym(), $role === 'coach' ? 'coach' : 'mentor');
                if ($role === 'coach') {
                    $coachUsed++;
                } else {
                    $mentorUsed++;
                }

                // Notify the student (upcoming appointment pending/confirmed).
                $not = $conn->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (?, "appointment", ?, ?)');
                $title = 'Booking requested';
                $body = 'Your ' . $role . ' booking request was received and is pending confirmation.';
                $not->bind_param('iss', $uid, $title, $body);
                $not->execute();
                $not->close();

                $msg = 'Booking requested (pending confirmation).';
            }
        }
    }
}

$coaches = $conn->query('SELECT u.id, u.email, s.headline, p.first_name, p.last_name FROM users u JOIN staff_profiles s ON s.user_id = u.id JOIN user_profiles p ON p.user_id = u.id WHERE u.role = "coach" AND u.status = "active" ORDER BY p.last_name, p.first_name');
$mentors = $conn->query('SELECT u.id, u.email, s.headline, p.first_name, p.last_name FROM users u JOIN staff_profiles s ON s.user_id = u.id JOIN user_profiles p ON p.user_id = u.id WHERE u.role = "mentor" AND u.status = "active" ORDER BY p.last_name, p.first_name');

$pageTitle = 'Book a session';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-success"><?php echo cc_h($msg); ?></div><?php endif; ?>
<p class="text-muted-cc small">Coach sessions: <?php echo $coachUsed; ?> / <?php echo $coachLimit >= 9999 ? '∞' : $coachLimit; ?>
    &middot; Mentor: <?php echo $mentorUsed; ?> / <?php echo $mentorLimit >= 9999 ? '∞' : $mentorLimit; ?>
    <?php if ($priority): ?> &middot; <span class="text-warning">Priority booking enabled</span><?php endif; ?>
</p>

<div class="card cc-card">
    <div class="card-header">New booking (45 minutes)</div>
    <div class="card-body text-light">
        <form method="post">
            <div class="form-group">
                <label>Type</label>
                <select name="staff_role" class="form-control bg-dark text-light border-secondary" required id="roleSel">
                    <option value="coach">Career coach</option>
                    <option value="mentor">Industry mentor</option>
                </select>
            </div>
            <div class="form-group">
                <label>Staff</label>
                <select name="staff_id" class="form-control bg-dark text-light border-secondary" required>
                    <optgroup label="Coaches" id="og-coach">
                        <?php if ($coaches): while ($c = $coaches->fetch_assoc()): ?>
                            <option value="<?php echo (int) $c['id']; ?>" data-role="coach"><?php echo cc_h(cc_person_name($c)); ?> — <?php echo cc_h($c['email']); ?><?php echo $c['headline'] ? ' — ' . cc_h($c['headline']) : ''; ?></option>
                        <?php endwhile; endif; ?>
                    </optgroup>
                    <optgroup label="Mentors" id="og-mentor">
                        <?php if ($mentors): while ($c = $mentors->fetch_assoc()): ?>
                            <option value="<?php echo (int) $c['id']; ?>" data-role="mentor"><?php echo cc_h(cc_person_name($c)); ?> — <?php echo cc_h($c['email']); ?><?php echo $c['headline'] ? ' — ' . cc_h($c['headline']) : ''; ?></option>
                        <?php endwhile; endif; ?>
                    </optgroup>
                </select>
                <small class="text-muted-cc">Choose type first, then pick matching staff from the list.</small>
            </div>
            <div class="form-group">
                <label>Start time</label>
                <input type="datetime-local" name="starts_at" class="form-control bg-dark text-light border-secondary" required>
            </div>
            <button type="submit" class="btn btn-warning">Request booking</button>
        </form>
    </div>
</div>
<script>
(function () {
  var role = document.getElementById('roleSel');
  var opts = document.querySelectorAll('select[name="staff_id"] option');
  function filter() {
    var r = role.value;
    opts.forEach(function (o) {
      if (!o.value) return;
      var dr = o.getAttribute('data-role');
      o.style.display = (dr === r) ? '' : 'none';
    });
  }
  role.addEventListener('change', filter);
  filter();
})();
</script>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
