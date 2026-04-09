<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['admin']);

$superEmail = 'superadmin@careercoach.local';
if (($_SESSION['email'] ?? '') !== $superEmail) {
    header('Location: admin.php');
    exit;
}

$msg = '';

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'update_user') {
        $targetUserId = (int) ($_POST['target_user_id'] ?? 0);
        $newStatus = (string) ($_POST['new_status'] ?? '');
        $newRole = (string) ($_POST['new_role'] ?? '');
        $self = (int) ($_SESSION['user_id'] ?? 0);

        $allowedStatuses = ['active', 'suspended', 'pending'];
        $allowedRoles = ['student', 'coach', 'mentor', 'admin'];

        if ($targetUserId > 0 && $targetUserId !== $self && in_array($newStatus, $allowedStatuses, true) && in_array($newRole, $allowedRoles, true)) {
            $up = $conn->prepare('UPDATE users SET status = ?, role = ? WHERE id = ?');
            $up->bind_param('ssi', $newStatus, $newRole, $targetUserId);
            $up->execute();
            $up->close();
            cc_ensure_staff_profile_for_role($conn, $targetUserId, $newRole);
            $msg = 'User updated.';
        } else {
            $msg = 'Invalid user update request.';
        }
    }

    if ($action === 'update_plan') {
        $planId = (int) ($_POST['plan_id'] ?? 0);
        $priceMonthlyCents = (int) ($_POST['price_monthly_cents'] ?? 0);
        $resumeTemplateMax = (int) ($_POST['resume_template_max'] ?? 1);
        $aiMonthly = (int) ($_POST['ai_suggestions_monthly'] ?? 0);
        $coachMonthly = (int) ($_POST['coach_sessions_monthly'] ?? 0);
        $mentorMonthly = (int) ($_POST['mentor_consultations_monthly'] ?? 0);
        $jobSearchLevel = (string) ($_POST['job_search_level'] ?? 'limited');
        $resourceLibrary = !empty($_POST['resource_library']) ? 1 : 0;
        $progressReports = !empty($_POST['progress_reports']) ? 1 : 0;
        $priorityBooking = !empty($_POST['priority_booking']) ? 1 : 0;
        $roadmapPersonalized = !empty($_POST['roadmap_personalized']) ? 1 : 0;
        $stripePriceId = trim((string) ($_POST['stripe_price_id'] ?? ''));

        $allowedJobSearch = ['limited', 'advanced', 'full'];

        if ($planId > 0 && $priceMonthlyCents >= 0 && $resumeTemplateMax >= 1 && in_array($jobSearchLevel, $allowedJobSearch, true)) {
            $up2 = $conn->prepare('UPDATE subscription_plans
                SET price_monthly_cents = ?,
                    resume_template_max = ?,
                    ai_suggestions_monthly = ?,
                    coach_sessions_monthly = ?,
                    mentor_consultations_monthly = ?,
                    job_search_level = ?,
                    resource_library = ?,
                    progress_reports = ?,
                    priority_booking = ?,
                    roadmap_personalized = ?,
                    stripe_price_id = ?
                WHERE id = ?');
            $up2->bind_param(
                'iiiiisiiiisi',
                $priceMonthlyCents,
                $resumeTemplateMax,
                $aiMonthly,
                $coachMonthly,
                $mentorMonthly,
                $jobSearchLevel,
                $resourceLibrary,
                $progressReports,
                $priorityBooking,
                $roadmapPersonalized,
                $stripePriceId,
                $planId
            );
            $up2->execute();
            $up2->close();
            $msg = 'Plan updated.';
        } else {
            $msg = 'Invalid plan update request.';
        }
    }

    if ($action === 'update_staff') {
        $targetStaffUserId = (int) ($_POST['target_staff_user_id'] ?? 0);
        $acceptingBookings = !empty($_POST['accepting_bookings']) ? 1 : 0;
        $headline = trim((string) ($_POST['headline'] ?? ''));

        $allowed = $targetStaffUserId > 0;
        if ($allowed) {
            $up = $conn->prepare('UPDATE staff_profiles SET accepting_bookings = ?, headline = ? WHERE user_id = ?');
            $up->bind_param('isi', $acceptingBookings, $headline, $targetStaffUserId);
            $up->execute();
            $up->close();
            $msg = 'Staff availability updated.';
        }
    }

    if ($action === 'delete_job') {
        $jobId = (int) ($_POST['job_id'] ?? 0);
        if ($jobId > 0) {
            $del = $conn->prepare('DELETE FROM job_listings WHERE id = ?');
            $del->bind_param('i', $jobId);
            $del->execute();
            $del->close();
            $msg = 'Job deleted.';
        }
    }
}

