<?php
/**
 * admin.php – Administrative Panel & Analytics Dashboard
 * Allows administrators to manage users, events, learning content, and view reports.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireAdmin(); // Enforce admin-only access

$pageTitle = 'Administrative Control Panel – DjangoSpark SL';
$db        = getDB();

$successMsg = getFlash('success');
$errorMsg   = getFlash('error');

// ── Handle Admin Actions ───────────────────────────────────────────────────

// 1. Change User Role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user_role'])) {
    $targetUserId = (int) ($_POST['user_id'] ?? 0);
    $newRole      = $_POST['role'] ?? 'member';

    if ($targetUserId > 0 && in_array($newRole, ['member', 'mentor', 'admin'])) {
        // Prevent admin from removing their own admin status accidentally
        if ($targetUserId === (int)$_SESSION['user_id'] && $newRole !== 'admin') {
            flashMessage('error', 'You cannot demote yourself from the admin role.');
        } else {
            $stmt = $db->prepare('UPDATE users SET role = ? WHERE id = ?');
            $stmt->execute([$newRole, $targetUserId]);
            flashMessage('success', 'User role updated successfully.');
        }
    }
    header('Location: admin.php#tab-users');
    exit;
}

// 2. Delete User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $targetUserId = (int) ($_POST['user_id'] ?? 0);
    if ($targetUserId === (int)$_SESSION['user_id']) {
        flashMessage('error', 'You cannot delete your own admin account.');
    } elseif ($targetUserId > 0) {
        $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$targetUserId]);
        flashMessage('success', 'User deleted from system.');
    }
    header('Location: admin.php#tab-users');
    exit;
}

// 3. Create New Event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    $title       = trim(htmlspecialchars($_POST['title'] ?? ''));
    $description = trim(htmlspecialchars($_POST['description'] ?? ''));
    $category    = $_POST['category'] ?? 'Workshop';
    $event_date  = $_POST['event_date'] ?? '';
    $location    = trim(htmlspecialchars($_POST['location'] ?? ''));
    $speaker     = trim(htmlspecialchars($_POST['speaker'] ?? ''));
    $capacity    = (int) ($_POST['capacity'] ?? 50);

    if (empty($title) || empty($event_date) || empty($location)) {
        flashMessage('error', 'Please fill in all required event details.');
    } else {
        $stmt = $db->prepare('INSERT INTO events (title, description, category, event_date, location, speaker, capacity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $description, $category, $event_date, $location, $speaker, $capacity, $_SESSION['user_id']]);
        flashMessage('success', 'New event created successfully!');
    }
    header('Location: admin.php#tab-events');
    exit;
}

// 4. Delete Event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    $eventId = (int) ($_POST['event_id'] ?? 0);
    if ($eventId > 0) {
        $stmt = $db->prepare('DELETE FROM events WHERE id = ?');
        $stmt->execute([$eventId]);
        flashMessage('success', 'Event removed.');
    }
    header('Location: admin.php#tab-events');
    exit;
}

// 5. Create Learning Resource
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_resource'])) {
    $title         = trim(htmlspecialchars($_POST['title'] ?? ''));
    $description   = trim(htmlspecialchars($_POST['description'] ?? ''));
    $category      = $_POST['category'] ?? 'Python Basics';
    $resource_type = $_POST['resource_type'] ?? 'Tutorial';
    $link_url      = trim($_POST['link_url'] ?? '');
    $difficulty    = $_POST['difficulty'] ?? 'Beginner';

    if (empty($title) || empty($link_url)) {
        flashMessage('error', 'Title and link URL are required.');
    } else {
        $stmt = $db->prepare('INSERT INTO resources (title, description, category, resource_type, link_url, difficulty) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $description, $category, $resource_type, $link_url, $difficulty]);
        flashMessage('success', 'New learning resource added!');
    }
    header('Location: admin.php#tab-resources');
    exit;
}

// 6. Delete Resource
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_resource'])) {
    $resId = (int) ($_POST['resource_id'] ?? 0);
    if ($resId > 0) {
        $stmt = $db->prepare('DELETE FROM resources WHERE id = ?');
        $stmt->execute([$resId]);
        flashMessage('success', 'Resource removed.');
    }
    header('Location: admin.php#tab-resources');
    exit;
}

// 7. Delete Showcase Project (Admin Action)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project_admin'])) {
    $projId = (int) ($_POST['project_id'] ?? 0);
    if ($projId > 0) {
        $stmt = $db->prepare('DELETE FROM projects WHERE id = ?');
        $stmt->execute([$projId]);
        flashMessage('success', 'Project removed from showcase.');
    }
    header('Location: admin.php#tab-projects');
    exit;
}

// ── Analytics & Metric Queries ──────────────────────────────────────────────
$totalUsers       = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalMembers     = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
$totalMentors     = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'mentor'")->fetchColumn();
$totalAdmins      = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

$totalEvents      = (int) $db->query('SELECT COUNT(*) FROM events')->fetchColumn();
$totalRSVPs       = (int) $db->query("SELECT COUNT(*) FROM event_registrations WHERE status = 'registered'")->fetchColumn();

$totalResources   = (int) $db->query('SELECT COUNT(*) FROM resources')->fetchColumn();
$totalCompletions = (int) $db->query('SELECT COUNT(*) FROM user_progress')->fetchColumn();

$totalTopics      = (int) $db->query('SELECT COUNT(*) FROM forum_topics')->fetchColumn();
$totalReplies     = (int) $db->query('SELECT COUNT(*) FROM forum_replies')->fetchColumn();
$totalMentorships = (int) $db->query('SELECT COUNT(*) FROM mentorship_requests')->fetchColumn();
$totalProjects    = (int) $db->query('SELECT COUNT(*) FROM projects')->fetchColumn();

// Fetch Data for Tables
$usersList = $db->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
$eventsList = $db->query("SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'registered') as attendees FROM events e ORDER BY e.event_date ASC")->fetchAll();
$resourcesList = $db->query('SELECT r.*, (SELECT COUNT(*) FROM user_progress p WHERE p.resource_id = r.id) as completion_count FROM resources r ORDER BY r.id DESC')->fetchAll();
$projectsList = $db->query('SELECT p.*, u.full_name, u.username FROM projects p LEFT JOIN users u ON p.created_by = u.id ORDER BY p.id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .admin-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .admin-nav a {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            background: rgba(255,255,255,0.05);
            color: #cbd5e1;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .admin-nav a.active, .admin-nav a:hover {
            background: #e91e8c;
            color: #fff;
            border-color: #e91e8c;
        }
        @media print {
            .site-header, .site-footer, .admin-nav, form, .btn, .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
                color: #000 !important;
            }
            .card {
                background: #fff !important;
                color: #000 !important;
                border: 1px solid #ccc !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<?php require_once 'partials/header.php'; ?>

<main class="page-container">
    <div class="dashboard-wrap">

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1>Administrative Control & Analytics 🛡️</h1>
                <p style="color: #c4b5d8;">System management, user administration, event operations, and engagement analytics</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <button onclick="window.print()" class="btn btn-outline" style="width: auto; padding: 10px 18px; font-size: 13px;">
                    🖨️ Print Analytics Report
                </button>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success" role="alert">
                <span>✓</span>
                <span><?= htmlspecialchars($successMsg) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-error" role="alert">
                <span>⚠️</span>
                <span><?= htmlspecialchars($errorMsg) ?></span>
            </div>
        <?php endif; ?>

        <!-- Key Metrics & Analytics Grid -->
        <section class="stats-grid" aria-label="System Metrics" style="margin-bottom: 32px;">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-label">Total Users</div>
                <div class="stat-value"><?= $totalUsers ?></div>
                <div style="font-size: 11px; color: #c4b5d8; margin-top: 4px;">
                    <?= $totalMembers ?> Students &bull; <?= $totalMentors ?> Mentors &bull; <?= $totalAdmins ?> Admins
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🎟️</div>
                <div class="stat-label">Event Registrations</div>
                <div class="stat-value"><?= $totalRSVPs ?></div>
                <div style="font-size: 11px; color: #c4b5d8; margin-top: 4px;">
                    Across <?= $totalEvents ?> organized workshops
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div class="stat-label">Tutorial Completions</div>
                <div class="stat-value"><?= $totalCompletions ?></div>
                <div style="font-size: 11px; color: #c4b5d8; margin-top: 4px;">
                    From <?= $totalResources ?> curated learning guides
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💬</div>
                <div class="stat-label">Forum Engagement</div>
                <div class="stat-value"><?= $totalTopics + $totalReplies ?></div>
                <div style="font-size: 11px; color: #c4b5d8; margin-top: 4px;">
                    <?= $totalTopics ?> Topics &bull; <?= $totalReplies ?> Replies
                </div>
            </div>
        </section>

        <!-- Quick Tabs Navigation -->
        <div class="admin-nav no-print">
            <a href="#tab-users" class="active">👥 User Management (<?= $totalUsers ?>)</a>
            <a href="#tab-events">📅 Events & Workshops (<?= $totalEvents ?>)</a>
            <a href="#tab-resources">📚 Learning Resources (<?= $totalResources ?>)</a>
            <a href="#tab-projects">💻 Showcase Projects (<?= $totalProjects ?>)</a>
            <a href="#tab-report">📊 Printable Engagement Report</a>
        </div>

        <!-- 1. USER MANAGEMENT -->
        <section id="tab-users" class="card" style="margin-bottom: 36px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 8px;">
                <h2 style="font-size: 18px; color: #fff;">👥 User Accounts & Roles</h2>
                <span style="font-size: 13px; color: #c4b5d8;">Manage permissions and member access</span>
            </div>

            <div style="overflow-x: auto;">
                <table class="custom-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); text-align: left; color: #c4b5d8;">
                            <th style="padding: 10px;">User</th>
                            <th style="padding: 10px;">Email</th>
                            <th style="padding: 10px;">Role</th>
                            <th style="padding: 10px;">Joined</th>
                            <th style="padding: 10px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usersList as $u): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td style="padding: 10px;">
                                    <strong style="color: #fff;"><?= htmlspecialchars($u['full_name']) ?></strong><br>
                                    <span style="color: #94a3b8; font-size: 12px;">@<?= htmlspecialchars($u['username']) ?></span>
                                </td>
                                <td style="padding: 10px; color: #cbd5e1;"><?= htmlspecialchars($u['email']) ?></td>
                                <td style="padding: 10px;">
                                    <form action="admin.php" method="POST" style="display: flex; gap: 6px; align-items: center;">
                                        <input type="hidden" name="update_user_role" value="1">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <select name="role" class="custom-select" style="padding: 4px 8px; font-size: 12px; width: auto;" onchange="this.form.submit()">
                                            <option value="member" <?= $u['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                                            <option value="mentor" <?= $u['role'] === 'mentor' ? 'selected' : '' ?>>Mentor</option>
                                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                    </form>
                                </td>
                                <td style="padding: 10px; color: #94a3b8;"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                <td style="padding: 10px; text-align: right;">
                                    <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                        <form action="admin.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this user? All their registrations and records will be deleted.');" style="margin: 0; display: inline;">
                                            <input type="hidden" name="delete_user" value="1">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn btn-outline" style="border-color: #ef4444; color: #f87171; padding: 4px 10px; font-size: 12px; width: auto;">
                                                Delete
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: #f472b6;">Current User</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 2. EVENT MANAGEMENT -->
        <section id="tab-events" class="card" style="margin-bottom: 36px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 8px;">
                <h2 style="font-size: 18px; color: #fff;">📅 Event & Workshop Management</h2>
            </div>

            <!-- Create Event Form -->
            <div style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(233,30,140,0.3); border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; margin-bottom: 14px; color: #f472b6;">+ Add New Event or Workshop</h3>
                <form action="admin.php" method="POST">
                    <input type="hidden" name="create_event" value="1">
                    <div class="form-row" style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label>Event Title *</label>
                            <input type="text" name="title" class="custom-input" placeholder="e.g. Django Full Stack Workshop" required>
                        </div>
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" class="custom-select" required>
                                <option value="Workshop">Workshop</option>
                                <option value="Training">Training</option>
                                <option value="Bootcamp">Bootcamp</option>
                                <option value="Webinar">Webinar</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label>Date & Time *</label>
                            <input type="datetime-local" name="event_date" class="custom-input" required>
                        </div>
                        <div class="form-group">
                            <label>Venue / Location *</label>
                            <input type="text" name="location" class="custom-input" placeholder="e.g. Limkokwing Tech Lab / Zoom" required>
                        </div>
                        <div class="form-group">
                            <label>Speaker / Instructor *</label>
                            <input type="text" name="speaker" class="custom-input" placeholder="e.g. Aminata Sesay" required>
                        </div>
                    </div>

                    <div class="form-row" style="display: grid; grid-template-columns: 3fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label>Description</label>
                            <input type="text" name="description" class="custom-input" placeholder="Brief overview of agenda and learning outcomes" required>
                        </div>
                        <div class="form-group">
                            <label>Max Capacity</label>
                            <input type="number" name="capacity" class="custom-input" value="50" min="1">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: auto; padding: 10px 24px;">Publish Event</button>
                </form>
            </div>

            <!-- Existing Events List -->
            <div style="overflow-x: auto;">
                <table class="custom-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); text-align: left; color: #c4b5d8;">
                            <th style="padding: 10px;">Event Title</th>
                            <th style="padding: 10px;">Date</th>
                            <th style="padding: 10px;">Category</th>
                            <th style="padding: 10px;">Speaker</th>
                            <th style="padding: 10px;">Registrations</th>
                            <th style="padding: 10px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eventsList as $ev): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td style="padding: 10px; color: #fff; font-weight: 600;"><?= htmlspecialchars($ev['title']) ?></td>
                                <td style="padding: 10px; color: #cbd5e1;"><?= date('M d, Y @ H:i', strtotime($ev['event_date'])) ?></td>
                                <td style="padding: 10px;"><span class="badge"><?= htmlspecialchars($ev['category']) ?></span></td>
                                <td style="padding: 10px; color: #cbd5e1;"><?= htmlspecialchars($ev['speaker']) ?></td>
                                <td style="padding: 10px;">
                                    <strong style="color: #f472b6;"><?= $ev['attendees'] ?></strong> / <?= $ev['capacity'] ?>
                                </td>
                                <td style="padding: 10px; text-align: right;">
                                    <form action="admin.php" method="POST" onsubmit="return confirm('Delete this event?');" style="margin: 0; display: inline;">
                                        <input type="hidden" name="delete_event" value="1">
                                        <input type="hidden" name="event_id" value="<?= $ev['id'] ?>">
                                        <button type="submit" class="btn btn-outline" style="border-color: #ef4444; color: #f87171; padding: 4px 10px; font-size: 12px; width: auto;">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 3. LEARNING RESOURCE MANAGEMENT -->
        <section id="tab-resources" class="card" style="margin-bottom: 36px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 8px;">
                <h2 style="font-size: 18px; color: #fff;">📚 Learning Material & Tutorial Management</h2>
            </div>

            <!-- Add Resource Form -->
            <div style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(167,139,250,0.3); border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; margin-bottom: 14px; color: #c4b5fd;">+ Add New Learning Resource</h3>
                <form action="admin.php" method="POST">
                    <input type="hidden" name="create_resource" value="1">
                    <div class="form-row" style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label>Resource Title *</label>
                            <input type="text" name="title" class="custom-input" placeholder="e.g. Django Form Validation Handbook" required>
                        </div>
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" class="custom-select" required>
                                <option value="Python Basics">Python Basics</option>
                                <option value="Django Framework">Django Framework</option>
                                <option value="Frontend & UI">Frontend & UI</option>
                                <option value="DevOps & Git">DevOps & Git</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Difficulty</label>
                            <select name="difficulty" class="custom-select">
                                <option value="Beginner">Beginner</option>
                                <option value="Intermediate">Intermediate</option>
                                <option value="Advanced">Advanced</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 2fr; gap: 16px;">
                        <div class="form-group">
                            <label>Type</label>
                            <select name="resource_type" class="custom-select">
                                <option value="Tutorial">Tutorial</option>
                                <option value="Video Guide">Video Guide</option>
                                <option value="Cheatsheet">Cheatsheet</option>
                                <option value="Project">Project</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Resource URL Link *</label>
                            <input type="url" name="link_url" class="custom-input" placeholder="https://..." required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="2" class="custom-textarea" placeholder="Summary of what the learner will gain" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: auto; padding: 10px 24px;">Publish Resource</button>
                </form>
            </div>

            <!-- Existing Resources Table -->
            <div style="overflow-x: auto;">
                <table class="custom-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); text-align: left; color: #c4b5d8;">
                            <th style="padding: 10px;">Title</th>
                            <th style="padding: 10px;">Category</th>
                            <th style="padding: 10px;">Type</th>
                            <th style="padding: 10px;">Difficulty</th>
                            <th style="padding: 10px;">Completions</th>
                            <th style="padding: 10px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resourcesList as $res): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td style="padding: 10px; color: #fff; font-weight: 600;">
                                    <a href="<?= htmlspecialchars($res['link_url']) ?>" target="_blank" style="color: #fff; text-decoration: none;">
                                        <?= htmlspecialchars($res['title']) ?> ↗
                                    </a>
                                </td>
                                <td style="padding: 10px; color: #cbd5e1;"><?= htmlspecialchars($res['category']) ?></td>
                                <td style="padding: 10px; color: #cbd5e1;"><?= htmlspecialchars($res['resource_type']) ?></td>
                                <td style="padding: 10px;"><span class="badge"><?= htmlspecialchars($res['difficulty']) ?></span></td>
                                <td style="padding: 10px; color: #10b981; font-weight: 600;"><?= $res['completion_count'] ?> completed</td>
                                <td style="padding: 10px; text-align: right;">
                                    <form action="admin.php" method="POST" onsubmit="return confirm('Delete this resource?');" style="margin: 0; display: inline;">
                                        <input type="hidden" name="delete_resource" value="1">
                                        <input type="hidden" name="resource_id" value="<?= $res['id'] ?>">
                                        <button type="submit" class="btn btn-outline" style="border-color: #ef4444; color: #f87171; padding: 4px 10px; font-size: 12px; width: auto;">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 4. SHOWCASE PROJECTS MANAGEMENT -->
        <section id="tab-projects" class="card" style="margin-bottom: 36px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 8px;">
                <h2 style="font-size: 18px; color: #fff;">💻 Community Showcase & Portfolio Management</h2>
                <a href="projects.php" target="_blank" class="btn btn-outline" style="width: auto; padding: 6px 14px; font-size: 12px;">
                    View Live Showcase ↗
                </a>
            </div>

            <div style="overflow-x: auto;">
                <table class="custom-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); text-align: left; color: #c4b5d8;">
                            <th style="padding: 10px;">Project Title</th>
                            <th style="padding: 10px;">Category</th>
                            <th style="padding: 10px;">Status</th>
                            <th style="padding: 10px;">Author</th>
                            <th style="padding: 10px;">Repository</th>
                            <th style="padding: 10px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projectsList as $proj): ?>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td style="padding: 10px;">
                                    <strong style="color: #fff;"><?= htmlspecialchars($proj['title']) ?></strong>
                                </td>
                                <td style="padding: 10px;">
                                    <span class="badge" style="background: rgba(233,30,140,0.15); color: #f472b6;">
                                        <?= htmlspecialchars($proj['category']) ?>
                                    </span>
                                </td>
                                <td style="padding: 10px;">
                                    <span style="font-size: 12px; color: <?= $proj['status'] === 'active' ? '#34d399' : '#c084fc' ?>; font-weight: 600;">
                                        ● <?= ucfirst(htmlspecialchars($proj['status'])) ?>
                                    </span>
                                </td>
                                <td style="padding: 10px; color: #cbd5e1;">
                                    <?= htmlspecialchars($proj['full_name'] ?: $proj['username'] ?: 'Member') ?>
                                </td>
                                <td style="padding: 10px;">
                                    <?php if (!empty($proj['repo_url'])): ?>
                                        <a href="<?= htmlspecialchars($proj['repo_url']) ?>" target="_blank" style="color: #a78bfa; text-decoration: none; font-size: 12px;">GitHub ↗</a>
                                    <?php else: ?>
                                        <span style="color: #64748b; font-size: 12px;">None</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 10px; text-align: right;">
                                    <form action="admin.php" method="POST" style="display: inline;" onsubmit="return confirm('Remove this project from the showcase?');">
                                        <input type="hidden" name="delete_project_admin" value="1">
                                        <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
                                        <button type="submit" class="btn btn-outline" style="border-color: #ef4444; color: #f87171; padding: 4px 10px; font-size: 12px; width: auto;">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 5. PRINTABLE REPORT SUMMARY -->
        <section id="tab-report" class="card" style="border-top: 4px solid #f59e0b;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div>
                    <h2 style="font-size: 18px; color: #fff;">📊 Official Engagement & Participation Report</h2>
                    <p style="font-size: 13px; color: #c4b5d8;">Generated for Limkokwing University ICT Semester 05 Assessment</p>
                </div>
                <button onclick="window.print()" class="btn btn-primary no-print" style="width: auto; padding: 8px 18px; font-size: 13px;">
                    Print / Export PDF
                </button>
            </div>

            <div style="background: rgba(0,0,0,0.25); border-radius: 10px; padding: 20px; font-size: 14px; line-height: 1.8;">
                <p><strong>Organization:</strong> Django Girls Sierra Leone Community Chapter</p>
                <p><strong>Lead Administrator:</strong> Osman Kawusu Momoh (ID: 905004351, BSEM 05)</p>
                <p><strong>Total Community Members Enrolled:</strong> <?= $totalUsers ?> accounts (<?= $totalMembers ?> active learners, <?= $totalMentors ?> tech mentors)</p>
                <p><strong>Workshop Participation:</strong> <?= $totalRSVPs ?> total registrations across <?= $totalEvents ?> organized events</p>
                <p><strong>Curriculum Progress:</strong> <?= $totalCompletions ?> modules finished across <?= $totalResources ?> resources</p>
                <p><strong>Showcase Portfolios:</strong> <?= $totalProjects ?> member & learning projects published in the community showcase</p>
                <p><strong>Peer Collaboration:</strong> <?= $totalTopics ?> forum threads with <?= $totalReplies ?> responses and <?= $totalMentorships ?> mentorship pairings</p>
                <p style="margin-top: 12px; font-size: 12px; color: #94a3b8;">Report generated on <?= date('Y-m-d H:i:s') ?> UTC.</p>
            </div>
        </section>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
