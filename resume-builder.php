<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['student']);

$uid = (int) $_SESSION['user_id'];
$plan = cc_effective_plan($conn, $uid);
$usage = cc_usage_row($conn, $uid, cc_current_ym());
$planCode = $plan['code'] ?? 'basic';
$maxResumes = (int) ($plan['resume_template_max'] ?? 1);
$aiLimit = (int) ($plan['ai_suggestions_monthly'] ?? 0);
$aiUsed = (int) $usage['ai_suggestions_used'];

$msg = '';
if (isset($_GET['deleted'])) {
    $msg = 'Resume removed.';
}

// Export resume (JSON / HTML) for the project demo (browser PDF via print).
if (isset($_GET['export']) && isset($_GET['resume_id'])) {
    $rid = (int) $_GET['resume_id'];
    $export = (string) ($_GET['export'] ?? '');
    $ok = false;
    $row = null;
    $es = $conn->prepare('SELECT title, content_json FROM resumes WHERE id = ? AND user_id = ? LIMIT 1');
    $es->bind_param('ii', $rid, $uid);
    $es->execute();
    $row = $es->get_result()->fetch_assoc();
    $es->close();
    if ($row) {
        $ok = true;
    }

    if (!$ok) {
        http_response_code(404);
        exit;
    }

    $title = (string) ($row['title'] ?? 'Resume');
    $contentJson = (string) ($row['content_json'] ?? '{}');

    if ($export === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $title) . '.json"');
        echo $contentJson;
        exit;
    }

    if ($export === 'html') {
        $data = json_decode($contentJson, true);
        if (!is_array($data)) {
            $data = [];
        }
        $summary = (string) ($data['summary'] ?? '');
        $experience = is_array($data['experience'] ?? null) ? $data['experience'] : [];
        $education = is_array($data['education'] ?? null) ? $data['education'] : [];
        $skills = is_array($data['skills'] ?? null) ? $data['skills'] : [];

        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $title) . '.html"');
        $backHref = 'resume-builder.php?edit=' . (int) $rid;
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>';
        echo '<style>body{font-family:Arial,Helvetica,sans-serif;margin:32px;}h1{font-size:24px;margin-bottom:4px;}h2{font-size:16px;margin-top:24px;}ul{margin:6px 0 0 18px;}p{white-space:pre-wrap;}a{color:#0f6fff;text-decoration:none;}a:hover{text-decoration:underline}.cc-top{position:sticky;top:0;background:#fff;padding:10px 0;border-bottom:1px solid #eee;display:flex;justify-content:space-between;align-items:center;margin:-18px 0 18px 0;z-index:10}.cc-top .btn{display:inline-block;border:1px solid #f0b400;border-radius:10px;padding:10px 14px;color:#111;background:#ffc107;font-weight:700;box-shadow:0 6px 14px rgba(0,0,0,0.12)}.cc-top .btn:hover{text-decoration:none;filter:brightness(0.97)}</style>';
        echo '</head><body>';
        echo '<div class="cc-top"><a class="btn" href="' . htmlspecialchars($backHref, ENT_QUOTES, 'UTF-8') . '">← Back to editor</a><span style="color:#666;font-size:12px;">HTML export</span></div>';
        echo '<h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>';
        if ($summary !== '') {
            echo '<p>' . nl2br(htmlspecialchars($summary, ENT_QUOTES, 'UTF-8')) . '</p>';
        }
        if (!empty($skills)) {
            echo '<h2>Skills</h2><p>' . htmlspecialchars(implode(', ', $skills), ENT_QUOTES, 'UTF-8') . '</p>';
        }
        if (!empty($experience)) {
            echo '<h2>Experience</h2>';
            foreach ($experience as $e) {
                $et = (string) ($e['title'] ?? '');
                $org = (string) ($e['org'] ?? '');
                $dates = (string) ($e['dates'] ?? '');
                echo '<p><strong>' . htmlspecialchars(trim($et . ' — ' . $org), ENT_QUOTES, 'UTF-8') . '</strong>';
                if ($dates !== '') {
                    echo ' <span style="color:#555;font-size:12px;">(' . htmlspecialchars($dates, ENT_QUOTES, 'UTF-8') . ')</span>';
                }
                echo '</p>';
                $bullets = is_array($e['bullets'] ?? null) ? $e['bullets'] : [];
                if (!empty($bullets)) {
                    echo '<ul>';
                    foreach ($bullets as $b) {
                        echo '<li>' . htmlspecialchars((string) $b, ENT_QUOTES, 'UTF-8') . '</li>';
                    }
                    echo '</ul>';
                }
            }
        }
        if (!empty($education)) {
            echo '<h2>Education</h2><ul>';
            foreach ($education as $ed) {
                $school = (string) ($ed['school'] ?? '');
                $degree = (string) ($ed['degree'] ?? '');
                $field = (string) ($ed['field'] ?? '');
                $year = (string) ($ed['year'] ?? '');
                echo '<li>' . htmlspecialchars(trim($degree . ' — ' . $field . ' (' . $year . ') ' . $school), ENT_QUOTES, 'UTF-8') . '</li>';
            }
            echo '</ul>';
        }
        echo '</body></html>';
        exit;
    }
}

