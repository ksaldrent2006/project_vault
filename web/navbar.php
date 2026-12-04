<?php 
    // works whether the page already started the session or not
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once __DIR__ . "/../includes/config.php";
    require_once __DIR__ . "/../includes/PVDatabase.php";
    require_once __DIR__ . "/../includes/permissions.php";

    $current = basename($_SERVER['PHP_SELF']);

    $showAdmin = isset($_SESSION['person_id']) && isAdmin($_SESSION['person_id']);
?>

<nav id="navBar">
    <a class="brand" href="projects.php">
        <img class="logo" src="images/project_vault_logo_final-removebg-preview.png" alt="Project Vault Logo">
    </a>
    <!-- <p class="project">Project Vault</p> -->
    <div class="pages">
        <!-- <a href="index.php">Coming Soon</a> -->
        <a href="about.php" class="<?= $current === 'about.php' ? 'active' : '' ?>">About</a>
        <a href="projects.php" class="<?= $current === 'projects.php' ? 'active' : '' ?>">Projects</a>
        <a href="teams.php" class="<?= $current === 'teams.php' ? 'active' : '' ?>">Teams</a>
        <a href="requests.php" class="<?= $current === 'requests.php' ? 'active' : '' ?>">Requests</a>
        <?php if ($showAdmin): ?>
            <a href="admin_users.php" class="<?= $current === 'admin_users.php' ? 'active' : '' ?>">Manage Users</a>
        <?php endif; ?>
    </div>
    <div class="account">
        <a href="edit_profile.php" class="<?= $current === 'edit_profile.php' ? 'active' : '' ?>">My Profile</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</nav>