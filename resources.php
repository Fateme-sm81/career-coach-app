<?php
require_once __DIR__ . '/inc/init.php';
cc_require_roles(['student']);

$uid = (int) $_SESSION['user_id'];
$plan = cc_effective_plan($conn, $uid);
$rank = cc_plan_rank($plan['code'] ?? 'basic');

$countQ = $conn->query('SELECT COUNT(*) AS c FROM career_resources WHERE published = 1');
$articleCount = $countQ ? (int) ($countQ->fetch_assoc()['c'] ?? 0) : 0;

$list = $conn->query("SELECT title, slug, body, min_plan_code FROM career_resources WHERE published = 1 ORDER BY FIELD(min_plan_code, 'basic', 'plus', 'premium'), title");

/** @param string $text */
function cc_resource_teaser(string $text, int $max = 240): string
{
    $t = trim(preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r"], ' ', $text)));
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($t) <= $max) {
            return $t;
        }

        return mb_substr($t, 0, $max) . '…';
    }
    if (strlen($t) <= $max) {
        return $t;
    }

    return substr($t, 0, $max) . '…';
}

$pageTitle = 'Career resources';
require __DIR__ . '/inc/cc_header.php';
?>
<div class="mb-4">
    <p class="text-muted-cc mb-1">Your plan: <strong class="text-warning"><?php echo cc_h($plan['name'] ?? 'Basic'); ?></strong>
        <span class="small"> — Articles unlock by minimum plan tier.</span>
    </p>
    <p class="small text-muted-cc mb-0"><?php echo (int) $articleCount; ?> guides in the library. You can read articles at or below your plan tier in full; higher-tier pieces show a short preview until you upgrade.</p>
</div>

<?php if ($list && $list->num_rows): ?>
<div class="row">
    <?php while ($r = $list->fetch_assoc()):
        $need = cc_plan_rank($r['min_plan_code']);
        $allowed = $rank >= $need;
        ?>
    <div class="col-md-6 mb-3 d-flex">
        <div class="card cc-card flex-grow-1">
            <div class="card-header d-flex justify-content-between align-items-start">
                <span><?php echo cc_h($r['title']); ?></span>
                <span class="badge badge-outline-cc ml-2 text-uppercase small"><?php echo cc_h($r['min_plan_code']); ?></span>
            </div>
            <div class="card-body small text-muted-cc d-flex flex-column">
                <?php if ($allowed): ?>
                    <div class="flex-grow-1"><?php echo nl2br(cc_h($r['body'])); ?></div>
                <?php else: ?>
                    <p class="mb-2"><?php echo cc_h(cc_resource_teaser($r['body'])); ?></p>
                    <p class="mb-0 mt-auto"><em class="text-warning">Upgrade to <?php echo cc_h($r['min_plan_code']); ?> or higher to read the full article.</em></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php else: ?>
    <p class="text-muted-cc">No resources in the database yet.</p>
<?php endif; ?>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