$countR = $conn->query('SELECT COUNT(*) AS c FROM resumes WHERE user_id = ' . $uid);
$countRow = $countR ? $countR->fetch_assoc() : ['c' => 0];
$resumeCount = (int) ($countRow['c'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $tid = (int) ($_POST['template_id'] ?? 0);
        $st = $conn->prepare('SELECT id, slug, min_plan_code FROM resume_templates WHERE id = ? AND is_active = 1');
        $st->bind_param('i', $tid);
        $st->execute();
        $tpl = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$tpl) {
            $msg = 'Invalid template.';
        } elseif (cc_plan_rank($planCode) < cc_plan_rank($tpl['min_plan_code'])) {
            $msg = 'Your plan does not include this template. Upgrade on the Subscription page.';
        } elseif ($resumeCount >= $maxResumes) {
            $msg = 'Resume limit reached for your plan.';
        } else {
            $slug = (string) ($tpl['slug'] ?? 'minimal');

            // Template-based starter content so "Minimal" vs "Professional" vs "Executive" isn't identical.
            if ($slug === 'professional') {
                $title = 'Professional resume';
                $starter = [
                    'summary' => 'Results-driven professional focused on measurable impact. I combine relevant skills with clear communication to deliver outcomes for teams.',
                    'experience' => [
                        [
                            'title' => 'Intern / Project Contributor',
                            'org' => 'Company / Team',
                            'dates' => 'YYYY - YYYY',
                            'bullets' => [
                                'Led a small initiative end-to-end (ship, learn, improve) with measurable results.',
                                'Improved a workflow/process and reduced time or errors by a tangible amount.',
                            ],
                        ],
                    ],
                    'education' => [
                        [
                            'school' => 'University',
                            'degree' => 'Bachelors / Masters',
                            'field' => 'Major / Program',
                            'year' => 'YYYY',
                        ],
                    ],
                    'skills' => ['Communication', 'Leadership', 'Python', 'SQL'],
                    'projects' => [
                        [
                            'title' => 'Project name',
                            'stack' => ['Python', 'SQL'],
                            'outcomes' => ['Built a portfolio project that demonstrates real-world problem solving.'],
                        ],
                    ],
                ];
            } elseif ($slug === 'executive') {
                $title = 'Executive resume';
                $starter = [
                    'summary' => 'Executive-ready leader who drives strategy into execution. I align stakeholders, simplify ambiguity, and deliver high-impact outcomes through clear communication and systems thinking.',
                    'highlights' => [
                        'Scaled a process or product by focusing on metrics, owners, and iteration cycles.',
                        'Partnered cross-functionally to align priorities and deliver against business goals.',
                    ],
                    'experience' => [
                        [
                            'title' => 'Lead / Manager',
                            'org' => 'Organization',
                            'dates' => 'YYYY - YYYY',
                            'bullets' => [
                                'Owned strategic roadmap milestones and translated them into execution plans for teams.',
                                'Improved quality/reliability or delivery speed using data, experimentation, and stakeholder feedback.',
                            ],
                        ],
                    ],
                    'education' => [
                        [
                            'school' => 'University',
                            'degree' => 'MBA / MS / PhD',
                            'field' => 'Program',
                            'year' => 'YYYY',
                        ],
                    ],
                    'skills' => ['Communication', 'Leadership', 'Agile', 'Stakeholder Management'],
                    'projects' => [
                        [
                            'title' => 'Executive project / initiative',
                            'stack' => [],
                            'outcomes' => [
                                'Defined success metrics and drove measurable improvements.',
                                'Built repeatable processes and reduced operational friction.',
                            ],
                        ],
                    ],
                ];
            } else {
                $title = 'Minimal resume';
                $starter = [
                    'summary' => 'Early-career candidate focused on learning quickly and contributing with clear impact.',
                    'experience' => [
                        [
                            'title' => 'Role / Internship',
                            'org' => 'Company / Team',
                            'dates' => '',
                            'bullets' => [
                                'Add 1-2 impact bullets (what you did, how, and the result).',
                            ],
                        ],
                    ],
                    'education' => [
                        [
                            'school' => 'School',
                            'degree' => '',
                            'field' => '',
                            'year' => '',
                        ],
                    ],
                    'skills' => [],
                ];
            }

            $empty = json_encode($starter, JSON_UNESCAPED_SLASHES);
            $ins = $conn->prepare('INSERT INTO resumes (user_id, template_id, title, content_json) VALUES (?, ?, ?, ?)');
            $ins->bind_param('iiss', $uid, $tid, $title, $empty);
            $ins->execute();
            $ins->close();

            // Update progress milestone: resume built.
            $pm = $conn->prepare('INSERT INTO progress_milestones (user_id, key_name, label, percent, completed_at)
                VALUES (?, "resume", "Build resume", 40, NOW())
                ON DUPLICATE KEY UPDATE percent = VALUES(percent), completed_at = NOW()');
            $pm->bind_param('i', $uid);
            $pm->execute();
            $pm->close();

            $msg = 'Resume created.';
        }
    }
    if ($action === 'save') {
        $rid = (int) ($_POST['resume_id'] ?? 0);
        $content = $_POST['content_json'] ?? '{}';
        $title = trim($_POST['title'] ?? 'My resume');
        $own = $conn->prepare('SELECT id FROM resumes WHERE id = ? AND user_id = ?');
        $own->bind_param('ii', $rid, $uid);
        $own->execute();
        if ($own->get_result()->fetch_assoc()) {
            $up = $conn->prepare('UPDATE resumes SET title = ?, content_json = ? WHERE id = ? AND user_id = ?');
            $up->bind_param('ssii', $title, $content, $rid, $uid);
            $up->execute();
            $up->close();
            $msg = 'Saved.';
        }
        $own->close();
    }
    if ($action === 'ai') {
        $rid = (int) ($_POST['resume_id'] ?? 0);
        $own = $conn->prepare('SELECT id FROM resumes WHERE id = ? AND user_id = ?');
        $own->bind_param('ii', $rid, $uid);
        $own->execute();
        if ($own->get_result()->fetch_assoc() && $aiLimit > 0 && $aiUsed < $aiLimit) {
            $text = 'Suggestion: Strengthen your summary with quantified outcomes (e.g. metrics, scale). Add action verbs at the start of each bullet.';
            $sec = 'summary';
            $ins = $conn->prepare('INSERT INTO resume_ai_suggestions (resume_id, section, suggestion_text) VALUES (?, ?, ?)');
            $ins->bind_param('iss', $rid, $sec, $text);
            $ins->execute();
            $ins->close();
            cc_increment_usage($conn, $uid, cc_current_ym(), 'ai');
            $aiUsed++;
            $msg = 'AI suggestion added (demo rule-based text).';
        } elseif ($aiLimit <= 0) {
            $msg = 'AI suggestions are not included in your plan.';
        } else {
            $msg = 'Monthly AI suggestion limit reached.';
        }
        $own->close();
    }
    if ($action === 'delete') {
        $rid = (int) ($_POST['resume_id'] ?? 0);
        $wasEditing = $rid > 0 && $rid === (int) ($_POST['editing_id'] ?? 0);
        $del = $conn->prepare('DELETE FROM resumes WHERE id = ? AND user_id = ?');
        $del->bind_param('ii', $rid, $uid);
        $del->execute();
        if ($del->affected_rows > 0) {
            $del->close();
            if ($wasEditing) {
                header('Location: resume-builder.php?deleted=1');
                exit;
            }
            $msg = 'Resume removed.';
        } else {
            $del->close();
            $msg = 'Could not remove that resume.';
        }
    }
}

