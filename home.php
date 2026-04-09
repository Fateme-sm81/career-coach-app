<?php
require_once __DIR__ . '/inc/init.php';
$pageTitle = 'Home';
require __DIR__ . '/inc/cc_header.php';
?>
<div class="cc-hero text-center">
    <h1 class="display-3 font-weight-bold text-white">Your next step, <span class="text-warning">with support</span></h1>
    <p class="lead text-muted-cc col-lg-9 mx-auto">Whether you are finishing school or starting out, Career Coach helps you shape your story, find real opportunities, and talk with people who have been there without doing it alone.</p>
    <?php if (empty($_SESSION['user_id'])): ?>
        <p class="mt-4">
            <a href="register.php" class="btn btn-warning btn-lg mr-2">Create a free account</a>
            <a href="login.php" class="btn btn-outline-light btn-lg">I already have an account</a>
        </p>
    <?php else: ?>
        <p class="mt-4">
            <a href="<?php
            $r = $_SESSION['role'] ?? 'student';
            echo $r === 'admin' ? 'admin.php' : ($r === 'coach' ? 'coach-dashboard.php' : ($r === 'mentor' ? 'mentor-dashboard.php' : 'dashboard.php'));
            ?>" class="btn btn-warning btn-lg">Go to your dashboard</a>
        </p>
    <?php endif; ?>
</div>

<div class="row mt-5">
    <div class="col-md-4 mb-4">
        <div class="card cc-card h-100">
            <div class="card-body">
                <h5 class="text-warning"><i class="fas fa-file-alt mr-2" aria-hidden="true"></i>Resume builder &amp; smart tips</h5>
                <p class="small text-muted-cc mb-0">Start from clear templates, keep your experience organized in one place, and on paid plans get suggestions to sharpen how you describe your impact. Your Resume should sound like you, only clearer.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card cc-card h-100">
            <div class="card-body">
                <h5 class="text-warning"><i class="fas fa-search mr-2" aria-hidden="true"></i>Jobs that fit you</h5>
                <p class="small text-muted-cc mb-0">Explore roles in one place, save the ones you care about, and come back when you are ready to apply. Less tab hopping, more focus on what matters to you.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card cc-card h-100">
            <div class="card-body">
                <h5 class="text-warning"><i class="fas fa-user-tie mr-2" aria-hidden="true"></i>Real coaches &amp; mentors</h5>
                <p class="small text-muted-cc mb-0">Book time with career coaches and, when your plan includes it, connect with industry mentors. Ask questions, get perspective, and move forward with a plan not just a pep talk.</p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/inc/cc_footer.php'; ?>
