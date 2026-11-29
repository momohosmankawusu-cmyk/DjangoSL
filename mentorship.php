<?php
/**
 * mentorship.php – Mentorship Connections & Requests System
 * Connects aspiring learners with experienced developers and mentors.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin();

$pageTitle = 'Mentorship Connections – DjangoSpark SL';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$userRole  = $_SESSION['role'] ?? 'member';

$successMsg = getFlash('success');
$errorMsg   = getFlash('error');

// Handle Mentorship Request Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $mentorId = (int) ($_POST['mentor_id'] ?? 0);
    $topic    = trim(htmlspecialchars($_POST['topic'] ?? ''));
    $message  = trim(htmlspecialchars($_POST['message'] ?? ''));

    if ($mentorId <= 0 || empty($topic) || empty($message)) {
        flashMessage('error', 'Please select a mentor and provide the subject and details of your request.');
    } elseif ($mentorId === $userId) {
        flashMessage('error', 'You cannot request mentorship from yourself.');
    } else {
        $stmtReq = $db->prepare("INSERT INTO mentorship_requests (member_id, mentor_id, topic, message, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmtReq->execute([$userId, $mentorId, $topic, $message]);
        flashMessage('success', 'Your mentorship request has been submitted! The mentor will review it shortly.');
        header('Location: mentorship.php');
        exit;
    }
}

// Handle Mentor Status Update (Accept / Decline / Complete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if ($requestId > 0 && in_array($newStatus, ['accepted', 'declined', 'completed'])) {
        // Ensure only the assigned mentor or admin can update
        $stmtUpdate = $db->prepare('UPDATE mentorship_requests SET status = ? WHERE id = ? AND (mentor_id = ? OR ? = "admin")');
        $stmtUpdate->execute([$newStatus, $requestId, $userId, $userRole]);
        flashMessage('success', 'Mentorship request status updated to ' . ucfirst($newStatus) . '.');
        header('Location: mentorship.php');
        exit;
    }
}

// Fetch available mentors
$mentors = $db->query("SELECT id, full_name, username, role, avatar, bio, interests FROM users WHERE role IN ('mentor', 'admin') AND id != {$userId}")->fetchAll();

// Fetch Member's outgoing requests
$stmtMyRequests = $db->prepare("SELECT r.*, u.full_name AS mentor_name, u.email AS mentor_email
                                FROM mentorship_requests r
                                JOIN users u ON r.mentor_id = u.id
                                WHERE r.member_id = ?
                                ORDER BY r.created_at DESC");
$stmtMyRequests->execute([$userId]);
$myRequests = $stmtMyRequests->fetchAll();

// Fetch Incoming requests (if user is mentor or admin)
$incomingRequests = [];
if (isMentor()) {
    $stmtIncoming = $db->prepare("SELECT r.*, u.full_name AS member_name, u.email AS member_email, u.username AS member_username
                                  FROM mentorship_requests r
                                  JOIN users u ON r.member_id = u.id
                                  WHERE r.mentor_id = ? OR ? = 'admin'
                                  ORDER BY r.created_at DESC");
    $stmtIncoming->execute([$userId, $userRole]);
    $incomingRequests = $stmtIncoming->fetchAll();
}

$preselectedMentorId = (int) ($_GET['mentor_id'] ?? 0);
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
                <h1>Mentorship Connections & Support 🤝</h1>
                <p style="color: #c4b5d8;">Pair with experienced software engineers for 1-on-1 code reviews, guidance, and career advice</p>
            </div>
            <a href="#request-modal" class="btn btn-primary" style="width: auto; padding: 10px 20px;">
                + Request a Mentor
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

        <!-- Incoming Requests (For Mentors & Admins) -->
        <?php if (isMentor() && !empty($incomingRequests)): ?>
            <section class="card" style="margin-bottom: 32px; border: 1px solid rgba(167,139,250,0.3); background: rgba(167,139,250,0.04);">
                <h2 style="font-size: 20px; margin-bottom: 16px; color: #c4b5fd;">
                    📥 Incoming Mentorship Requests for You (<?= count($incomingRequests) ?>)
                </h2>

                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php foreach ($incomingRequests as $inc): ?>
                        <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 16px;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                                <div>
                                    <strong style="color: #fff; font-size: 16px;"><?= htmlspecialchars($inc['topic']) ?></strong>
                                    <div style="font-size: 13px; color: #c4b5d8; margin-top: 2px;">
                                        From: <strong><?= htmlspecialchars($inc['member_name']) ?></strong> (@<?= htmlspecialchars($inc['member_username']) ?>) &bull; <?= htmlspecialchars($inc['member_email']) ?>
                                    </div>
                                </div>
                                <span class="badge" style="
                                    background: <?= $inc['status'] === 'accepted' ? 'rgba(16,185,129,0.2)' : ($inc['status'] === 'pending' ? 'rgba(245,158,11,0.2)' : 'rgba(239,68,68,0.2)') ?>;
                                    color: <?= $inc['status'] === 'accepted' ? '#34d399' : ($inc['status'] === 'pending' ? '#fbbf24' : '#f87171') ?>;
                                ">
                                    <?= strtoupper(htmlspecialchars($inc['status'])) ?>
                                </span>
                            </div>

                            <p style="font-size: 14px; color: #e2e8f0; line-height: 1.5; margin: 12px 0; background: rgba(0,0,0,0.2); padding: 10px; border-radius: 8px;">
                                <?= htmlspecialchars($inc['message']) ?>
                            </p>

                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #94a3b8; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.06);">
                                <span>Requested on: <?= date('M d, Y', strtotime($inc['created_at'])) ?></span>
                                <div style="display: flex; gap: 8px;">
                                    <?php if ($inc['status'] === 'pending'): ?>
                                        <form action="mentorship.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="request_id" value="<?= $inc['id'] ?>">
                                            <input type="hidden" name="status" value="accepted">
                                            <button type="submit" class="btn" style="background:#10b981; color:#fff; padding:6px 14px; font-size:12px; width:auto;">Accept</button>
                                        </form>
                                        <form action="mentorship.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="request_id" value="<?= $inc['id'] ?>">
                                            <input type="hidden" name="status" value="declined">
                                            <button type="submit" class="btn" style="background:#ef4444; color:#fff; padding:6px 14px; font-size:12px; width:auto;">Decline</button>
                                        </form>
                                    <?php elseif ($inc['status'] === 'accepted'): ?>
                                        <form action="mentorship.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="request_id" value="<?= $inc['id'] ?>">
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="btn btn-outline" style="padding:6px 14px; font-size:12px; width:auto;">Mark Completed</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Available Mentors Grid -->
        <section style="margin-bottom: 36px;">
            <h2 style="font-size: 20px; margin-bottom: 16px; color: #fff;">
                👩‍🏫 Available Chapter Mentors
            </h2>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px;">
                <?php foreach ($mentors as $mentor): ?>
                    <?php $initial = strtoupper(mb_substr($mentor['full_name'], 0, 1)); ?>
                    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #a78bfa;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 14px;">
                                <div style="width: 54px; height: 54px; border-radius: 50%; background: linear-gradient(135deg, #a78bfa, #e91e8c); display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 20px; color: #fff; flex-shrink: 0;">
                                    <?= $initial ?>
                                </div>
                                <div>
                                    <h3 style="font-size: 17px; margin-bottom: 2px; color: #fff;"><?= htmlspecialchars($mentor['full_name']) ?></h3>
                                    <span class="badge" style="background: rgba(167,139,250,0.15); border: 1px solid #a78bfa; color: #c4b5fd; font-size: 11px;">
                                        <?= $mentor['role'] === 'admin' ? 'Lead Mentor & Admin' : 'Tech Mentor' ?>
                                    </span>
                                </div>
                            </div>

                            <p style="font-size: 13px; color: #cbd5e1; line-height: 1.5; margin-bottom: 14px;">
                                <?= htmlspecialchars($mentor['bio'] ?? 'Experienced web engineer dedicated to mentoring the next generation.') ?>
                            </p>

                            <?php if (!empty($mentor['interests'])): ?>
                                <div style="font-size: 12px; color: #f472b6; margin-bottom: 16px;">
                                    💻 <strong>Expertise:</strong> <?= htmlspecialchars($mentor['interests']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <a href="mentorship.php?mentor_id=<?= $mentor['id'] ?>#request-modal" class="btn btn-outline" style="width: auto; padding: 8px 16px; font-size: 13px;">
                            Request Mentorship
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Member's Request History -->
        <section class="card" style="margin-bottom: 36px;">
            <h2 style="font-size: 18px; margin-bottom: 16px; color: #fff;">
                📋 Your Mentorship Requests History
            </h2>

            <?php if (empty($myRequests)): ?>
                <p style="color: #c4b5d8; font-size: 14px;">You have not sent any mentorship requests yet. Connect with a mentor above!</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="custom-table" style="width: 100%; border-collapse: collapse; font-size: 14px;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); text-align: left; color: #c4b5d8;">
                                <th style="padding: 10px;">Mentor</th>
                                <th style="padding: 10px;">Subject</th>
                                <th style="padding: 10px;">Status</th>
                                <th style="padding: 10px;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($myRequests as $req): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 10px; color: #fff; font-weight: 600;"><?= htmlspecialchars($req['mentor_name']) ?></td>
                                    <td style="padding: 10px; color: #cbd5e1;"><?= htmlspecialchars($req['topic']) ?></td>
                                    <td style="padding: 10px;">
                                        <span class="badge" style="
                                            background: <?= $req['status'] === 'accepted' ? 'rgba(16,185,129,0.2)' : ($req['status'] === 'pending' ? 'rgba(245,158,11,0.2)' : 'rgba(239,68,68,0.2)') ?>;
                                            color: <?= $req['status'] === 'accepted' ? '#34d399' : ($req['status'] === 'pending' ? '#fbbf24' : '#f87171') ?>;
                                        ">
                                            <?= ucfirst(htmlspecialchars($req['status'])) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 10px; color: #94a3b8;"><?= date('M d, Y', strtotime($req['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Submit Mentorship Request Form -->
        <section id="request-modal" class="card" style="border: 1px solid rgba(233,30,140,0.3);">
            <h2 style="font-size: 18px; margin-bottom: 14px; color: #fff;">
                ✉️ Submit a Mentorship Request
            </h2>
            <form action="mentorship.php" method="POST">
                <input type="hidden" name="submit_request" value="1">

                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label for="mentor_select">Choose a Mentor *</label>
                        <select id="mentor_select" name="mentor_id" class="custom-select" required>
                            <option value="">-- Select Mentor --</option>
                            <?php foreach ($mentors as $m): ?>
                                <option value="<?= $m['id'] ?>" <?= $preselectedMentorId === (int)$m['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['full_name']) ?> (<?= htmlspecialchars($m['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="topic">Topic / Subject *</label>
                        <input type="text" id="topic" name="topic" placeholder="e.g. Django Database Models & ORM" class="custom-input" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="message">Details & Goals for Mentorship *</label>
                    <textarea id="message" name="message" rows="4" class="custom-textarea" placeholder="Tell your mentor what you are working on, any questions or challenges you face, and your availability..." required></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: auto; padding: 12px 28px;">
                    Send Request to Mentor
                </button>
            </form>
        </section>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