$countR = $conn->query('SELECT COUNT(*) AS c FROM resumes WHERE user_id = ' . $uid);
$countRow = $countR ? $countR->fetch_assoc() : ['c' => 0];
$resumeCount = (int) ($countRow['c'] ?? 0);

$resumes = $conn->query('SELECT r.id, r.title, r.updated_at, t.name AS tpl_name FROM resumes r JOIN resume_templates t ON t.id = r.template_id WHERE r.user_id = ' . $uid . ' ORDER BY r.updated_at DESC');
$templates = $conn->query('SELECT id, name, min_plan_code FROM resume_templates WHERE is_active = 1 ORDER BY id');

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editRow = null;
if ($editId) {
    $es = $conn->prepare('SELECT * FROM resumes WHERE id = ? AND user_id = ?');
    $es->bind_param('ii', $editId, $uid);
    $es->execute();
    $editRow = $es->get_result()->fetch_assoc();
    $es->close();
}

$pageTitle = 'Resume builder';
require __DIR__ . '/inc/cc_header.php';
?>
<?php if ($msg): ?><div class="alert alert-info"><?php echo cc_h($msg); ?></div><?php endif; ?>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card cc-card">
            <div class="card-header">Your resumes (<?php echo $resumeCount; ?> / <?php echo $maxResumes >= 9999 ? '∞' : $maxResumes; ?>)</div>
            <div class="card-body">
                <ul class="list-unstyled mb-3">
                    <?php if ($resumes): while ($r = $resumes->fetch_assoc()): ?>
                        <li class="mb-2 d-flex align-items-start justify-content-between">
                            <div class="pr-2">
                                <a class="text-warning" href="resume-builder.php?edit=<?php echo (int) $r['id']; ?>"><?php echo cc_h($r['title']); ?></a>
                                <span class="small text-muted-cc"> — <?php echo cc_h($r['tpl_name']); ?></span>
                            </div>
                            <form method="post" class="flex-shrink-0" onsubmit="return confirm('Remove this resume? This cannot be undone.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="resume_id" value="<?php echo (int) $r['id']; ?>">
                                <?php if ((int) $editId === (int) $r['id']): ?>
                                    <input type="hidden" name="editing_id" value="<?php echo (int) $r['id']; ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Remove resume">Remove</button>
                            </form>
                        </li>
                    <?php endwhile; else: ?>
                        <li class="text-muted-cc">None yet.</li>
                    <?php endif; ?>
                </ul>
                <form method="post" class="border-top border-secondary pt-3">
                    <input type="hidden" name="action" value="create">
                    <div class="form-group">
                        <label class="text-light">New resume — template</label>
                        <select name="template_id" class="form-control bg-dark text-light border-secondary" required>
                            <?php if ($templates): while ($t = $templates->fetch_assoc()): ?>
                                <option value="<?php echo (int) $t['id']; ?>"><?php echo cc_h($t['name']); ?> (<?php echo cc_h($t['min_plan_code']); ?>+)</option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline-warning btn-sm">Create</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7 mb-4">
        <div class="card cc-card">
            <div class="card-header">Editor</div>
            <div class="card-body text-light">
                <?php if ($editRow): ?>
                    <?php
                    $resumeData = json_decode((string) ($editRow['content_json'] ?? '{}'), true);
                    if (!is_array($resumeData)) {
                        $resumeData = [];
                    }
                    $rdSummary = (string) ($resumeData['summary'] ?? '');
                    $rdSkills = is_array($resumeData['skills'] ?? null) ? $resumeData['skills'] : [];
                    $rdExp = is_array($resumeData['experience'] ?? null) ? $resumeData['experience'] : [];
                    $rdEdu = is_array($resumeData['education'] ?? null) ? $resumeData['education'] : [];
                    if (empty($rdExp)) {
                        $rdExp = [['title' => '', 'org' => '', 'dates' => '', 'bullets' => ['']]];
                    }
                    if (empty($rdEdu)) {
                        $rdEdu = [['school' => '', 'degree' => '', 'field' => '', 'year' => '']];
                    }
                    ?>
                    <form method="post" id="resume-save-form">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="resume_id" value="<?php echo (int) $editRow['id']; ?>">
                        <div class="form-group">
                            <label>Title</label>
                            <input class="form-control bg-dark text-light border-secondary" name="title" value="<?php echo cc_h($editRow['title']); ?>">
                        </div>

                        <input type="hidden" name="content_json" id="cc_content_json" value="">

                        <div class="cc-resume-builder">
                            <ul class="nav nav-tabs mb-3" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" data-toggle="tab" href="#tab-summary" role="tab">Summary</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#tab-skills" role="tab">Skills</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#tab-exp" role="tab">Experience</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#tab-edu" role="tab">Education</a>
                                </li>
                                <li class="nav-item ml-auto">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="cc_toggle_json">Advanced JSON</button>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="tab-summary" role="tabpanel">
                                    <div class="form-group">
                                        <label>Professional summary</label>
                                        <textarea class="form-control bg-dark text-light border-secondary" id="cc_summary" rows="5"><?php echo cc_h($rdSummary); ?></textarea>
                                        <small class="text-muted-cc">2–4 lines: who you are, strengths, and what roles you’re targeting.</small>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="tab-skills" role="tabpanel">
                                    <div class="form-group">
                                        <label>Skills</label>
                                        <input class="form-control bg-dark text-light border-secondary" id="cc_skills" value="<?php echo cc_h(implode(', ', array_map('strval', $rdSkills))); ?>">
                                        <small class="text-muted-cc">Comma separated (example: SQL, Python, Communication).</small>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="tab-exp" role="tabpanel">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="text-warning font-weight-bold">Experience</div>
                                        <button type="button" class="btn btn-sm btn-outline-warning" id="cc_add_exp">Add experience</button>
                                    </div>
                                    <div id="cc_exp_list">
                                        <?php foreach ($rdExp as $idx => $e): ?>
                                            <?php
                                            $eTitle = (string) ($e['title'] ?? '');
                                            $eOrg = (string) ($e['org'] ?? '');
                                            $eDates = (string) ($e['dates'] ?? '');
                                            $eBullets = is_array($e['bullets'] ?? null) ? $e['bullets'] : [];
                                            if (empty($eBullets)) {
                                                $eBullets = [''];
                                            }
                                            ?>
                                            <div class="card cc-card mb-3 cc-exp-item">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <div class="small text-muted-cc">Role <?php echo (int) ($idx + 1); ?></div>
                                                        <button type="button" class="btn btn-sm btn-outline-danger cc_remove_exp">Remove</button>
                                                    </div>
                                                    <div class="form-row">
                                                        <div class="form-group col-md-6">
                                                            <label class="small">Title</label>
                                                            <input class="form-control bg-dark text-light border-secondary cc-exp-title" value="<?php echo cc_h($eTitle); ?>">
                                                        </div>
                                                        <div class="form-group col-md-6">
                                                            <label class="small">Company / Org</label>
                                                            <input class="form-control bg-dark text-light border-secondary cc-exp-org" value="<?php echo cc_h($eOrg); ?>">
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="small">Dates</label>
                                                        <input class="form-control bg-dark text-light border-secondary cc-exp-dates" placeholder="2024 – 2025" value="<?php echo cc_h($eDates); ?>">
                                                    </div>
                                                    <div class="form-group mb-0">
                                                        <label class="small">Impact bullets (one per line)</label>
                                                        <textarea class="form-control bg-dark text-light border-secondary cc-exp-bullets" rows="4"><?php echo cc_h(implode("\n", array_map('strval', $eBullets))); ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="tab-pane fade" id="tab-edu" role="tabpanel">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="text-warning font-weight-bold">Education</div>
                                        <button type="button" class="btn btn-sm btn-outline-warning" id="cc_add_edu">Add education</button>
                                    </div>
                                    <div id="cc_edu_list">
                                        <?php foreach ($rdEdu as $idx => $ed): ?>
                                            <?php
                                            $edSchool = (string) ($ed['school'] ?? '');
                                            $edDegree = (string) ($ed['degree'] ?? '');
                                            $edField = (string) ($ed['field'] ?? '');
                                            $edYear = (string) ($ed['year'] ?? '');
                                            ?>
                                            <div class="card cc-card mb-3 cc-edu-item">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <div class="small text-muted-cc">Entry <?php echo (int) ($idx + 1); ?></div>
                                                        <button type="button" class="btn btn-sm btn-outline-danger cc_remove_edu">Remove</button>
                                                    </div>
                                                    <div class="form-row">
                                                        <div class="form-group col-md-6">
                                                            <label class="small">School</label>
                                                            <input class="form-control bg-dark text-light border-secondary cc-edu-school" value="<?php echo cc_h($edSchool); ?>">
                                                        </div>
                                                        <div class="form-group col-md-3">
                                                            <label class="small">Degree</label>
                                                            <input class="form-control bg-dark text-light border-secondary cc-edu-degree" value="<?php echo cc_h($edDegree); ?>">
                                                        </div>
                                                        <div class="form-group col-md-3">
                                                            <label class="small">Year</label>
                                                            <input class="form-control bg-dark text-light border-secondary cc-edu-year" value="<?php echo cc_h($edYear); ?>">
                                                        </div>
                                                    </div>
                                                    <div class="form-group mb-0">
                                                        <label class="small">Field</label>
                                                        <input class="form-control bg-dark text-light border-secondary cc-edu-field" value="<?php echo cc_h($edField); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3" id="cc_json_wrap" style="display:none;">
                                <div class="form-group mb-0">
                                    <label>Advanced JSON</label>
                                    <textarea class="form-control bg-dark text-light border-secondary font-monospace" id="cc_json_raw" rows="12"><?php echo cc_h($editRow['content_json']); ?></textarea>
                                    <small class="text-muted-cc">Advanced users can edit the JSON directly.</small>
                                </div>
                            </div>
                        </div>
                    </form>
                    <div class="d-flex flex-column align-items-start flex-sm-row flex-wrap align-items-sm-center cc-editor-actions mb-3">
                        <button type="submit" form="resume-save-form" class="btn btn-warning mb-2 mb-sm-0 mr-sm-2">Save</button>
                        <form method="post" class="mb-0" onsubmit="return confirm('Remove this resume? This cannot be undone.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="resume_id" value="<?php echo (int) $editRow['id']; ?>">
                            <input type="hidden" name="editing_id" value="<?php echo (int) $editRow['id']; ?>">
                            <button type="submit" class="btn btn-outline-danger">Remove resume</button>
                        </form>
                    </div>
                    <div class="mb-3">
                        <a class="btn btn-sm btn-outline-light mr-2" target="_blank" rel="noopener" href="resume-builder.php?export=json&resume_id=<?php echo (int) $editRow['id']; ?>">Download JSON</a>
                        <a class="btn btn-sm btn-outline-info" target="_blank" rel="noopener" href="resume-builder.php?export=html&resume_id=<?php echo (int) $editRow['id']; ?>">Download HTML</a>
                    </div>
                    <form method="post" class="mt-3">
                        <input type="hidden" name="action" value="ai">
                        <input type="hidden" name="resume_id" value="<?php echo (int) $editRow['id']; ?>">
                        <button type="submit" class="btn btn-outline-info btn-sm">Get AI suggestion (<?php echo $aiUsed; ?> / <?php echo $aiLimit >= 9999 ? '∞' : $aiLimit; ?> this month)</button>
                    </form>
                    <?php
                    $sg = $conn->prepare('SELECT section, suggestion_text, applied, created_at FROM resume_ai_suggestions WHERE resume_id = ? ORDER BY created_at DESC LIMIT 10');
                    $rid = (int) $editRow['id'];
                    $sg->bind_param('i', $rid);
                    $sg->execute();
                    $sgr = $sg->get_result();
                    ?>
                    <?php if ($sgr && $sgr->num_rows): ?>
                        <h6 class="mt-4 text-warning">Recent suggestions</h6>
                        <ul class="small">
                            <?php while ($s = $sgr->fetch_assoc()): ?>
                                <li><?php echo cc_h($s['section']); ?>: <?php echo cc_h($s['suggestion_text']); ?></li>
                            <?php endwhile; ?>
                        </ul>
                    <?php endif; ?>
                    <?php $sg->close(); ?>
                <?php else: ?>
                    <p class="text-muted-cc mb-0">Select a resume from the list or create a new one.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php if ($editRow): ?>
