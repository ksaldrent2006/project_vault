<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Vault | Teams</title>
    <link rel="stylesheet" href="style.css?v=3">
</head>
<body class="projects-page">
    <?php include 'navbar.php'; ?>

    <main class="about">
        <h1>About Project Vault</h1>

        <!-- the project -->
        <section class="about-card">
            <h2>The Project</h2>
            <p>
                Project Vault is a database system for the <strong>Elizabethtown College School of Engineering and Computer Science</strong>
                that stores and organizes student project ideas. Students can browse available projects, understand their requirements, and pick
                up where previous teams left off.
            </p>
            <ul>
                <li>Create a centralized database for storing and organizing project ideas.</li>
                <li>Let students browse, search and filter projects by name, team, or department.</li>
                <li>Keep a history of progress updates so new teams can see where previous work was left off.</li>
                <li>Give credit to everyone who worked on a project, including past students without accounts.</li>
                <li>Control who can change a project: only its team (or an admin) can edit.</li>
            </ul>
        </section>
        <br>

        <!-- the team -->
        <section class="about-card">
            <h2>Our Team</h2>

            <img class="team-photo" src="images/team_pv.jpg" alt="Katia Daly and Kathy Saldana Renteria">

            <div class="team-member">
                <h2>Katia Daly</h3>
                <div class="team-links">
                    <a class="btn" href="https://github.com/katiadaly" target="_blank" rel="noopener">GitHub</a>
                    <a class="btn" href="https://www.linkedin.com/in/katia-daly/" target="_blank" rel="noopener">LinkedIn</a>
                </div>
            </div>
            <div class="team-member">
                <h2>Kathy Saldana Renteria</h3>
                <div class="team-links">
                    <a class="btn" href="https://github.com/ksaldrent2006" target="_blank" rel="noopener">GitHub</a>
                    <a class="btn" href="https://www.linkedin.com/in/kathy-saldana-renteria-5681ba351/" target="_blank" rel="noopener">LinkedIn</a>
                </div>
            </div>
            <p>Built for our Software Engineering class at Elizabethtown College.</p>
        </section>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>