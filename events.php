<?php
/**
 * events.php – Events & Workshops Directory and RSVP Management
 * Allows members to view, register, and track their event participation.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin();

$pageTitle = 'Events & Workshops – DjangoSpark SL';
$db        = getDB();
$userId    = $_SESSION['user_id'];

$successMsg = getFlash('success');
$errorMsg   = getFlash('error');

// Handle Event Registration / Cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $eventId = (int) ($_POST['event_id'] ?? 0);

    if ($eventId > 0) {
        if ($action === 'register') {
            // Check capacity
            $chkEvent = $db->prepare("SELECT capacity, (SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'registered') as current_count FROM events WHERE id = ?");
            $chkEvent->execute([$eventId, $eventId]);
            $evData = $chkEvent->fetch();

            if ($evData) {
                if ($evData['current_count'] >= $evData['capacity']) {
                    flashMessage('error', 'Sorry, this event has reached maximum capacity.');
                } else {
                    // Insert or reactivate registration
                    $stmtReg = $db->prepare("INSERT INTO event_registrations (event_id, user_id, status) VALUES (?, ?, 'registered') ON CONFLICT (event_id, user_id) DO UPDATE SET status = 'registered', registered_at = CURRENT_TIMESTAMP");
                    $stmtReg->execute([$eventId, $userId]);
                    flashMessage('success', 'You have successfully registered for the event! See you there 🎉');
                }
            }
        } elseif ($action === 'cancel') {
            $stmtCancel = $db->prepare('DELETE FROM event_registrations WHERE event_id = ? AND user_id = ?');
            $stmtCancel->execute([$eventId, $userId]);
            flashMessage('success', 'Your registration for the event has been cancelled.');
        }
    }
    header('Location: events.php');
    exit;
}

// Fetch filter
$categoryFilter = $_GET['cat'] ?? 'all';
$viewTab        = $_GET['tab'] ?? 'upcoming'; // 'upcoming' or 'my_events'

// Fetch user's registered event IDs
$userRegStmt = $db->prepare("SELECT event_id FROM event_registrations WHERE user_id = ? AND status = 'registered'");
$userRegStmt->execute([$userId]);
$myEventIds = $userRegStmt->fetchAll(PDO::FETCH_COLUMN);

// Query Events
if ($viewTab === 'my_events') {
    $eventsQuery = "SELECT e.*, 
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS attendee_count,
                    r.registered_at
                    FROM events e
                    JOIN event_registrations r ON e.id = r.event_id
                    WHERE r.user_id = ? AND r.status = 'registered'
                    ORDER BY e.event_date ASC";
    $stmtEvents = $db->prepare($eventsQuery);
    $stmtEvents->execute([$userId]);
} else {
    $eventsQuery = "SELECT e.*, 
                    (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id = e.id AND r.status = 'registered') AS attendee_count
                    FROM events e WHERE 1=1";
    $params = [];
    if (in_array($categoryFilter, ['Workshop', 'Training', 'Bootcamp', 'Webinar'])) {
        $eventsQuery .= " AND e.category = ?";
        $params[] = $categoryFilter;
    }
    $eventsQuery .= " ORDER BY e.event_date ASC";
    $stmtEvents = $db->prepare($eventsQuery);
    $stmtEvents->execute($params);
}
$events = $stmtEvents->fetchAll();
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
                <h1>Events, Workshops & Bootcamps 📅</h1>
                <p style="color: #c4b5d8;">Join hands-on coding sessions, meet mentors, and build software with peers</p>
            </div>
            <!-- Tabs -->
            <div style="display: flex; gap: 8px;">
                <a href="events.php?tab=upcoming" class="btn <?= $viewTab === 'upcoming' ? 'btn-primary' : 'btn-outline' ?>" style="width: auto; padding: 10px 20px; font-size: 14px;">
                    All Upcoming Events
                </a>
                <a href="events.php?tab=my_events" class="btn <?= $viewTab === 'my_events' ? 'btn-primary' : 'btn-outline' ?>" style="width: auto; padding: 10px 20px; font-size: 14px;">
                    ⭐ My Registered Events (<?= count($myEventIds) ?>)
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

        <?php if ($viewTab === 'upcoming'): ?>
            <!-- Category Pills -->
            <div style="display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap;">
                <a href="events.php?tab=upcoming&cat=all" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'all' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">All Categories</a>
                <a href="events.php?tab=upcoming&cat=Workshop" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'Workshop' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Workshops</a>
                <a href="events.php?tab=upcoming&cat=Training" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'Training' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Training Sessions</a>
                <a href="events.php?tab=upcoming&cat=Bootcamp" class="badge" style="text-decoration:none; padding: 8px 16px; border-radius: 20px; background: <?= $categoryFilter === 'Bootcamp' ? '#e91e8c' : 'rgba(255,255,255,0.06)' ?>; color: #fff;">Bootcamps</a>
            </div>
        <?php endif; ?>

        <!-- Event Cards Grid -->
        <?php if (empty($events)): ?>
            <div class="card" style="text-align: center; padding: 48px;">
                <p style="font-size: 36px; margin-bottom: 12px;">🗓️</p>
                <h3 style="font-size: 18px; margin-bottom: 8px;">No events found</h3>
                <p style="color: #c4b5d8; font-size: 14px;">
                    <?= $viewTab === 'my_events' ? 'You have not registered for any events yet. Check out upcoming events!' : 'No scheduled events matching this filter right now.' ?>
                </p>
                <?php if ($viewTab === 'my_events'): ?>
                    <a href="events.php?tab=upcoming" class="btn btn-primary" style="width: auto; margin-top: 16px; display: inline-block;">Browse Upcoming Events</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 24px;">
                <?php foreach ($events as $ev): ?>
                    <?php 
                        $isRegistered = in_array($ev['id'], $myEventIds);
                        $isFull = ($ev['attendee_count'] >= $ev['capacity']) && !$isRegistered;
                        $formattedDate = date('D, M d, Y \a\t g:i A', strtotime($ev['event_date']));
                    ?>
                    <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #e91e8c; position: relative;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <span class="badge" style="background: rgba(233,30,140,0.15); border: 1px solid #e91e8c; color: #f472b6;">
                                    <?= htmlspecialchars($ev['category']) ?>
                                </span>
                                <?php if ($isRegistered): ?>
                                    <span class="badge" style="background: rgba(16,185,129,0.2); border: 1px solid #10b981; color: #34d399;">
                                        ✓ Enrolled
                                    </span>
                                <?php elseif ($isFull): ?>
                                    <span class="badge" style="background: rgba(239,68,68,0.2); border: 1px solid #ef4444; color: #f87171;">
                                        Sold Out / Full
                                    </span>
                                <?php endif; ?>
                            </div>

                            <h3 style="font-size: 19px; line-height: 1.3; margin-bottom: 12px; color: #fff;">
                                <?= htmlspecialchars($ev['title']) ?>
                            </h3>

                            <p style="font-size: 14px; color: #cbd5e1; line-height: 1.6; margin-bottom: 20px;">
                                <?= htmlspecialchars($ev['description']) ?>
                            </p>

                            <div style="background: rgba(255,255,255,0.03); border-radius: 10px; padding: 12px; margin-bottom: 20px; font-size: 13px;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px; color: #e2e8f0;">
                                    <span>📆</span> <strong><?= $formattedDate ?></strong>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px; color: #c4b5d8;">
                                    <span>📍</span> <?= htmlspecialchars($ev['location']) ?>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px; color: #c4b5d8;">
                                    <span>🎤</span> Speaker/Mentor: <strong><?= htmlspecialchars($ev['speaker']) ?></strong>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px; color: #c4b5d8;">
                                    <span>👥</span> Capacity: <strong><?= $ev['attendee_count'] ?> / <?= $ev['capacity'] ?> registered</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Registration Actions -->
                        <div style="padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.08);">
                            <form action="events.php" method="POST">
                                <input type="hidden" name="event_id" value="<?= $ev['id'] ?>">
                                <?php if ($isRegistered): ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn btn-outline" style="border-color: #ef4444; color: #f87171;">
                                        ✕ Cancel My Registration
                                    </button>
                                <?php elseif ($isFull): ?>
                                    <button type="button" class="btn btn-outline" disabled style="opacity: 0.5; cursor: not-allowed;">
                                        Event Capacity Reached
                                    </button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="register">
                                    <button type="submit" class="btn btn-primary">
                                        🎟️ Register for Free
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