<script>
(function () {
  function qs(sel, root) { return (root || document).querySelector(sel); }
  function qsa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  var rawWrap = qs('#cc_json_wrap');
  var raw = qs('#cc_json_raw');
  var out = qs('#cc_content_json');

  function splitLines(text) {
    return (text || '').split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
  }

  function splitSkills(text) {
    return (text || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
  }

  function buildFromForm() {
    var summary = (qs('#cc_summary').value || '').trim();
    var skills = splitSkills(qs('#cc_skills').value || '');

    var exp = qsa('.cc-exp-item').map(function (card) {
      return {
        title: (qs('.cc-exp-title', card).value || '').trim(),
        org: (qs('.cc-exp-org', card).value || '').trim(),
        dates: (qs('.cc-exp-dates', card).value || '').trim(),
        bullets: splitLines(qs('.cc-exp-bullets', card).value || '')
      };
    }).filter(function (e) {
      return e.title || e.org || e.dates || (e.bullets && e.bullets.length);
    });

    var edu = qsa('.cc-edu-item').map(function (card) {
      return {
        school: (qs('.cc-edu-school', card).value || '').trim(),
        degree: (qs('.cc-edu-degree', card).value || '').trim(),
        field: (qs('.cc-edu-field', card).value || '').trim(),
        year: (qs('.cc-edu-year', card).value || '').trim()
      };
    }).filter(function (e) {
      return e.school || e.degree || e.field || e.year;
    });

    var data = { summary: summary, experience: exp, education: edu, skills: skills };
    return JSON.stringify(data);
  }

  function renderToRaw() {
    try {
      var json = buildFromForm();
      raw.value = JSON.stringify(JSON.parse(json), null, 2);
      out.value = json;
    } catch (e) {
      // If raw is invalid, keep last good out.
    }
  }

  function applyRawToHidden() {
    try {
      var obj = JSON.parse(raw.value || '{}');
      out.value = JSON.stringify(obj);
    } catch (e) {
      // keep old out value; server will store last good JSON
    }
  }

  // Toggle advanced JSON
  qs('#cc_toggle_json').addEventListener('click', function () {
    var showing = rawWrap.style.display !== 'none';
    rawWrap.style.display = showing ? 'none' : 'block';
    if (!showing) {
      renderToRaw();
    }
  });

  function bindRemoveHandlers() {
    qsa('.cc_remove_exp').forEach(function (btn) {
      btn.onclick = function () {
        var card = btn.closest('.cc-exp-item');
        if (card) card.remove();
        renderToRaw();
      };
    });
    qsa('.cc_remove_edu').forEach(function (btn) {
      btn.onclick = function () {
        var card = btn.closest('.cc-edu-item');
        if (card) card.remove();
        renderToRaw();
      };
    });
  }

  function addExp() {
    var list = qs('#cc_exp_list');
    var div = document.createElement('div');
    div.className = 'card cc-card mb-3 cc-exp-item';
    div.innerHTML = '' +
      '<div class="card-body">' +
      '  <div class="d-flex justify-content-between align-items-center mb-2">' +
      '    <div class="small text-muted-cc">Role</div>' +
      '    <button type="button" class="btn btn-sm btn-outline-danger cc_remove_exp">Remove</button>' +
      '  </div>' +
      '  <div class="form-row">' +
      '    <div class="form-group col-md-6"><label class="small">Title</label><input class="form-control bg-dark text-light border-secondary cc-exp-title" value=""></div>' +
      '    <div class="form-group col-md-6"><label class="small">Company / Org</label><input class="form-control bg-dark text-light border-secondary cc-exp-org" value=""></div>' +
      '  </div>' +
      '  <div class="form-group"><label class="small">Dates</label><input class="form-control bg-dark text-light border-secondary cc-exp-dates" placeholder="2024 – 2025" value=""></div>' +
      '  <div class="form-group mb-0"><label class="small">Impact bullets (one per line)</label><textarea class="form-control bg-dark text-light border-secondary cc-exp-bullets" rows="4"></textarea></div>' +
      '</div>';
    list.appendChild(div);
    bindRemoveHandlers();
    renderToRaw();
  }

  function addEdu() {
    var list = qs('#cc_edu_list');
    var div = document.createElement('div');
    div.className = 'card cc-card mb-3 cc-edu-item';
    div.innerHTML = '' +
      '<div class="card-body">' +
      '  <div class="d-flex justify-content-between align-items-center mb-2">' +
      '    <div class="small text-muted-cc">Entry</div>' +
      '    <button type="button" class="btn btn-sm btn-outline-danger cc_remove_edu">Remove</button>' +
      '  </div>' +
      '  <div class="form-row">' +
      '    <div class="form-group col-md-6"><label class="small">School</label><input class="form-control bg-dark text-light border-secondary cc-edu-school" value=""></div>' +
      '    <div class="form-group col-md-3"><label class="small">Degree</label><input class="form-control bg-dark text-light border-secondary cc-edu-degree" value=""></div>' +
      '    <div class="form-group col-md-3"><label class="small">Year</label><input class="form-control bg-dark text-light border-secondary cc-edu-year" value=""></div>' +
      '  </div>' +
      '  <div class="form-group mb-0"><label class="small">Field</label><input class="form-control bg-dark text-light border-secondary cc-edu-field" value=""></div>' +
      '</div>';
    list.appendChild(div);
    bindRemoveHandlers();
    renderToRaw();
  }

  qs('#cc_add_exp').addEventListener('click', addExp);
  qs('#cc_add_edu').addEventListener('click', addEdu);

  // Keep JSON in sync while typing
  ['input', 'change'].forEach(function (evt) {
    qsa('#cc_summary, #cc_skills, .cc-exp-title, .cc-exp-org, .cc-exp-dates, .cc-exp-bullets, .cc-edu-school, .cc-edu-degree, .cc-edu-field, .cc-edu-year')
      .forEach(function (el) { el.addEventListener(evt, renderToRaw); });
  });
  raw.addEventListener('input', applyRawToHidden);

  bindRemoveHandlers();
  renderToRaw();

  // Ensure we submit valid content_json
  qs('#resume-save-form').addEventListener('submit', function () {
    if (rawWrap.style.display !== 'none') {
      applyRawToHidden();
    } else {
      renderToRaw();
    }
  });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
