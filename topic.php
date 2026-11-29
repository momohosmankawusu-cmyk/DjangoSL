<?php
/**
 * topic.php – Discussion Topic Thread & Replies
 * Displays individual forum topic and allows members to reply.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin();

$topicId = (int) ($_GET['id'] ?? 0);
if ($topicId <= 0) {
    header('Location: community.php');
    exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];

$successMsg = getFlash('success');
$errorMsg   = getFlash('error');

// Increment views
$db->prepare('UPDATE forum_topics SET views = views + 1 WHERE id = ?')->execute([$topicId]);

// Fetch topic details
$stmtTopic = $db->prepare('SELECT t.*, u.full_name, u.username, u.role, u.avatar
                           FROM forum_topics t
                           JOIN users u ON t.user_id = u.id
                           WHERE t.id = ?');
$stmtTopic->execute([$topicId]);
$topic = $stmtTopic->fetch();

if (!$topic) {
    flashMessage('error', 'Discussion topic not found.');
    header('Location: community.php');
    exit;
}

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_reply'])) {
    $content = trim(htmlspecialchars($_POST['reply_content'] ?? ''));
    if (empty($content)) {
        flashMessage('error', 'Reply content cannot be empty.');
    } else {
        $stmtReply = $db->prepare('INSERT INTO forum_replies (topic_id, user_id, content) VALUES (?, ?, ?)');
        $stmtReply->execute([$topicId, $userId, $content]);
        flashMessage('success', 'Your reply has been posted!');
        header('Location: topic.php?id=' . $topicId . '#replies');
        exit;
    }
}

// Fetch all replies
$stmtReplies = $db->prepare('SELECT r.*, u.full_name, u.username, u.role, u.avatar
                             FROM forum_replies r
                             JOIN users u ON r.user_id = u.id
                             WHERE r.topic_id = ?
                             ORDER BY r.created_at ASC');
$stmtReplies->execute([$topicId]);
$replies = $stmtReplies->fetchAll();

$pageTitle = htmlspecialchars($topic['title']) . ' – Community Forum';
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
    <div class="dashboard-wrap" style="max-width: 900px;">

        <div style="margin-bottom: 20px;">
            <a href="community.php" class="btn btn-outline" style="width: auto; padding: 8px 16px; font-size: 13px;">
                ← Back to All Discussions
            </a>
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

        <!-- Original Post Card -->
        <article class="card" style="margin-bottom: 28px; border-left: 4px solid #e91e8c;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
                <span class="badge" style="background: rgba(233,30,140,0.15); border: 1px solid #e91e8c; color: #f472b6;">
                    <?= htmlspecialchars($topic['category']) ?>
                </span>
                <span style="font-size: 13px; color: #94a3b8;">
                    Posted on <?= date('F d, Y \a\t g:i A', strtotime($topic['created_at'])) ?>
                </span>
            </div>

            <h1 style="font-size: 24px; line-height: 1.3; margin-bottom: 16px; color: #fff;">
                <?= htmlspecialchars($topic['title']) ?>
            </h1>

            <div style="font-size: 15px; color: #e2e8f0; line-height: 1.7; margin-bottom: 24px; white-space: pre-wrap;">
                <?= htmlspecialchars($topic['content']) ?>
            </div>

            <!-- Author signature -->
            <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.08); font-size: 13px; color: #c4b5d8;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 50%; background: #6d28d9; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #fff;">
                        <?= strtoupper(mb_substr($topic['full_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <strong style="color: #fff;"><?= htmlspecialchars($topic['full_name']) ?></strong> (@<?= htmlspecialchars($topic['username']) ?>)
                        <span class="badge" style="margin-left: 6px; font-size: 10px;"><?= strtoupper(htmlspecialchars($topic['role'])) ?></span>
                    </div>
                </div>
                <div>
                    <span>👁️ <?= $topic['views'] ?> views</span> &bull; <span>💬 <?= count($replies) ?> replies</span>
                </div>
            </div>
        </article>

        <!-- Replies Section -->
        <section id="replies" style="margin-bottom: 32px;">
            <h2 style="font-size: 20px; margin-bottom: 18px; color: #fff;">
                💬 Replies & Discussion (<?= count($replies) ?>)
            </h2>

            <?php if (empty($replies)): ?>
                <div class="card" style="text-align: center; padding: 32px; color: #c4b5d8;">
                    No replies yet. Be the first to share your thoughts or provide an answer!
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php foreach ($replies as $r): ?>
                        <div class="card" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 32px; height: 32px; border-radius: 50%; background: <?= $r['role'] === 'mentor' ? '#8b5cf6' : '#ec4899' ?>; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #fff; font-size: 13px;">
                                        <?= strtoupper(mb_substr($r['full_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong style="color: #fff; font-size: 14px;"><?= htmlspecialchars($r['full_name']) ?></strong>
                                        <?php if ($r['role'] === 'mentor'): ?>
                                            <span class="badge" style="background: rgba(167,139,250,0.2); border: 1px solid #a78bfa; color: #c4b5fd; font-size: 10px;">Mentor</span>
                                        <?php elseif ($r['role'] === 'admin'): ?>
                                            <span class="badge" style="background: rgba(245,158,11,0.2); border: 1px solid #f59e0b; color: #fbbf24; font-size: 10px;">Lead</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span style="font-size: 12px; color: #94a3b8;">
                                    <?= date('M d, Y \a\t g:i A', strtotime($r['created_at'])) ?>
                                </span>
                            </div>

                            <div style="font-size: 14px; color: #e2e8f0; line-height: 1.6; white-space: pre-wrap;">
                                <?= htmlspecialchars($r['content']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Post a Reply Form -->
        <section class="card">
            <h3 style="font-size: 18px; margin-bottom: 14px; color: #fff;">
                ✍️ Post a Reply
            </h3>
            <form action="topic.php?id=<?= $topicId ?>" method="POST">
                <input type="hidden" name="post_reply" value="1">
                <div class="form-group">
                    <textarea name="reply_content" rows="4" class="custom-textarea" placeholder="Write a constructive, encouraging response..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: auto; padding: 10px 28px;">
                    Send Reply
                </button>
            </form>
        </section>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
