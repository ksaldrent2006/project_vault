<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

    session_start();
    require_once __DIR__ . "/../includes/config.php";
    require_once __DIR__ . "/../includes/PVDatabase.php";
    require_once __DIR__ . "/../includes/permissions.php";

    // only loggined in users can use this page
    if (!isset($_SESSION['person_id'])) {
        header('Location: login.php');
        exit;
    }

    $me = $_SESSION['person_id'];
    $message = '';

    function esc($value){
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }

    $projects = PVDatabase::getDataFromSQL(
        //make sure to add a project title column, I feel like we need that here
        "SELECT project_id, department, project_status, project_description, team_id, repo_link, project_name
        FROM projects"
    );
    $teams = PVDatabase::getDataFromSql(
        "SELECT start_date, end_date, advisor, team_name, team_id
        FROM team;"
    );

    $meId = (int)$me;
    $isAdmin = isAdmin($meId); // admins can manage every project

    if ($isAdmin) {
        $teams = PVDatabase::getDataFromSQL(
            "SELECT team_id, team_name FROM team ORDER BY team_name"
        );
    } else {
        $teams = PVDatabase::getDataFromSQL(
            "SELECT t.team_id, t.team_name
            FROM team t
            JOIN team_member tm ON tm.team_id = t.team_id
            WHERE tm.member_id = ?
            ORDER BY t.team_name",
            [$meId]
        );
    }

    $projectInfo = PVDatabase::getDataFromSQL(
        /*
        "SELECT p.project_id, p.department, p.project_status, p.project_description, p.project_requirements, p.team_id, p.repo_link, p.project_name, t.start_date, t.end_date, t.advisor, t.team_name
        FROM projects p
        LEFT JOIN team t ON t.team_id = p.team_id"
        */
        /*
        "SELECT p.project_id, p.department, p.project_status, p.project_description, p.project_requirements, p.team_id, p.repo_link, p.project_name, t.start_date, t.end_date, t.advisor, t.team_name,
        (tm.member_id IS NOT NULL) AS is_member
        FROM projects p
        LEFT JOIN team t ON t.team_id = p.team_id
        LEFT JOIN team_member tm ON tm.team_id = p.team_id AND tm.member_id = $meId"
        */
        "SELECT p.project_id, p.department, p.project_status, p.project_description, p.project_requirements, p.team_id, p.repo_link, p.project_name, pr.project_start_date AS start_date, pr.project_end_date AS end_date, t.advisor, t.team_name,
        (tm.member_id IS NOT NULL) AS is_member,
        (SELECT GROUP_CONCAT(CONCAT(pe.first_name, ' ', pe.last_name) SEPARATOR ', ')
            FROM team_member tm2
            JOIN person pe ON pe.person_id = tm2.member_id
            WHERE tm2.team_id = p.team_id) AS member_names,
        (SELECT GROUP_CONCAT(c.contributor_name ORDER BY c.contributor_id SEPARATOR ', ')
            FROM project_contributor c
            WHERE c.project_id = p.project_id) AS contributor_names
        FROM projects p
        LEFT JOIN progress pr ON pr.progress_id = (
            SELECT MIN(progress_id) FROM progress WHERE project_id = p.project_id
        )
        LEFT JOIN team t ON t.team_id = p.team_id
        LEFT JOIN team_member tm ON tm.team_id = p.team_id AND tm.member_id = $meId"
    );

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Project Vault | Projects</title>
        <link rel="stylesheet" href="style.css?v=4">
    </head>
    <body class="projects-page">
        <?php include 'navbar.php'; ?>
        <h1>Projects</h1>
            <div class="search-sort">
                <label for="searchBar">Search:</label>
                <input type="text" id="searchBar" placeholder="Search projects...">
                <label for="deptSort">Sort by Department</label>
                <select id="deptSort">  
                    <option value="all" selected>All Departments</option>
                    <option value="computer science">Computer Science</option>
                    <option value="engineering">Engineering</option>
                </select>
                <!-- maybe add a sort by start date and end date feature -->
                <button type="button" class="addProject btn">Add Project</button>
            </div>
            <?php if(empty($projects)): ?>
                <p>No projects found.</p>
            <?php endif; ?>
            <dialog id="addForm" class="form-dialog">
                <h3>Add Project</h3>
                <!-- this will need to be connected to where our post methods are stored -->
                <form action="projectadd.php" method="POST">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="projectId" id="projectId" value="">
                    <label for="projectName">Project Name:</label>
                    <input type="text" id="projectName" name="projectName" required>
                    <label for="allTeams">Team:</label>
                        <?php if (empty($teams)): ?>
                            <p class="note">You're not on any teams yet. <a href="teams.php">Create a team</a> first.</p>
                        <?php endif; ?>
                        <select id="allTeams" name="teamId" required> 
                            <option value="">Select a team</option>
                            <!-- <option value="0">No team</option> -->
                            <?php foreach ($teams as $t): ?>
                                <option value="<?= (int)$t['team_id'] ?>"><?= esc($t['team_name'])?></option>
                            <?php endforeach; ?>
                        </select>
                    <label for="projectDescription">Project Description:</label>
                    <input type="text" id="projectDescription" name="projectDescription">
                    <label for="projectReqs">Project Requirements:</label>
                    <input type="text" id="projectReqs" name="projectReqs">
                    <label for="projectStatus">Status: </label>
                        <select id="projectStatus" name="projectStatus" required>
                            <option value="not started" selected> Not Started </option>  
                            <option value="in progress">In Progress</option>
                            <option value="completed">Completed</option>
                            <option value="discontinued">Discontinued</option>
                        </select>
                    <label for="startDate">Start Date:</label>
                    <input type="date" id="startDate" name="startDate">
                    <label for="endDate">End Date:</label>
                    <input type="date" id="endDate" name="endDate">
                    <label for="depts">Department:</label>
                        <select id="depts" name="department">
                            <option value=""> No Department Selected </option>  
                            <option value="Computer Science">Computer Science</option>
                            <option value="Engineering">Engineering</option>
                        </select>
                    <label for="repoLink">Repository Link:</label>
                    <input type="text" id="repoLink" name="repoLink">
                    <label for="contributors">Contributors (comma separated):</label>
                    <input type="text" id="contributors" name="contributors" placeholder="John Smith, Ana Rodriguez">
                    <div class="actions">
                        <button type="button" id="closeBtn">Close</button>
                        <button type="submit" id="submitBtn">Add Project</button>
                    </div>
                </form>
            </dialog>
            <dialog id="requestForm" class="form-dialog">
                <h3>Request Project</h3>
                <p id="requestProjectName" class="note"></p>
                <form action="requests.php" method="POST">
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="projectId" id="requestProjectId" value="">
                    <label for="requestDescription">Why do you want this project?</label>
                    <input type="text" id="requestDescription" name="requestDescription">
                    <div class="actions">
                        <button type="button" id="requestCloseBtn">Cancel</button>
                        <button type="submit" id="requestSubmitBtn">Send Request</button>
                    </div>
                </form>
            </dialog>
            <?php if (isset($_GET['added'])): ?>
                <p class="note">Project successfully added.</p>
            <?php elseif (isset($_GET['updated'])): ?>
                <p class="note">Project successfully updated.</p>
            <?php elseif (isset($_GET['deleted'])): ?>
                <p class="note">Project successfully deleted.</p>
            <?php elseif (($_GET['error'] ?? '') == 'invalid'): ?>
                <p class="note">Please double check your inputs and try again. </p>
            <?php elseif (($_GET['error'] ?? '') === 'db'): ?>
                <p class="note">Could not save project. Please try again later. </p>
            <?php elseif (($_GET['error'] ?? '') === 'forbidden'): ?>
                <p class="note">Only members of this project's team (or an admin) can edit or delete it.</p>
            <?php endif; ?>

            <div class="projects">
                <?php foreach ($projectInfo as $p): 
                    // on the team OR an admin can edit/delete
                    $isMember = !empty($p['is_member']) || $isAdmin;
                    $searchText = strtolower(
                        ($p['project_name'] ?? '') . ' ' .
                        ($p['team_name'] ?? ' ') . ' ' .
                        ($p['member_names'] ?? '') . ' ' .
                        ($p['contributor_names'] ?? ''));
                ?>
                    <div class="card project-card" data-search="<?= esc($searchText) ?>" data-dept="<?= esc(mb_strtolower($p['department'] ?? '')) ?>">
                        <div class="project-title">
                            <div class="project-header">
                                <h3>
                                    <?= !empty($p['project_name']) ? esc($p['project_name']) : 'No Title Given' ?>
                                    <span>(<?= esc($p['department']) ?>)</span>
                                </h3>
                            <?php if ($isMember): ?> 
                            <div class="project-actions">
                                <button type="button" class="edit_project btn" data-project="<?= esc(json_encode($p)) ?>">Edit project</button>
                                    <form action="projectadd.php" method="POST" class="inline-form" onsubmit="return confirm('Delete this project? This action cannot be undone.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="projectId" value="<?= (int)$p['project_id'] ?>">
                                        <button type="submit" class="delete_project btn btn-danger">Delete project</button>
                                </form>
                            </div>
                            <?php endif; ?>
                            </div>
                            <p>Project Status: <?= esc($p['project_status']) ?></p>  
                        </div>
                        <div class="project-details">
                        <p>Project Description: <?= esc($p['project_description']) ?></p> 
                        <p>Team: <?= esc($p['team_name']) ?></p>
                        <!--
                        <p>Team Members: <?= esc($p['member_names'] ?: 'None listed') ?></p>
                        -->
                        <p>Contributors: <?= esc($p['contributor_names'] ?: 'None listed') ?></p>
                        <span>Start Date: <?= esc($p['start_date']) ?></span>
                        <br>
                        <span>End Date: <?= esc($p['end_date']) ?></span>
                    </div>
                    <div class="project-links">
                        <p>Repo Link:
                        <?php if(!empty($p['repo_link'])): ?>
                            <a href="<?= esc($p['repo_link']) ?>" target="_blank" rel="noopener">Repository</a>
                        <?php else: ?>
                            <span>No repository link given.</span>
                        <?php endif; ?>
                        </p>
                        <div class="project-buttons">
                            <a class="proj_docs btn" href="progress.php?project_id=<?= (int)$p['project_id'] ?>">See project documentation</a>
                            <?php if (!$isMember): ?>
                            <button class="proj_req btn" type="button" data-project-id="<?= (int)$p['project_id'] ?>" data-project-name="<?= esc($p['project_name'] ?? '') ?>">Request project</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
            <?php include 'footer.php'; ?>
            <script> 
                window.addEventListener('load', init);

                function init(){
                    // document.querySelectorAll(".project-header").forEach(t => {
                    //     t.addEventListener('click', openDetails);
                    // });

                    let searchBar = document.getElementById("searchBar");
                    let sort = document.getElementById("deptSort");

                    searchBar.addEventListener('input', updateSearch);
                    sort.addEventListener('change', updateSearch);

                    const popup = document.getElementById("addForm");
                    const form = popup.querySelector("form");
                    const dialogTitle = popup.querySelector("h3");
                    const submitBtn = document.getElementById("submitBtn");

                    document.querySelector(".addProject").addEventListener('click', () => {
                        form.reset();
                        document.getElementById("formAction").value = "add";
                        document.getElementById("projectId").value = "";
                        dialogTitle.textContent = "Add Project";
                        submitBtn.textContent = "Add Project";
                        popup.showModal();
                    });

                    document.querySelectorAll(".edit_project").forEach(btn => {
                        btn.addEventListener('click', e => {
                            const p = JSON.parse(btn.dataset.project);
                            
                            form.reset();
                            document.getElementById("formAction").value= "edit";
                            document.getElementById("projectId").value = p.project_id;
                            document.getElementById("projectName").value = p.project_name ?? "";
                            document.getElementById("allTeams").value = p.team_id ?? "";
                            document.getElementById("projectDescription").value = p.project_description ?? "";
                            document.getElementById("projectReqs").value = p.project_requirements ?? "";

                            // clean up the saved status so "In Progress or "in-progress" still match
                            const status = (p.project_status ?? "").toLowerCase().trim().replace(/[-_]/g, " ");
                            const allowed = ["not started", "in progress", "completed", "discontinued"];
                            document.getElementById("projectStatus").value = allowed.includes(status) ? status : "not started";

                            document.getElementById("startDate").value = p.start_date ?? "";
                            document.getElementById("endDate").value = p.end_date ?? "";
                            document.getElementById("depts").value = p.department ?? "";
                            document.getElementById("repoLink").value = p.repo_link ?? "";
                            document.getElementById("contributors").value = p.contributor_names ?? "";

                            dialogTitle.textContent = "Edit Project";
                            submitBtn.textContent = "Save Changes";
                            popup.showModal();
                        });
                    });
                    // const addBtn = document.querySelector(".addProject")
                    // addBtn.addEventListener('click', () => {
                    //     popup.showModal();
                    // });
                    // const closeBtn = document.getElementById("closeBtn");
                    // closeBtn.addEventListener('click', () => {
                    //     popup.close();
                    // });
                    //const submitBtn = document.getElementById(".submitBtn");
                    //submitBtn.addEventListener('click', addProject);
                    document.getElementById("closeBtn").addEventListener('click', () => popup.close());

                    const reqPopup = document.getElementById("requestForm");

                    document.querySelectorAll(".proj_req").forEach(btn => {
                        btn.addEventListener('click', () => {
                            reqPopup.querySelector("form").reset();
                            document.getElementById("requestProjectId").value = btn.dataset.projectId;
                            document.getElementById("requestProjectName").textContent = btn.dataset.projectName;
                            reqPopup.showModal();
                        });
                    });

                    document.getElementById("requestCloseBtn").addEventListener('click', () => reqPopup.close());
                }

                function openDetails(){
                    console.log("This will open up a little progress window");
                }

                function updateSearch(){
                    const query = document.getElementById("searchBar").value.toLowerCase().trim();
                    const dept = document.getElementById("deptSort").value;

                    document.querySelectorAll(".project-card").forEach(card => {
                        const matchSearch = card.dataset.search.includes(query);
                        const matchDept = dept === "all" || card.dataset.dept === dept;
                        card.style.display = (matchSearch) ? "" : "none";
                        card.style.display = (matchSearch && matchDept) ? "" : "none";
                    });
                }

                function addProject(){
                    console.log("Add project");

                    const name = document.getElementById("projectName").textContent;
                    const team = document.getElementById("allTeams").value;
                    const desc = document.getElementById("projectDescription").textContent;
                    const reqs = document.getElementById("projectReqs").textContent;
                    const status = document.getElementById("projectStatus").value;
                    const depts = document.getElementById("depts").value;
                    const repo = document.getElementById("repoLink").textContent;

                    const sql = "INSERT INTO projects (project_description, team_id, project_requirements, project_status, department, repo_link, project_name) VALUES(?,?,?,?,?,?,?);";
                    // // example insert statements
                    // INSERT INTO team (team_id, start_date, end_date, advisor, team_name)
                    // values (3, '2026-10-6', '2026-12-4', 'Professor Reddig', 'Engineering Team Delta');

                    // INSERT INTO projects (project_description, team_id, project_requirements, project_status, department, repo_link, project_id, project_name)
                    // values ('Create a website where users can log in and see all of the projects for the school of ECS', 1, 'see our repo for requirements', 'in progress', 'Computer Science', 'https://github.com/ksaldrent2006/project_vault', 1, 'Project Vault');

                }
            </script>
        </body>
    </html>