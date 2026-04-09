<?php

function cc_h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Display name from user_profiles row (falls back to email). */
function cc_person_name(array $row): string
{
    $n = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));

    return $n !== '' ? $n : (string) ($row['email'] ?? '');
}

/**
 * Rebuild rule-based career recommendations from user_skills + user_interests.
 */
function cc_refresh_career_recommendations(mysqli $conn, int $userId): void
{
    $userId = (int) $userId;
    $conn->query('DELETE FROM career_recommendations WHERE user_id = ' . $userId);

    $interests = [];
    $q = $conn->query('SELECT i.name FROM user_interests ui INNER JOIN interests i ON i.id = ui.interest_id WHERE ui.user_id = ' . $userId);
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            $interests[$row['name']] = true;
        }
    }
    $skills = [];
    $q = $conn->query('SELECT s.name FROM user_skills us INNER JOIN skills s ON s.id = us.skill_id WHERE us.user_id = ' . $userId);
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            $skills[$row['name']] = true;
        }
    }

    $picks = [];

    $byInterest = [
        'Data science' => ['Data Analyst', 'Roles that blend SQL, statistics, and dashboards—strong fit if you like turning messy data into decisions.', 84.0],
        'Product management' => ['Associate Product Manager', 'Ship features, run discovery, and align engineering with customer outcomes.', 81.0],
        'Software engineering' => ['Software Engineer', 'Build and review code across services, APIs, or the stack—grow through design docs and mentorship.', 83.0],
        'Marketing' => ['Marketing Coordinator', 'Content, campaigns, and measurement across digital and partner channels.', 76.0],
    ];
    foreach ($byInterest as $label => $tuple) {
        if (!empty($interests[$label])) {
            [$title, $summary, $score] = $tuple;
            $picks[$title] = ['summary' => $summary, 'score' => $score];
        }
    }

    if (!empty($skills['Python']) || !empty($skills['SQL'])) {
        $title = 'Data Analyst';
        if (!isset($picks[$title])) {
            $picks[$title] = ['summary' => 'Your Python/SQL toolkit maps well to analytics and reporting roles.', 'score' => 82.0];
        } else {
            $picks[$title]['score'] = min(95.0, $picks[$title]['score'] + 2.0);
        }
    }
    if (!empty($skills['JavaScript'])) {
        $picks['Frontend Developer'] = ['summary' => 'JavaScript pairs with product-minded teams building web apps and design systems.', 'score' => 80.0];
    }
    if (!empty($skills['React']) || !empty($skills['TypeScript'])) {
        $title = 'Frontend Developer';
        if (!isset($picks[$title])) {
            $picks[$title] = ['summary' => 'React and TypeScript are in demand for modern web apps and design systems.', 'score' => 82.0];
        } else {
            $picks[$title]['score'] = min(95.0, $picks[$title]['score'] + 2.0);
        }
    }
    if (!empty($skills['AWS']) || !empty($skills['Kubernetes']) || !empty($skills['Docker'])) {
        $picks['Cloud / DevOps engineer'] = ['summary' => 'Containers and cloud platforms suit platform teams, SRE, and infrastructure engineering.', 'score' => 84.0];
    }
    if (!empty($skills['Figma'])) {
        $picks['Product designer'] = ['summary' => 'Figma fluency supports product design, UX collaboration, and handoff to engineering.', 'score' => 79.0];
    }
    if (!empty($skills['Tableau']) || !empty($skills['Excel'])) {
        $title = 'Data Analyst';
        if (!isset($picks[$title])) {
            $picks[$title] = ['summary' => 'Tableau and Excel are core for reporting, dashboards, and business partnering.', 'score' => 81.0];
        } else {
            $picks[$title]['score'] = min(95.0, $picks[$title]['score'] + 1.5);
        }
    }
    if (!empty($skills['Agile'])) {
        $picks['Scrum Master / PM'] = ['summary' => 'Agile practice maps to delivery roles that facilitate teams and stakeholders.', 'score' => 77.0];
    }
    if (!empty($skills['Salesforce'])) {
        $picks['RevOps / CS / sales ops'] = ['summary' => 'Salesforce skills support CRM administration, customer success tooling, and pipeline analytics.', 'score' => 76.0];
    }
    if (!empty($skills['Communication']) && !empty($skills['Leadership'])) {
        $picks['Team Lead / Project Coordinator'] = ['summary' => 'Strong communication and leadership fit cross-functional coordination and stakeholder updates.', 'score' => 78.0];
    }

    if (empty($picks)) {
        $picks['Explore roles'] = ['summary' => 'Add skills and interests on your profile—we will generate tailored paths here.', 'score' => 70.0];
    }

    uasort($picks, static function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });
    $picks = array_slice($picks, 0, 5, true);

    $ins = $conn->prepare('INSERT INTO career_recommendations (user_id, title, summary, score, source) VALUES (?, ?, ?, ?, "rules")');
    foreach ($picks as $title => $meta) {
        $summary = $meta['summary'];
        $score = (float) $meta['score'];
        $ins->bind_param('issd', $userId, $title, $summary, $score);
        $ins->execute();
    }
    $ins->close();
}

