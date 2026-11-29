<?php
/**
 * resources.php – Learning Materials, Tutorials & Training Progress Tracker
 * Allows members to access learning modules and track their training progress.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin();

$pageTitle = 'Learning Resources – DjangoSpark SL';
$db        = getDB();
$userId    = $_SESSION['user_id'];

$successMsg = getFlash('success');

// Handle Toggle Resource Progress
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resourceId = (int) ($_POST['resource_id'] ?? 0);
    $action     = $_POST['action'] ?? '';

    if ($resourceId > 0) {
        if ($action === 'complete') {
            $stmt = $db->prepare('INSERT INTO user_progress (user_id, resource_id) VALUES (?, ?) ON CONFLICT (user_id, resource_id) DO NOTHING');
            $stmt->execute([$userId, $resourceId]);
            flashMessage('success', 'Great work! Tutorial marked as completed 🏆');
        } elseif ($action === 'uncomplete') {
            $stmt = $db->prepare('DELETE FROM user_progress WHERE user_id = ? AND resource_id = ?');
            $stmt->execute([$userId, $resourceId]);
            flashMessage('success', 'Resource status reset.');
        }
    }
    header('Location: resources.php');
    exit;
}

// Fetch user's completed resource IDs
$progressStmt = $db->prepare('SELECT resource_id FROM user_progress WHERE user_id = ?');
$progressStmt->execute([$userId]);
$completedResourceIds = $progressStmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch categories & resources
$categoryFilter   = $_GET['cat'] ?? 'all';
$difficultyFilter = $_GET['diff'] ?? 'all';

$sql = "SELECT * FROM resources WHERE 1=1";
$params = [];

if (in_array($categoryFilter, ['Python Basics', 'Django Framework', 'Frontend & UI', 'DevOps & Git'])) {
    $sql .= " AND category = ?";
    $params[] = $categoryFilter;
}
if (in_array($difficultyFilter, ['Beginner', 'Intermediate', 'Advanced'])) {
    $sql .= " AND difficulty = ?";
    $params[] = $difficultyFilter;
}
$sql .= " ORDER BY id ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

// Total resource count
$totalResources = (int) $db->query('SELECT COUNT(*) FROM resources')->fetchColumn();
$userCompletedCount = count($completedResourceIds);
$percentCompleted = $totalResources > 0 ? round(($userCompletedCount / $totalResources) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require_once 'partials/header.php'; ?>

<main class="page-container">
    <div class="dashboard-wrap">

        <div class="page-header" style="margin-bottom: 24px;">
            <h1>Learning Materials & Resources Library 📚</h1>
            <p style="color: #c4b5d8;">Curated tutorials, guides, and projects to take you from beginner to confident web developer</p>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success" role="alert">
                <span>✓</span>
                <span><?= htmlspecialchars($successMsg) ?></span>
            </div>
        <?php endif; ?>

        <!-- Training Progress Card -->
        <div class="card" style="margin-bottom: 28px; background: linear-gradient(135deg, rgba(233,30,140,0.12), rgba(109,40,217,0.15)); border: 1px solid rgba(233,30,140,0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h3 style="font-size: 18px; margin-bottom: 4px;">📈 Your Training Progress</h3>
                    <p style="font-size: 14px; color: #c4b5d8;">You have completed <strong><?= $userCompletedCount ?></strong> of <strong><?= $totalResources ?></strong> core learning modules</p>
                </div>
                <div style="font-size: 24px; font-weight: 800; color: #f472b6;">
                    <?= $percentCompleted ?>%
                </div>
            </div>
            <!-- Progress Bar -->
            <div style="width: 100%; height: 12px; background: rgba(255,255,255,0.08); border-radius: 20px; overflow: hidden;">
                <div style="width: <?= $percentCompleted ?>%; height: 100%; background: linear-gradient(90deg, #e91e8c, #a78bfa); border-radius: 20px; transition: width 0.5s ease;"></div>
            </div>
        </div>

        <!-- Filters -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="resources.php?cat=all" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'all' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">All Topics</a>
                <a href="resources.php?cat=Python Basics" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'Python Basics' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Python Basics</a>
                <a href="resources.php?cat=Django Framework" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'Django Framework' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Django Framework</a>
                <a href="resources.php?cat=Frontend & UI" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'Frontend & UI' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Frontend & UI</a>
                <a href="resources.php?cat=DevOps & Git" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'DevOps & Git' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">DevOps & Git</a>
            </div>
        </div>

        <!-- Resources Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 24px;">
            <?php foreach ($resources as $res): ?>
                <?php $isDone = in_array($res['id'], $completedResourceIds); ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-left: 4px solid <?= $isDone ? '#10b981' : '#a78bfa' ?>;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <span class="badge" style="background: rgba(167,139,250,0.15); border: 1px solid #a78bfa; color: #c4b5fd;">
                                <?= htmlspecialchars($res['category']) ?>
                            </span>
                            <span class="badge" style="background: rgba(255,255,255,0.06); color: #cbd5e1;">
                                <?= htmlspecialchars($res['difficulty']) ?>
                            </span>
                        </div>

                        <h3 style="font-size: 18px; line-height: 1.3; margin-bottom: 10px; color: #fff;">
                            <?= htmlspecialchars($res['title']) ?>
                        </h3>

                        <p style="font-size: 14px; color: #cbd5e1; line-height: 1.6; margin-bottom: 20px;">
                            <?= htmlspecialchars($res['description']) ?>
                        </p>

                        <div style="font-size: 13px; color: #f472b6; margin-bottom: 16px; font-weight: 500;">
                            Format: 📖 <?= htmlspecialchars($res['resource_type']) ?>
                        </div>
                    </div>

                    <div style="padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.08); display: flex; gap: 10px; align-items: center; justify-content: space-between;">
                        <a href="<?= htmlspecialchars($res['link_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="width: auto; padding: 8px 16px; font-size: 13px;">
                            Open Resource ↗
                        </a>

                        <form action="resources.php" method="POST" style="margin: 0;">
                            <input type="hidden" name="resource_id" value="<?= $res['id'] ?>">
                            <?php if ($isDone): ?>
                                <input type="hidden" name="action" value="uncomplete">
                                <button type="submit" class="btn" style="background: rgba(16,185,129,0.2); border: 1px solid #10b981; color: #34d399; padding: 8px 14px; font-size: 13px; width: auto;">
                                    ✓ Completed
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="action" value="complete">
                                <button type="submit" class="btn btn-primary" style="padding: 8px 14px; font-size: 13px; width: auto;">
                                    Mark as Done
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
