<?php
require_once __DIR__ . '/inc/init.php';
cc_require_login();

$uid = (int) $_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fn = trim($_POST['first_name'] ?? '');
    $ln = trim($_POST['last_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $edu = trim($_POST['education_level'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $li = trim($_POST['linkedin_url'] ?? '');

    $up = $conn->prepare('UPDATE user_profiles SET first_name=?, last_name=?, bio=?, education_level=?, city=?, country=?, linkedin_url=? WHERE user_id=?');
    $up->bind_param('sssssssi', $fn, $ln, $bio, $edu, $city, $country, $li, $uid);
    $up->execute();
    $up->close();

    $conn->query('DELETE FROM user_skills WHERE user_id = ' . (int) $uid);
    $conn->query('DELETE FROM user_interests WHERE user_id = ' . (int) $uid);

    $skills = $_POST['skills'] ?? [];
    if (is_array($skills)) {
        $ins = $conn->prepare('INSERT INTO user_skills (user_id, skill_id) VALUES (?, ?)');
        foreach ($skills as $sid) {
            $sid = (int) $sid;
            if ($sid > 0) {
                $ins->bind_param('ii', $uid, $sid);
                $ins->execute();
            }
        }
        $ins->close();
    }

    $ints = $_POST['interests'] ?? [];
    if (is_array($ints)) {
        $ins = $conn->prepare('INSERT INTO user_interests (user_id, interest_id) VALUES (?, ?)');
        foreach ($ints as $iid) {
            $iid = (int) $iid;
            if ($iid > 0) {
                $ins->bind_param('ii', $uid, $iid);
                $ins->execute();
            }
        }
        $ins->close();
    }

    cc_refresh_career_recommendations($conn, $uid);

    // Update progress milestone: profile completed.
    $pm = $conn->prepare('INSERT INTO progress_milestones (user_id, key_name, label, percent, completed_at)
        VALUES (?, "profile", "Complete profile", 60, NOW())
        ON DUPLICATE KEY UPDATE percent = VALUES(percent), completed_at = NOW()');
    $pm->bind_param('i', $uid);
    $pm->execute();
    $pm->close();

    $msg = 'Profile saved.';
}

$prof = null;
$ps = $conn->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
$ps->bind_param('i', $uid);
$ps->execute();
$prof = $ps->get_result()->fetch_assoc();
$ps->close();

$allSkills = $conn->query('SELECT id, name FROM skills ORDER BY name');
$allInt = $conn->query('SELECT id, name FROM interests ORDER BY name');

$selS = [];
$q = $conn->query('SELECT skill_id FROM user_skills WHERE user_id = ' . $uid);
if ($q) {
    while ($r = $q->fetch_assoc()) {
        $selS[(int) $r['skill_id']] = true;
    }
}
$selI = [];
$q = $conn->query('SELECT interest_id FROM user_interests WHERE user_id = ' . $uid);
if ($q) {
    while ($r = $q->fetch_assoc()) {
        $selI[(int) $r['interest_id']] = true;
    }
}

$pageTitle = 'Profile';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-success"><?php echo cc_h($msg); ?></div><?php endif; ?>
<div class="card cc-card">
    <div class="card-header">Your profile</div>
    <div class="card-body text-light">
        <form method="post">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>First name</label>
                    <input class="form-control bg-dark text-light border-secondary" name="first_name" value="<?php echo cc_h($prof['first_name'] ?? ''); ?>">
                </div>
                <div class="form-group col-md-6">
                    <label>Last name</label>
                    <input class="form-control bg-dark text-light border-secondary" name="last_name" value="<?php echo cc_h($prof['last_name'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Bio</label>
                <textarea class="form-control bg-dark text-light border-secondary" name="bio" rows="3"><?php echo cc_h($prof['bio'] ?? ''); ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Education level</label>
                    <input class="form-control bg-dark text-light border-secondary" name="education_level" value="<?php echo cc_h($prof['education_level'] ?? ''); ?>">
                </div>
                <div class="form-group col-md-3">
                    <label>City</label>
                    <input class="form-control bg-dark text-light border-secondary" name="city" value="<?php echo cc_h($prof['city'] ?? ''); ?>">
                </div>
                <div class="form-group col-md-3">
                    <label>Country</label>
                    <input class="form-control bg-dark text-light border-secondary" name="country" value="<?php echo cc_h($prof['country'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>LinkedIn URL</label>
                <input class="form-control bg-dark text-light border-secondary" name="linkedin_url" value="<?php echo cc_h($prof['linkedin_url'] ?? ''); ?>">
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Skills</label>
                    <div style="max-height:180px;overflow:auto;" class="border border-secondary rounded p-2 bg-dark">
                        <?php if ($allSkills): while ($s = $allSkills->fetch_assoc()): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="skills[]" value="<?php echo (int) $s['id']; ?>" id="sk<?php echo (int) $s['id']; ?>"
                                    <?php echo !empty($selS[(int) $s['id']]) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="sk<?php echo (int) $s['id']; ?>"><?php echo cc_h($s['name']); ?></label>
                            </div>
                        <?php endwhile; endif; ?>
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label>Interests</label>
                    <div style="max-height:180px;overflow:auto;" class="border border-secondary rounded p-2 bg-dark">
                        <?php if ($allInt): while ($s = $allInt->fetch_assoc()): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="interests[]" value="<?php echo (int) $s['id']; ?>" id="in<?php echo (int) $s['id']; ?>"
                                    <?php echo !empty($selI[(int) $s['id']]) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="in<?php echo (int) $s['id']; ?>"><?php echo cc_h($s['name']); ?></label>
                            </div>
                        <?php endwhile; endif; ?>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-warning">Save profile</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
