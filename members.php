<?php
/**
 * members.php – Team & Community Member Directory
 * Displays member profiles with photo/avatar, roles, bio, and skills.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin();

$pageTitle = 'Community Members – DjangoSpark SL';
$db        = getDB();

$filterRole = $_GET['role'] ?? 'all';

$sql = "SELECT id, username, full_name, role, avatar, bio, interests, created_at FROM users";
$params = [];

if (in_array($filterRole, ['mentor', 'member', 'admin'])) {
    $sql .= " WHERE role = ?";
    $params[] = $filterRole;
}

$sql .= " ORDER BY CASE WHEN role = 'admin' THEN 1 WHEN role = 'mentor' THEN 2 ELSE 3 END, created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();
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
                <h1>Community & Team Profiles 👥</h1>
                <p style="color: #c4b5d8;">Connect with inspiring students, developers, and mentors in Sierra Leone</p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="members.php?role=all" class="btn <?= $filterRole === 'all' ? 'btn-primary' : 'btn-outline' ?>" style="width: auto; padding: 8px 18px; font-size: 13px;">All (<?= count($members) ?>)</a>
                <a href="members.php?role=mentor" class="btn <?= $filterRole === 'mentor' ? 'btn-primary' : 'btn-outline' ?>" style="width: auto; padding: 8px 18px; font-size: 13px;">Mentors</a>
                <a href="members.php?role=member" class="btn <?= $filterRole === 'member' ? 'btn-primary' : 'btn-outline' ?>" style="width: auto; padding: 8px 18px; font-size: 13px;">Students / Members</a>
            </div>
        </div>

        <!-- Members Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px;">
            <?php foreach ($members as $m): ?>
                <?php 
                    $initial = strtoupper(mb_substr($m['full_name'], 0, 1));
                    $isCurrentUser = ($m['id'] == $_SESSION['user_id']);
                ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; text-align: center; border: 1px solid rgba(255,255,255,0.08); transition: transform 0.2s ease, border-color 0.2s ease;">
                    <div>
                        <!-- Avatar -->
                        <div style="margin: 0 auto 16px; width: 90px; height: 90px; border-radius: 50%; overflow: hidden; border: 3px solid <?= $m['role'] === 'mentor' ? '#a78bfa' : ($m['role'] === 'admin' ? '#f59e0b' : '#e91e8c') ?>; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #e91e8c, #6d28d9);">
                            <?php if (!empty($m['avatar']) && file_exists(__DIR__ . '/' . $m['avatar'])): ?>
                                <img src="<?= htmlspecialchars($m['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <span style="font-size: 34px; font-weight: 700; color: #fff;"><?= $initial ?></span>
                            <?php endif; ?>
                        </div>

                        <h3 style="font-size: 18px; margin-bottom: 4px;"><?= htmlspecialchars($m['full_name']) ?></h3>
                        <p style="color: #c4b5d8; font-size: 13px; margin-bottom: 12px;">@<?= htmlspecialchars($m['username']) ?></p>

                        <div style="margin-bottom: 14px;">
                            <?php if ($m['role'] === 'admin'): ?>
                                <span class="badge" style="background: rgba(245,158,11,0.2); border: 1px solid #f59e0b; color: #fbbf24;">🛡️ Community Lead</span>
                            <?php elseif ($m['role'] === 'mentor'): ?>
                                <span class="badge" style="background: rgba(167,139,250,0.2); border: 1px solid #a78bfa; color: #c4b5fd;">👩‍🏫 Tech Mentor</span>
                            <?php else: ?>
                                <span class="badge" style="background: rgba(233,30,140,0.2); border: 1px solid #e91e8c; color: #f472b6;">👩‍💻 Member</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($m['bio'])): ?>
                            <p style="font-size: 13px; color: #e2e8f0; line-height: 1.5; margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($m['bio']) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($m['interests'])): ?>
                            <div style="margin-top: 10px; font-size: 12px; color: #a78bfa; background: rgba(167,139,250,0.1); padding: 6px 12px; border-radius: 8px;">
                                💡 <strong>Interests:</strong> <?= htmlspecialchars($m['interests']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top: 20px; padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.06);">
                        <?php if ($isCurrentUser): ?>
                            <a href="profile.php" class="btn btn-outline" style="padding: 8px 16px; font-size: 13px;">Edit My Profile</a>
                        <?php elseif ($m['role'] === 'mentor'): ?>
                            <a href="mentorship.php?mentor_id=<?= $m['id'] ?>" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">🤝 Request Mentorship</a>
                        <?php else: ?>
                            <span style="font-size: 12px; color: #94a3b8;">Active Learner</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
