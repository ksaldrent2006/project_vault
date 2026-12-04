<?php
/**
 * admin_users.php (admins only)
 * - lists every user with their role
 * - admins can promote a user to admin, or change an admin back to student
 * - an admin can't remove their own admin role
 */

session_start();
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/PVDatabase.php";
require_once __DIR__ . "/../includes/permissions.php";

// only logged in admins can use this page
if (!isset($_SESSION['person_id']) || !isAdmin($_SESSION['person_id'])) {
    header('Location: projects.php');
    exit;
}

$me = (int)$_SESSION['person_id'];

function esc($value){
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// handle the make admin / remove admin buttons
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $personId = (int)($_POST['person_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // which role each button sets
    $newRoles = ['make_admin' => 'admin', 'make_student' => 'student'];

    if ($personId <= 0 || !isset($newRoles[$action])) {
        header('Location: admin_users.php?error=invalid');
        exit;
    }

    // don't let an admin remove their own admin role
    if ($personId === $me && $action === 'make_student') {
        header('Location: admin_users.php?error=self');
        exit;
    }

    try {
        PVDatabase::executeSQL(
            "UPDATE person SET role = ? WHERE person_id = ?",
            [$newRoles[$action], $personId]
        );
    } catch (PDOException $e) {
        error_log("Role change failed: " . $e->getMessage());
        header('Location: admin_users.php?error=db');
        exit;       
    }

    // redirect after saving, so refreshing the page doesn't send the form again
    header('Location: admin_users.php?updated=' . ($action === 'make_admin' ? 'admin' : 'student'));
    exit;
}

// every user: admins first, then by name
$people = PVDatabase::getDataFromSQL(
    "SELECT person_id, first_name, last_name, email_address, role
    FROM person
    ORDER BY (role = 'admin') DESC, last_name, first_name"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Vault | Manage Users</title>
    <link rel="stylesheet" href="style.css?v=3">
</head>

<body class="projects-page">
    <?php include 'navbar.php'; ?>

    <main class="about">
        <h1>Manage Users</h1>
        <p class="note">Give other users admin access, or change an admin back to a student.</p>

        <?php if (($_GET['updated'] ?? '') === 'admin'): ?>
            <div class="message success">User is now an admin.</div>
        <?php elseif (($_GET['updated'] ?? '') === 'student'): ?>
            <div class="message success">User is now a student.</div>
        <?php elseif (($_GET['error'] ?? '') === 'self'): ?>
            <div class="message error">You can't remove your own admin role.</div>
        <?php elseif (($_GET['error'] ?? '') === 'db'): ?>
            <div class="message error">Could not save. Please try again later.</div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="message error">Something was wrong with that request.</div>
        <?php endif; ?>

        <div class="search-sort">
            <label for="searchBar">Search:</label>
            <input type="text" id="searchBar" placeholder="Search by name or email...">
        </div>

        <section class="about-card">
            <?php foreach ($people as $p):
                $name = trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''));
                $isAdminRow = ($p['role'] === 'admin');
                $searchText = strtolower($name . ' ' . $p['email_address']);
            ?>
                <div class="user-row" data-search="<?= esc($searchText) ?>">
                    <div>
                        <strong><?= esc($name ?: 'No name') ?></strong>
                        <?php if ((int)$p['person_id'] === $me): ?> (you)<?php endif; ?>
                        <br>
                        <span class="note"><?= esc($p['email_address']) ?> · <?= esc($p['role']) ?></span>
                    </div>

                    <?php if (!$isAdminRow): ?>
                        <form method="post" onsubmit="return confirm('Make this user an admin?');">
                            <input type="hidden" name="person_id" value="<?= (int)$p['person_id'] ?>">
                            <input type="hidden" name="action" value="make_admin">
                            <button type="submit" class="btn">Make admin</button>
                        </form>
                    <?php elseif ((int)$p['person_id'] !== $me): ?>
                        <form method="post" onsubmit="return confirm('Remove admin access from this user?');">
                            <input type="hidden" name="person_id" value="<?= (int)$p['person_id'] ?>">
                            <input type="hidden" name="action" value="make_student">
                            <button type="submit" class="btn btn-danger">Remove admin</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <p id="noResults" class="note" style="display:none">No users found.</p>
        </section>
    </main>

    <script>
        window.addEventListener('load', init);

        function init() {
            document.getElementById("searchBar").addEventListener('input', updateSearch);
        }

        // hide users whose name/email doesn't contain what was typed
        function updateSearch() {
            const query = document.getElementById("searchBar").value.toLowerCase().trim();
            let shown = 0;

            document.querySelectorAll(".user-row").forEach(row => {
                const match = row.dataset.search.includes(query);
                row.style.display = match ? "" : "none";
                if (match) shown++;
            });
            document.getElementById("noResults").style.display = (shown === 0) ? "" : "none";
        }
    </script>
</body>
</html>

