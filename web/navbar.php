<?php $current = basename($_SERVER['PHP_SELF']); ?>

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
    </div>
    <div class="account">
        <a href="edit_profile.php" class="<?= $current === 'edit_profile.php' ? 'active' : '' ?>">My Profile</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</nav>