<?php
/**
 * projects.php – Member & Learning Projects Showcase (Portfolio)
 * Allows community members, students, and mentors to showcase real-world projects,
 * link GitHub repositories, explore live demos, and submit new project showcases.
 */

require_once 'config/session.php';
require_once 'config/database.php';

$pageTitle = 'Member Projects & Portfolio Showcase – DjangoSpark SL';
$db = getDB();

$error = '';
$success = '';

// Handle Project Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    $action = $_POST['action'];

    if ($action === 'create_project') {
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category    = trim($_POST['category'] ?? 'Web Development');
        $repoUrl     = trim($_POST['repo_url'] ?? '');
        $demoUrl     = trim($_POST['demo_url'] ?? '');
        $status      = trim($_POST['status'] ?? 'active');

        if (empty($title) || strlen($title) < 3) {
            $error = 'Project title must be at least 3 characters.';
        } elseif (empty($description) || strlen($description) < 10) {
            $error = 'Please provide a detailed project description (at least 10 characters).';
        } elseif (!empty($repoUrl) && !filter_var($repoUrl, FILTER_VALIDATE_URL)) {
            $error = 'Please enter a valid GitHub or repository URL (starting with http:// or https://).';
        } elseif (!empty($demoUrl) && !filter_var($demoUrl, FILTER_VALIDATE_URL)) {
            $error = 'Please enter a valid live demo URL (starting with http:// or https://).';
        } else {
            $allowedStatus = ['active', 'completed', 'archived'];
            if (!in_array($status, $allowedStatus, true)) {
                $status = 'active';
            }

            try {
                $stmt = $db->prepare('
                    INSERT INTO projects (title, description, category, repo_url, demo_url, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([$title, $description, $category, $repoUrl, $demoUrl, $status, $_SESSION['user_id']]);
                setFlash('success', 'Your project has been successfully published to the community showcase!');
                header('Location: projects.php');
                exit;
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete_project') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        if ($projectId > 0) {
            // Check authorization: author or admin
            $checkStmt = $db->prepare('SELECT created_by FROM projects WHERE id = ?');
            $checkStmt->execute([$projectId]);
            $proj = $checkStmt->fetch();

            if ($proj && ($proj['created_by'] == $_SESSION['user_id'] || isAdmin())) {
                $delStmt = $db->prepare('DELETE FROM projects WHERE id = ?');
                $delStmt->execute([$projectId]);
                setFlash('success', 'Project removed successfully.');
                header('Location: projects.php');
                exit;
            } else {
                $error = 'You do not have permission to delete this project.';
            }
        }
    }
}

// Flash messages
$flashSuccess = getFlash('success');
if ($flashSuccess) {
    $success = $flashSuccess;
}

// Filters & Search
$statusFilter = trim($_GET['status'] ?? 'all');
$catFilter    = trim($_GET['category'] ?? 'all');
$searchQuery  = trim($_GET['q'] ?? '');

$sql = '
    SELECT p.*, u.full_name, u.username, u.role as user_role, u.avatar
    FROM projects p
    LEFT JOIN users u ON p.created_by = u.id
    WHERE 1=1
';
$params = [];

if ($statusFilter !== 'all' && in_array($statusFilter, ['active', 'completed', 'archived'], true)) {
    $sql .= ' AND p.status = ?';
    $params[] = $statusFilter;
}

if ($catFilter !== 'all' && !empty($catFilter)) {
    $sql .= ' AND p.category = ?';
    $params[] = $catFilter;
}

if (!empty($searchQuery)) {
    $sql .= ' AND (p.title LIKE ? OR p.description LIKE ? OR p.category LIKE ?)';
    $term = '%' . $searchQuery . '%';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= ' ORDER BY p.id DESC';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Distinct categories for filter dropdown
$catStmt = $db->query('SELECT DISTINCT category FROM projects ORDER BY category ASC');
$availableCategories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

require_once 'partials/header.php';
?>

<div class="page-container">
    <!-- HERO SECTION -->
    <section class="section" style="padding-top: 20px; text-align: center;">
        <span class="badge" style="background: rgba(233,30,140,0.15); color: #f472b6; border: 1px solid rgba(233,30,140,0.3); padding: 6px 16px; font-size: 13px; text-transform: uppercase; letter-spacing: 1px;">
            🚀 Community Showcase & Portfolio
        </span>
        <h1 style="font-size: 38px; margin: 16px 0 12px; font-weight: 800; background: linear-gradient(135deg, #fff 30%, #f472b6 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
            Member & Learning Projects
        </h1>
        <p style="max-width: 720px; margin: 0 auto 24px; color: #94a3b8; font-size: 16px; line-height: 1.6;">
            Explore real-world software, web applications, and portfolio projects built by Django Girls Sierra Leone students, members, and mentors.
        </p>

        <?php if (isLoggedIn()): ?>
            <button onclick="document.getElementById('projectModal').style.display='flex'" class="btn btn-primary" style="padding: 12px 28px; font-size: 15px; border-radius: 50px; box-shadow: 0 4px 20px rgba(233,30,140,0.4);">
                + Submit Your Project
            </button>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary" style="padding: 12px 28px; font-size: 15px; border-radius: 50px; text-decoration: none;">
                Sign In to Showcase Your Project
            </a>
        <?php endif; ?>
    </section>

    <!-- ALERTS -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-error" style="margin-bottom: 24px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success" style="margin-bottom: 24px;"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- FILTER & SEARCH BAR -->
    <div class="card" style="margin-bottom: 32px; padding: 20px;">
        <form method="GET" action="projects.php" style="display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between;">
            <!-- Status Tabs -->
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <?php
                $statusTabs = [
                    'all'       => 'All Projects',
                    'active'    => 'Active',
                    'completed' => 'Completed',
                    'archived'  => 'Archived'
                ];
                foreach ($statusTabs as $k => $label):
                    $isActive = ($statusFilter === $k);
                ?>
                    <a href="projects.php?status=<?= urlencode($k) ?>&category=<?= urlencode($catFilter) ?>&q=<?= urlencode($searchQuery) ?>"
                       style="padding: 8px 16px; border-radius: 30px; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.2s;
                              background: <?= $isActive ? 'linear-gradient(135deg, #e91e8c, #8b5cf6)' : 'rgba(255,255,255,0.05)' ?>;
                              color: <?= $isActive ? '#ffffff' : '#cbd5e1' ?>;
                              border: 1px solid <?= $isActive ? 'transparent' : 'rgba(255,255,255,0.1)' ?>;">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Search and Category -->
            <div style="display: flex; gap: 12px; flex-wrap: wrap; flex-grow: 1; max-width: 500px; justify-content: flex-end;">
                <select name="category" onchange="this.form.submit()" style="padding: 8px 14px; border-radius: 8px; background: rgba(30,27,75,0.8); border: 1px solid rgba(255,255,255,0.15); color: #fff; font-size: 13px;">
                    <option value="all">All Categories</option>
                    <?php foreach ($availableCategories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div style="position: relative; flex-grow: 1;">
                    <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search projects by title..."
                           style="width: 100%; padding: 8px 14px; border-radius: 8px; background: rgba(30,27,75,0.8); border: 1px solid rgba(255,255,255,0.15); color: #fff; font-size: 13px;">
                </div>

                <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                <button type="submit" class="btn btn-secondary" style="padding: 8px 18px; font-size: 13px; border-radius: 8px;">Filter</button>
                <?php if (!empty($searchQuery) || $catFilter !== 'all' || $statusFilter !== 'all'): ?>
                    <a href="projects.php" class="btn btn-secondary" style="padding: 8px 14px; font-size: 13px; border-radius: 8px; text-decoration: none; color: #94a3b8;">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- PROJECTS GRID -->
    <?php if (empty($projects)): ?>
        <div class="card" style="text-align: center; padding: 60px 20px;">
            <div style="font-size: 48px; margin-bottom: 16px;">📂</div>
            <h3 style="font-size: 20px; color: #fff; margin-bottom: 8px;">No projects found</h3>
            <p style="color: #94a3b8; max-width: 450px; margin: 0 auto 24px; font-size: 14px;">
                No member projects matched your current search filters. Try clearing your filters or be the first to submit a project!
            </p>
            <?php if (isLoggedIn()): ?>
                <button onclick="document.getElementById('projectModal').style.display='flex'" class="btn btn-primary">
                    + Submit a Project
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 24px; margin-bottom: 48px;">
            <?php foreach ($projects as $proj): 
                $statusColors = [
                    'active'    => ['bg' => 'rgba(34,197,94,0.15)', 'color' => '#4ade80', 'border' => 'rgba(34,197,94,0.3)', 'label' => 'Active'],
                    'completed' => ['bg' => 'rgba(139,92,246,0.15)', 'color' => '#c084fc', 'border' => 'rgba(139,92,246,0.3)', 'label' => 'Completed'],
                    'archived'  => ['bg' => 'rgba(148,163,184,0.15)', 'color' => '#94a3b8', 'border' => 'rgba(148,163,184,0.3)', 'label' => 'Archived']
                ];
                $st = $statusColors[$proj['status']] ?? $statusColors['active'];
            ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-radius: 16px; overflow: hidden; position: relative;">
                    <div>
                        <!-- Header Badges -->
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                            <span style="font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 20px; background: rgba(233,30,140,0.15); color: #f472b6; border: 1px solid rgba(233,30,140,0.3);">
                                <?= htmlspecialchars($proj['category']) ?>
                            </span>
                            <span style="font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 20px; background: <?= $st['bg'] ?>; color: <?= $st['color'] ?>; border: 1px solid <?= $st['border'] ?>; text-transform: uppercase;">
                                <?= $st['label'] ?>
                            </span>
                        </div>

                        <!-- Title & Description -->
                        <h3 style="font-size: 20px; font-weight: 700; color: #fff; margin-bottom: 10px; line-height: 1.3;">
                            <?= htmlspecialchars($proj['title']) ?>
                        </h3>
                        <p style="font-size: 14px; color: #cbd5e1; line-height: 1.6; margin-bottom: 20px;">
                            <?= nl2br(htmlspecialchars($proj['description'])) ?>
                        </p>
                    </div>

                    <!-- Footer: Author & Links -->
                    <div style="border-top: 1px solid rgba(255,255,255,0.08); padding-top: 16px; margin-top: 12px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <?php if (!empty($proj['avatar']) && file_exists('uploads/avatars/' . $proj['avatar'])): ?>
                                    <img src="uploads/avatars/<?= htmlspecialchars($proj['avatar']) ?>" alt="Author" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 1.5px solid #e91e8c;">
                                <?php else: ?>
                                    <div style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #e91e8c, #8b5cf6); display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: bold; color: #fff;">
                                        <?= strtoupper(substr($proj['full_name'] ?? $proj['username'] ?? 'U', 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-size: 13px; font-weight: 600; color: #fff;">
                                        <?= htmlspecialchars($proj['full_name'] ?: ($proj['username'] ?? 'Anonymous')) ?>
                                    </div>
                                    <div style="font-size: 11px; color: #94a3b8;">
                                        <?= date('M j, Y', strtotime($proj['created_at'])) ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Delete for Author or Admin -->
                            <?php if (isLoggedIn() && ($proj['created_by'] == $_SESSION['user_id'] || isAdmin())): ?>
                                <form method="POST" action="projects.php" onsubmit="return confirm('Are you sure you want to delete this project?');" style="margin: 0;">
                                    <input type="hidden" name="action" value="delete_project">
                                    <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
                                    <button type="submit" style="background: none; border: none; color: #ef4444; font-size: 13px; cursor: pointer; padding: 4px;" title="Delete Project">
                                        🗑️ Delete
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <!-- Action Buttons -->
                        <div style="display: flex; gap: 10px;">
                            <?php if (!empty($proj['repo_url'])): ?>
                                <a href="<?= htmlspecialchars($proj['repo_url']) ?>" target="_blank" rel="noopener noreferrer"
                                   class="btn btn-secondary" style="flex: 1; text-align: center; text-decoration: none; font-size: 13px; padding: 8px 12px; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                    <span>🐙</span> Repository
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($proj['demo_url'])): ?>
                                <a href="<?= htmlspecialchars($proj['demo_url']) ?>" target="_blank" rel="noopener noreferrer"
                                   class="btn btn-primary" style="flex: 1; text-align: center; text-decoration: none; font-size: 13px; padding: 8px 12px; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                    <span>🌐</span> Live Demo
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- SUBMIT PROJECT MODAL -->
<?php if (isLoggedIn()): ?>
<div id="projectModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); backdrop-filter: blur(8px); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="card" style="max-width: 580px; width: 100%; max-height: 90vh; overflow-y: auto; position: relative; border-radius: 20px; border: 1px solid rgba(233,30,140,0.3);">
        <button onclick="document.getElementById('projectModal').style.display='none'" style="position: absolute; top: 16px; right: 16px; background: none; border: none; font-size: 22px; color: #94a3b8; cursor: pointer;">
            &times;
        </button>

        <h2 style="font-size: 24px; font-weight: 700; color: #fff; margin-bottom: 6px;">Submit Your Project</h2>
        <p style="font-size: 14px; color: #94a3b8; margin-bottom: 24px;">Share your code and live website with the Django Girls Sierra Leone community.</p>

        <form method="POST" action="projects.php">
            <input type="hidden" name="action" value="create_project">

            <div class="form-group">
                <label for="p_title">Project Title *</label>
                <input type="text" id="p_title" name="title" required placeholder="e.g. Female Tech Talent Job Board" class="form-control">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label for="p_category">Category *</label>
                    <select id="p_category" name="category" required class="form-control">
                        <option value="HTML/CSS">HTML/CSS</option>
                        <option value="Python / Django" selected>Python / Django</option>
                        <option value="PHP & SQL">PHP & SQL</option>
                        <option value="JavaScript / Frontend">JavaScript / Frontend</option>
                        <option value="Full Stack">Full Stack</option>
                        <option value="Mobile / Other">Mobile / Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="p_status">Project Status *</label>
                    <select id="p_status" name="status" required class="form-control">
                        <option value="active" selected>Active / In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="p_repo">GitHub / Repository URL</label>
                <input type="url" id="p_repo" name="repo_url" placeholder="https://github.com/username/project-name" class="form-control">
            </div>

            <div class="form-group">
                <label for="p_demo">Live Demo / Website URL</label>
                <input type="url" id="p_demo" name="demo_url" placeholder="https://myproject.onrender.com" class="form-control">
            </div>

            <div class="form-group">
                <label for="p_desc">Project Description *</label>
                <textarea id="p_desc" name="description" rows="4" required placeholder="What does your project do? What tools or packages did you use?" class="form-control"></textarea>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" onclick="document.getElementById('projectModal').style.display='none'" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    Publish Project
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once 'partials/footer.php'; ?>