$users = $conn->query('SELECT id, email, role, status, created_at FROM users ORDER BY id DESC LIMIT 300');
$stats = $conn->query('SELECT role, COUNT(*) AS c FROM users GROUP BY role');

$staff = $conn->query('
    SELECT u.id, u.email, u.role, s.headline, s.specialties, s.years_experience, s.accepting_bookings
    FROM users u
    JOIN staff_profiles s ON s.user_id = u.id
    WHERE u.role IN ("coach","mentor")
    ORDER BY u.role, u.id
');

$plans = $conn->query('SELECT * FROM subscription_plans ORDER BY price_monthly_cents ASC');
$jobCount = (int) ($conn->query('SELECT COUNT(*) AS c FROM job_listings')->fetch_assoc()['c'] ?? 0);

$pageTitle = 'Admin (Manage)';
require __DIR__ . '/inc/cc_header.php';
?>

<?php if ($msg): ?><div class="alert alert-info"><?php echo cc_h($msg); ?></div><?php endif; ?>

<div class="row mb-4">
    <div class="col-auto">
        <span class="badge badge-warning">Users</span>
        <span class="text-light"><?php echo cc_h((string) ($users ? $users->num_rows : 0)); ?></span>
    </div>
    <div class="col-auto">
        <span class="badge badge-secondary">Jobs</span>
        <span class="text-light"><?php echo cc_h((string) $jobCount); ?></span>
    </div>
</div>

<div class="card cc-card mb-4">
    <div class="card-header">User management</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-cc table-sm mb-0">
                <thead>
                    <tr><th>ID</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th></th></tr>
                </thead>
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
                                        <input type="hidden" name="action" value="update_user">
                                        <input type="hidden" name="target_user_id" value="<?php echo (int) $u['id']; ?>">

                                        <select name="new_role" class="form-control form-control-sm bg-dark text-light border-secondary mx-1">
                                            <option value="student" <?php echo $u['role'] === 'student' ? 'selected' : ''; ?>>student</option>
                                            <option value="coach" <?php echo $u['role'] === 'coach' ? 'selected' : ''; ?>>coach</option>
                                            <option value="mentor" <?php echo $u['role'] === 'mentor' ? 'selected' : ''; ?>>mentor</option>
                                            <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>admin</option>
                                        </select>

                                        <select name="new_status" class="form-control form-control-sm bg-dark text-light border-secondary mx-1">
                                            <option value="active" <?php echo $u['status'] === 'active' ? 'selected' : ''; ?>>active</option>
                                            <option value="suspended" <?php echo $u['status'] === 'suspended' ? 'selected' : ''; ?>>suspended</option>
                                            <option value="pending" <?php echo $u['status'] === 'pending' ? 'selected' : ''; ?>>pending</option>
                                        </select>

                                        <button type="submit" class="btn btn-sm btn-outline-warning">Update</button>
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

<div class="card cc-card mb-4">
    <div class="card-header">Coach/Mentor availability</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-cc table-sm mb-0">
                <thead><tr><th>User</th><th>Role</th><th>Headline</th><th>Accepting</th><th></th></tr></thead>
                <tbody>
                    <?php if ($staff): while ($m = $staff->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo cc_h($m['email']); ?></td>
                            <td><?php echo cc_h($m['role']); ?></td>
                            <td style="min-width:260px;">
                                <form method="post">
                                    <input type="hidden" name="action" value="update_staff">
                                    <input type="hidden" name="target_staff_user_id" value="<?php echo (int) $m['id']; ?>">
                                    <input type="text" name="headline" class="form-control form-control-sm bg-dark text-light border-secondary" value="<?php echo cc_h($m['headline'] ?? ''); ?>">
                            </td>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="accepting_bookings" value="1" <?php echo ((int) $m['accepting_bookings'] === 1) ? 'checked' : ''; ?>>
                                </div>
                            </td>
                            <td class="text-right">
                                    <button type="submit" class="btn btn-sm btn-outline-warning">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card cc-card mb-4">
    <div class="card-header">Subscription plans</div>
    <div class="card-body text-light">
        <?php if ($plans): while ($p = $plans->fetch_assoc()): ?>
            <div class="mb-3 p-3 border border-secondary rounded">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong><?php echo cc_h($p['code']); ?></strong>
                    <span class="text-muted-cc"><?php echo cc_h($p['name']); ?></span>
                </div>
                <form method="post">
                    <input type="hidden" name="action" value="update_plan">
                    <input type="hidden" name="plan_id" value="<?php echo (int) $p['id']; ?>">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Price monthly cents</label>
                            <input class="form-control bg-dark text-light border-secondary" type="number" name="price_monthly_cents" value="<?php echo (int) $p['price_monthly_cents']; ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Resume template max</label>
                            <input class="form-control bg-dark text-light border-secondary" type="number" name="resume_template_max" value="<?php echo (int) $p['resume_template_max']; ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Job search level</label>
                            <select class="form-control bg-dark text-light border-secondary" name="job_search_level">
                                <option value="limited" <?php echo $p['job_search_level'] === 'limited' ? 'selected' : ''; ?>>limited</option>
                                <option value="advanced" <?php echo $p['job_search_level'] === 'advanced' ? 'selected' : ''; ?>>advanced</option>
                                <option value="full" <?php echo $p['job_search_level'] === 'full' ? 'selected' : ''; ?>>full</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label>AI suggestions / mo</label>
                            <input class="form-control bg-dark text-light border-secondary" type="number" name="ai_suggestions_monthly" value="<?php echo (int) $p['ai_suggestions_monthly']; ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Coach sessions / mo</label>
                            <input class="form-control bg-dark text-light border-secondary" type="number" name="coach_sessions_monthly" value="<?php echo (int) $p['coach_sessions_monthly']; ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Mentor consults / mo</label>
                            <input class="form-control bg-dark text-light border-secondary" type="number" name="mentor_consultations_monthly" value="<?php echo (int) $p['mentor_consultations_monthly']; ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Stripe price id (optional)</label>
                            <input class="form-control bg-dark text-light border-secondary" type="text" name="stripe_price_id" value="<?php echo cc_h($p['stripe_price_id'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label><input type="checkbox" name="resource_library" value="1" <?php echo !empty($p['resource_library']) ? 'checked' : ''; ?>> Resource library</label>
                        </div>
                        <div class="form-group col-md-3">
                            <label><input type="checkbox" name="progress_reports" value="1" <?php echo !empty($p['progress_reports']) ? 'checked' : ''; ?>> Progress reports</label>
                        </div>
                        <div class="form-group col-md-3">
                            <label><input type="checkbox" name="priority_booking" value="1" <?php echo !empty($p['priority_booking']) ? 'checked' : ''; ?>> Priority booking</label>
                        </div>
                        <div class="form-group col-md-3">
                            <label><input type="checkbox" name="roadmap_personalized" value="1" <?php echo !empty($p['roadmap_personalized']) ? 'checked' : ''; ?>> Personalized roadmap</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning">Save plan</button>
                </form>
            </div>
        <?php endwhile; endif; ?>
    </div>
</div>

<div class="card cc-card mb-5">
    <div class="card-header">Jobs quick tools</div>
    <div class="card-body text-light small">
        Jobs are stored in <code>job_listings</code>. For now, you can delete jobs by id.
        <form method="post" class="mt-3 form-inline">
            <input type="hidden" name="action" value="delete_job">
            <input class="form-control bg-dark text-light border-secondary mr-2" type="number" name="job_id" placeholder="job id" required>
            <button type="submit" class="btn btn-outline-danger">Delete job</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/inc/cc_footer.php'; ?>

