<?php
/**
 * dashboard.php – Interactive Member Dashboard
 * Displays personalized metrics, training progress, enrolled events, and quick community access.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin(); // Guard: must be authenticated

$pageTitle = 'Member Dashboard – DjangoSpark ';
$userId    = $_SESSION['user_id'];
$db        = getDB();

// Fetch fresh user data
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$initial  = strtoupper(mb_substr($user['full_name'], 0, 1));
$joinDate = date('d F Y', strtotime($user['created_at']));
$memberDays = (int) max(1, round((time() - strtotime($user['created_at'])) / 86400));

// 1. Training Progress Query
$totalResources = (int) $db->query('SELECT COUNT(*) FROM resources')->fetchColumn();
$stmtProg = $db->prepare('SELECT r.*, p.completed_at FROM user_progress p JOIN resources r ON p.resource_id = r.id WHERE p.user_id = ? ORDER BY p.completed_at DESC');
$stmtProg->execute([$userId]);
$completedResources = $stmtProg->fetchAll();
$completedCount = count($completedResources);
$progressPercent = $totalResources > 0 ? round(($completedCount / $totalResources) * 100) : 0;

// 2. Upcoming Enrolled Events
$stmtEvents = $db->prepare("SELECT e.*, r.registered_at FROM event_registrations r JOIN events e ON r.event_id = e.id WHERE r.user_id = ? AND r.status = 'registered' ORDER BY e.event_date ASC");
$stmtEvents->execute([$userId]);
$myEvents = $stmtEvents->fetchAll();

// 3. Mentorship Status
$stmtMentor = $db->prepare('SELECT m.*, u.full_name AS mentor_name FROM mentorship_requests m JOIN users u ON m.mentor_id = u.id WHERE m.member_id = ? ORDER BY m.created_at DESC LIMIT 3');
$stmtMentor->execute([$userId]);
$myMentorships = $stmtMentor->fetchAll();

// 4. Recent Community Topics
$recentTopics = $db->query('SELECT t.*, u.full_name, (SELECT COUNT(*) FROM forum_replies r WHERE r.topic_id = t.id) AS reply_count FROM forum_topics t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC LIMIT 4')->fetchAll();

// 5. User's Submitted Projects
$stmtMyProjects = $db->prepare('SELECT COUNT(*) FROM projects WHERE created_by = ?');
$stmtMyProjects->execute([$userId]);
$myProjectCount = (int)$stmtMyProjects->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <meta name="description" content="Your personal Django Girls Sierra Leone member dashboard.">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require_once 'partials/header.php'; ?>

<main class="page-container">
    <div class="dashboard-wrap">

        <!-- Welcome Banner -->
        <section class="welcome-banner" aria-labelledby="welcome-heading">
            <div class="avatar-circle" aria-hidden="true" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
                <?php if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])): ?>
                    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <?= htmlspecialchars($initial) ?>
                <?php endif; ?>
            </div>
            <div class="welcome-text">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h1 id="welcome-heading" style="margin: 0;">
                        Hello, <?= htmlspecialchars($user['full_name']) ?>! 👋
                    </h1>
                    <span class="badge" style="background: rgba(233,30,140,0.25); border: 1px solid #e91e8c; color: #f472b6; font-size: 11px;">
                        <?= strtoupper(htmlspecialchars($user['role'])) ?>
                    </span>
                </div>
                <p style="margin-top: 6px;">
                    Welcome to your personal <strong>DjangoSpark SL</strong> learning & community portal. Explore workshops, track your coding journey, and collaborate! 🚀
                </p>
                <?php if (!empty($user['interests'])): ?>
                    <div style="margin-top: 8px; font-size: 13px; color: #c4b5d8;">
                        🎯 <strong>Focus Areas:</strong> <?= htmlspecialchars($user['interests']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Stats Grid -->
        <section class="stats-grid" aria-label="Account statistics">
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-label">Events Enrolled</div>
                <div class="stat-value"><?= count($myEvents) ?></div>
                <div style="font-size: 12px; color: #c4b5d8; margin-top: 4px;">Upcoming Workshops</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📖</div>
                <div class="stat-label">Modules Completed</div>
                <div class="stat-value"><?= $completedCount ?> / <?= $totalResources ?></div>
                <div style="font-size: 12px; color: #c4b5d8; margin-top: 4px;"><?= $progressPercent ?>% Complete</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🤝</div>
                <div class="stat-label">Mentorship Requests</div>
                <div class="stat-value"><?= count($myMentorships) ?></div>
                <div style="font-size: 12px; color: #c4b5d8; margin-top: 4px;">Active Guidance</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🌟</div>
                <div class="stat-label">Membership Status</div>
                <div class="stat-value"><span class="badge" style="background: rgba(16,185,129,0.2); color: #34d399;">Active</span></div>
                <div style="font-size: 12px; color: #c4b5d8; margin-top: 4px;"><?= $memberDays ?> days in community</div>
            </div>

            <div class="stat-card" style="border-top: 3px solid #8b5cf6;">
                <div class="stat-icon">💻</div>
                <div class="stat-label">Showcase Projects</div>
                <div class="stat-value"><?= $myProjectCount ?></div>
                <div style="font-size: 12px; margin-top: 4px;"><a href="projects.php" style="color: #f472b6; text-decoration: none; font-weight: 600;">View Showcase →</a></div>
            </div>
        </section>

        <!-- Training Progress Interactive Bar -->
        <section class="card" style="margin-bottom: 32px; background: linear-gradient(135deg, rgba(233,30,140,0.1), rgba(109,40,217,0.15)); border: 1px solid rgba(233,30,140,0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h2 style="font-size: 18px; margin-bottom: 4px; color: #fff;">📊 My Training & Learning Curriculum Progress</h2>
                    <p style="font-size: 14px; color: #c4b5d8;">
                        Complete hands-on tutorials on Python, Django, and modern web engineering to level up your skills.
                    </p>
                </div>
                <a href="resources.php" class="btn btn-primary" style="width: auto; padding: 8px 18px; font-size: 13px;">
                    Explore All Resources →
                </a>
            </div>

            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="flex-grow: 1; height: 14px; background: rgba(255,255,255,0.08); border-radius: 20px; overflow: hidden;">
                    <div style="width: <?= $progressPercent ?>%; height: 100%; background: linear-gradient(90deg, #e91e8c, #8b5cf6); border-radius: 20px;"></div>
                </div>
                <span style="font-weight: 700; color: #f472b6; font-size: 16px; min-width: 45px; text-align: right;"><?= $progressPercent ?>%</span>
            </div>
        </section>

        <!-- Two Column Content Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-bottom: 32px;">

            <!-- Left: My Upcoming Events -->
            <section class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <h2 style="font-size: 18px; color: #fff;">🗓️ My Enrolled Events (<?= count($myEvents) ?>)</h2>
                    <a href="events.php" style="color: #f472b6; font-size: 13px; text-decoration: none;">View All →</a>
                </div>

                <?php if (empty($myEvents)): ?>
                    <div style="text-align: center; padding: 24px; color: #c4b5d8;">
                        <p style="font-size: 28px; margin-bottom: 8px;">🎫</p>
                        <p style="margin-bottom: 12px;">You haven't registered for any upcoming events yet.</p>
                        <a href="events.php" class="btn btn-outline" style="width: auto; padding: 6px 16px; font-size: 12px;">Register for a Workshop</a>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($myEvents as $ev): ?>
                            <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 10px; padding: 14px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                                    <strong style="color: #fff; font-size: 15px;"><?= htmlspecialchars($ev['title']) ?></strong>
                                    <span class="badge" style="background: rgba(16,185,129,0.2); color: #34d399; font-size: 10px;">Enrolled</span>
                                </div>
                                <div style="font-size: 13px; color: #f472b6; margin-bottom: 4px;">
                                    📅 <?= date('M d, Y @ H:i', strtotime($ev['event_date'])) ?>
                                </div>
                                <div style="font-size: 12px; color: #94a3b8;">
                                    📍 <?= htmlspecialchars($ev['location']) ?> &bull; Speaker: <?= htmlspecialchars($ev['speaker']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Right: Mentorship & Guidance -->
            <section class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <h2 style="font-size: 18px; color: #fff;">🤝 Mentorship Guidance</h2>
                    <a href="mentorship.php" style="color: #f472b6; font-size: 13px; text-decoration: none;">Mentorship Hub →</a>
                </div>

                <?php if (empty($myMentorships)): ?>
                    <div style="text-align: center; padding: 24px; color: #c4b5d8;">
                        <p style="font-size: 28px; margin-bottom: 8px;">👩‍🏫</p>
                        <p style="margin-bottom: 12px;">Connect 1-on-1 with an experienced developer for code reviews and guidance.</p>
                        <a href="mentorship.php" class="btn btn-outline" style="width: auto; padding: 6px 16px; font-size: 12px;">Find a Mentor</a>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($myMentorships as $req): ?>
                            <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 10px; padding: 14px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                                    <strong style="color: #fff; font-size: 14px;"><?= htmlspecialchars($req['topic']) ?></strong>
                                    <span class="badge" style="
                                        font-size: 10px;
                                        background: <?= $req['status'] === 'accepted' ? 'rgba(16,185,129,0.2)' : ($req['status'] === 'pending' ? 'rgba(245,158,11,0.2)' : 'rgba(239,68,68,0.2)') ?>;
                                        color: <?= $req['status'] === 'accepted' ? '#34d399' : ($req['status'] === 'pending' ? '#fbbf24' : '#f87171') ?>;
                                    ">
                                        <?= ucfirst(htmlspecialchars($req['status'])) ?>
                                    </span>
                                </div>
                                <div style="font-size: 12px; color: #c4b5d8;">
                                    Mentor: <strong><?= htmlspecialchars($req['mentor_name']) ?></strong> &bull; Requested on <?= date('M d, Y', strtotime($req['created_at'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

        </div>

        <!-- Community Forum Highlights -->
        <section class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h2 style="font-size: 18px; color: #fff;">💬 Active Community Discussions</h2>
                <a href="community.php" style="color: #f472b6; font-size: 13px; text-decoration: none;">Join Forum →</a>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;">
                <?php foreach ($recentTopics as $top): ?>
                    <a href="topic.php?id=<?= $top['id'] ?>" style="text-decoration: none; color: inherit;">
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); border-radius: 10px; padding: 14px; height: 100%; display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <span class="badge" style="font-size: 10px; margin-bottom: 8px;"><?= htmlspecialchars($top['category']) ?></span>
                                <h3 style="font-size: 14px; color: #fff; margin-bottom: 6px; line-height: 1.4;">
                                    <?= htmlspecialchars($top['title']) ?>
                                </h3>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: #94a3b8; margin-top: 10px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.04);">
                                <span>By <?= htmlspecialchars($top['full_name']) ?></span>
                                <span>💬 <?= $top['reply_count'] ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
