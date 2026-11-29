<?php
/**
 * community.php – Discussion Board & Community Forum
 * Enables members to discuss coding, ask questions, and collaborate.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin();

$pageTitle = 'Community Forum – DjangoSpark SL';
$db        = getDB();
$userId    = $_SESSION['user_id'];

$successMsg = getFlash('success');
$errorMsg   = getFlash('error');

// Handle New Topic Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_topic'])) {
    $title    = trim(htmlspecialchars($_POST['title'] ?? ''));
    $category = trim(htmlspecialchars($_POST['category'] ?? 'General'));
    $content  = trim(htmlspecialchars($_POST['content'] ?? ''));

    if (empty($title) || empty($content)) {
        flashMessage('error', 'Please provide both a topic title and message content.');
    } else {
        $stmt = $db->prepare('INSERT INTO forum_topics (user_id, title, category, content) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $title, $category, $content]);
        $newTopicId = $db->lastInsertId();
        flashMessage('success', 'Discussion topic posted successfully! 🎉');
        header('Location: topic.php?id=' . $newTopicId);
        exit;
    }
}

// Category filter
$catFilter = $_GET['cat'] ?? 'all';

$sql = "SELECT t.*, u.full_name, u.username, u.role, u.avatar,
        (SELECT COUNT(*) FROM forum_replies r WHERE r.topic_id = t.id) AS reply_count
        FROM forum_topics t
        JOIN users u ON t.user_id = u.id";
$params = [];

if (in_array($catFilter, ['General', 'Python & Django', 'Careers & Mentorship', 'Showcase'])) {
    $sql .= " WHERE t.category = ?";
    $params[] = $catFilter;
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$topics = $stmt->fetchAll();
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

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1>Community Forum & Collaboration 💬</h1>
                <p style="color: #c4b5d8;">Ask questions, share projects, and collaborate with developers across Sierra Leone</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <a href="#new-topic-section" class="btn btn-primary" style="width: auto; padding: 10px 20px;">
                    ✍️ Start New Topic
                </a>
                <a href="mentorship.php" class="btn btn-outline" style="width: auto; padding: 10px 20px;">
                    🤝 Mentorship Hub
                </a>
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

        <!-- Category Filter Pills -->
        <div style="display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap;">
            <a href="community.php?cat=all" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $catFilter === 'all' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">All Discussions</a>
            <a href="community.php?cat=General" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $catFilter === 'General' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">General</a>
            <a href="community.php?cat=Python & Django" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $catFilter === 'Python & Django' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Python & Django</a>
            <a href="community.php?cat=Careers & Mentorship" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $catFilter === 'Careers & Mentorship' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Careers & Mentorship</a>
            <a href="community.php?cat=Showcase" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $catFilter === 'Showcase' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Project Showcase</a>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 28px;">

            <!-- Topics List -->
            <div>
                <?php if (empty($topics)): ?>
                    <div class="card" style="text-align: center; padding: 40px;">
                        <p style="font-size: 32px; margin-bottom: 8px;">💭</p>
                        <h3>No topics in this category yet</h3>
                        <p style="color: #c4b5d8; font-size: 14px;">Be the first to start a conversation!</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach ($topics as $t): ?>
                            <?php $initial = strtoupper(mb_substr($t['full_name'], 0, 1)); ?>
                            <a href="topic.php?id=<?= $t['id'] ?>" style="text-decoration: none; color: inherit;">
                                <div class="card" style="border-left: 4px solid #e91e8c; transition: transform 0.2s ease, border-color 0.2s ease; cursor: pointer;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                                        <span class="badge" style="background: rgba(233,30,140,0.15); border: 1px solid #e91e8c; color: #f472b6;">
                                            <?= htmlspecialchars($t['category']) ?>
                                        </span>
                                        <span style="font-size: 12px; color: #94a3b8;">
                                            <?= date('M d, Y', strtotime($t['created_at'])) ?>
                                        </span>
                                    </div>

                                    <h3 style="font-size: 18px; margin-bottom: 8px; line-height: 1.4; color: #fff;">
                                        <?= htmlspecialchars($t['title']) ?>
                                    </h3>

                                    <p style="font-size: 14px; color: #cbd5e1; line-height: 1.5; margin-bottom: 14px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?= htmlspecialchars($t['content']) ?>
                                    </p>

                                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #c4b5d8; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.06);">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <div style="width: 24px; height: 24px; border-radius: 50%; background: #6d28d9; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; color: #fff;">
                                                <?= $initial ?>
                                            </div>
                                            <span><?= htmlspecialchars($t['full_name']) ?></span>
                                            <?php if ($t['role'] === 'mentor'): ?>
                                                <span style="font-size: 11px; color: #c4b5fd;">(Mentor)</span>
                                            <?php endif; ?>
                                        </div>

                                        <div style="display: flex; gap: 14px;">
                                            <span>👁️ <?= $t['views'] ?> views</span>
                                            <span>💬 <?= $t['reply_count'] ?> replies</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Start New Topic Form -->
            <div id="new-topic-section">
                <div class="card" style="position: sticky; top: 100px;">
                    <h3 style="font-size: 18px; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                        <span>✍️</span> Start a Discussion
                    </h3>
                    <p style="font-size: 13px; color: #c4b5d8; margin-bottom: 18px;">
                        Have a question about Python, Django, or your project? Our community of mentors and learners is here to help!
                    </p>

                    <form action="community.php" method="POST">
                        <input type="hidden" name="create_topic" value="1">

                        <div class="form-group">
                            <label for="topic_title">Topic Title</label>
                            <input type="text" id="topic_title" name="title" placeholder="e.g. How do I configure static files in Django?" required class="custom-input">
                        </div>

                        <div class="form-group">
                            <label for="topic_category">Category</label>
                            <select id="topic_category" name="category" class="custom-select" required>
                                <option value="General">General Discussion</option>
                                <option value="Python & Django">Python & Django Q&A</option>
                                <option value="Careers & Mentorship">Careers & Mentorship</option>
                                <option value="Showcase">Project Showcase</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="topic_content">Your Question / Message</label>
                            <textarea id="topic_content" name="content" rows="5" class="custom-textarea" placeholder="Explain your question or idea clearly..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            🚀 Post Discussion
                        </button>
                    </form>
                </div>
            </div>

        </div>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