function cc_require_login()
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/** @param string[] $roles */
function cc_require_roles(array $roles)
{
    cc_require_login();
    if (empty($_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)) {
        header('Location: dashboard.php');
        exit;
    }
}

function cc_redirect_role_home()
{
    $r = $_SESSION['role'] ?? '';
    if ($r === 'admin') {
        header('Location: admin.php');
        exit;
    }
    if ($r === 'coach') {
        header('Location: coach-dashboard.php');
        exit;
    }
    if ($r === 'mentor') {
        header('Location: mentor-dashboard.php');
        exit;
    }
    header('Location: dashboard.php');
    exit;
}

/** @return array<string,mixed>|null */
function cc_active_subscription(mysqli $conn, int $userId): ?array
{
    $sql = "SELECT sp.*, us.id AS subscription_row_id,
                   us.current_period_start, us.current_period_end
            FROM user_subscriptions us
            JOIN subscription_plans sp ON sp.id = us.plan_id
            WHERE us.user_id = ? AND us.status = 'active' AND us.current_period_end >= CURDATE()
            ORDER BY us.id DESC LIMIT 1";
    $st = $conn->prepare($sql);
    if (!$st) {
        return null;
    }
    $st->bind_param('i', $userId);
    $st->execute();
    $res = $st->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $st->close();
    return $row ?: null;
}

/** @return array<string,mixed> */
function cc_effective_plan(mysqli $conn, int $userId): array
{
    $sub = cc_active_subscription($conn, $userId);
    if ($sub) {
        return $sub;
    }
    $q = $conn->query("SELECT * FROM subscription_plans WHERE code = 'basic' LIMIT 1");
    if ($q && $row = $q->fetch_assoc()) {
        return $row;
    }
    return [
        'code' => 'basic',
        'name' => 'Basic',
        'resume_template_max' => 1,
        'ai_suggestions_monthly' => 0,
        'coach_sessions_monthly' => 0,
        'mentor_consultations_monthly' => 0,
        'job_search_level' => 'limited',
        'resource_library' => 0,
        'progress_reports' => 0,
        'priority_booking' => 0,
        'roadmap_personalized' => 0,
        'price_monthly_cents' => 0,
    ];
}

function cc_usage_row(mysqli $conn, int $userId, string $ym): array
{
    $st = $conn->prepare('SELECT ai_suggestions_used, coach_sessions_used, mentor_sessions_used FROM usage_counters WHERE user_id = ? AND period_ym = ?');
    $st->bind_param('is', $userId, $ym);
    $st->execute();
    $res = $st->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $st->close();
    if ($row) {
        return $row;
    }
    return ['ai_suggestions_used' => 0, 'coach_sessions_used' => 0, 'mentor_sessions_used' => 0];
}

function cc_current_ym(): string
{
    return date('Y-m');
}

/** basic &lt; plus &lt; premium */
function cc_plan_rank(string $code): int
{
    $m = ['basic' => 1, 'plus' => 2, 'premium' => 3];

    return $m[$code] ?? 0;
}

function cc_increment_usage(mysqli $conn, int $userId, string $ym, string $field): void
{
    $map = [
        'ai' => 'ai_suggestions_used',
        'coach' => 'coach_sessions_used',
        'mentor' => 'mentor_sessions_used',
    ];
    if (!isset($map[$field])) {
        return;
    }
    $col = $map[$field];
    $ai = $field === 'ai' ? 1 : 0;
    $co = $field === 'coach' ? 1 : 0;
    $me = $field === 'mentor' ? 1 : 0;
    $sql = "INSERT INTO usage_counters (user_id, period_ym, ai_suggestions_used, coach_sessions_used, mentor_sessions_used)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE {$col} = {$col} + 1";
    $st = $conn->prepare($sql);
    $st->bind_param('isiii', $userId, $ym, $ai, $co, $me);
    $st->execute();
    $st->close();
}

/**
 * Booking and mentor chat list staff via JOIN staff_profiles. Create a row when role is coach/mentor.
 * Existing profiles are left unchanged (INSERT IGNORE).
 */
function cc_ensure_staff_profile_for_role(mysqli $conn, int $userId, string $role): void
{
    if (!in_array($role, ['coach', 'mentor'], true)) {
        return;
    }
    $userId = (int) $userId;
    $st = $conn->prepare('INSERT IGNORE INTO staff_profiles (user_id, accepting_bookings) VALUES (?, 1)');
    $st->bind_param('i', $userId);
    $st->execute();
    $st->close();
}
