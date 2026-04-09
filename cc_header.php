<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Career Coach';
}
$uid = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo cc_h($pageTitle); ?> | Career Coach</title>
    <link rel="icon" type="image/png" href="../assets/logos/logo_transparent.png">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css?family=Quicksand:400,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/career-coach.css">
    <script src="https://kit.fontawesome.com/704eb1a578.js" crossorigin="anonymous"></script>
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
    <style>body { font-family: 'Quicksand', sans-serif; }</style>
</head>
<body class="cc-body d-flex flex-column">
<nav class="navbar navbar-expand-lg navbar-dark cc-navbar fixed-top align-items-center">
    <a class="navbar-brand font-weight-bold mb-0" href="home.php">Career<span class="text-warning">Coach</span></a>
    <button class="navbar-toggler border-0" type="button" data-toggle="collapse" data-target="#ccNav" aria-controls="ccNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse cc-nav-collapse" id="ccNav">
        <ul class="navbar-nav cc-nav-main">
            <li class="nav-item"><a class="nav-link" href="home.php">Home</a></li>
            <?php if ($uid): ?>
                <?php if ($role === 'student'): ?>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="resume-builder.php">Resume</a></li>
                    <li class="nav-item"><a class="nav-link" href="jobs.php">Jobs</a></li>
                    <li class="nav-item"><a class="nav-link" href="booking.php">Book session</a></li>
                    <li class="nav-item"><a class="nav-link" href="consultation.php">Mentor chat</a></li>
                    <li class="nav-item"><a class="nav-link" href="subscription.php">Plans</a></li>
                    <li class="nav-item"><a class="nav-link" href="resources.php">Resources</a></li>
                    <li class="nav-item"><a class="nav-link" href="progress.php">Progress</a></li>
                <?php elseif ($role === 'coach'): ?>
                    <li class="nav-item"><a class="nav-link" href="coach-dashboard.php">Coach dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="subscription.php">Plans</a></li>
                <?php elseif ($role === 'mentor'): ?>
                    <li class="nav-item"><a class="nav-link" href="mentor-dashboard.php">Mentor dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="subscription.php">Plans</a></li>
                <?php elseif ($role === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
        <ul class="navbar-nav cc-navbar-user">
            <?php if (!$uid): ?>
                <li class="nav-item"><a class="nav-link" href="login.php">Log in</a></li>
                <li class="nav-item"><a class="btn btn-warning btn-sm my-1 ml-lg-2" href="register.php">Sign up</a></li>
            <?php else: ?>
                <li class="nav-item d-flex align-items-center flex-wrap justify-content-lg-end">
                    <span class="cc-navbar-email mr-lg-3 mb-0"><?php echo cc_h($_SESSION['email'] ?? ''); ?></span>
                    <a class="nav-link py-2" href="logout.php">Log out</a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
<main class="cc-main container flex-grow-1">
