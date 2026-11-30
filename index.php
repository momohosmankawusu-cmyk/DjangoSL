<?php
/**
 * index.php – Home / Landing Page
 * Showcases DjangoSpark SL, mission, upcoming events, and community impact.
 */

require_once 'config/session.php';
require_once 'config/database.php';

$pageTitle = 'DjangoSpark SL – Empowering Women in Tech | Django Girls Sierra Leone';
$db = getDB();

// Fetch 3 upcoming events for the homepage preview
$previewEvents = $db->query('SELECT * FROM events ORDER BY event_date ASC LIMIT 3')->fetchAll();

// Fetch 3 featured community projects
$featuredProjects = [];
try {
    $featuredProjects = $db->query('SELECT p.*, u.full_name, u.username FROM projects p LEFT JOIN users u ON p.created_by = u.id ORDER BY p.id DESC LIMIT 3')->fetchAll();
} catch (Exception $e) {
    // Graceful auto-creation if table doesn't exist
    try {
        $isPg = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql');
        if ($isPg) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS projects (
                    id          SERIAL PRIMARY KEY,
                    title       VARCHAR(180) NOT NULL,
                    description TEXT         NOT NULL,
                    category    VARCHAR(60)  NOT NULL DEFAULT 'Web Development',
                    repo_url    VARCHAR(255) DEFAULT '',
                    demo_url    VARCHAR(255) DEFAULT '',
                    status      VARCHAR(20)  NOT NULL DEFAULT 'active',
                    created_by  INTEGER      DEFAULT NULL,
                    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
                );
            ");
        } else {
            $db->exec("
                CREATE TABLE IF NOT EXISTS projects (
                    id          INTEGER PRIMARY KEY AUTOINCREMENT,
                    title       TEXT NOT NULL,
                    description TEXT NOT NULL,
                    category    TEXT NOT NULL DEFAULT 'Web Development',
                    repo_url    TEXT DEFAULT '',
                    demo_url    TEXT DEFAULT '',
                    status      TEXT NOT NULL DEFAULT 'active',
                    created_by  INTEGER DEFAULT NULL,
                    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
                );
            ");
        }
        $featuredProjects = $db->query('SELECT p.*, u.full_name, u.username FROM projects p LEFT JOIN users u ON p.created_by = u.id ORDER BY p.id DESC LIMIT 3')->fetchAll();
    } catch (Exception $ex) {
        $featuredProjects = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <meta name="description" content="DjangoSpark SL – The community management platform for Django Girls Sierra Leone, empowering women in tech through coding workshops, tutorials, and mentorship.">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .hero {
            min-height: 80vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 60px 24px;
            position: relative;
        }
        .hero-badge {
            display: inline-block;
            padding: 6px 18px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            background: rgba(233,30,140,0.15);
            border: 1px solid rgba(233,30,140,0.4);
            color: #f472b6;
            margin-bottom: 24px;
        }
        .hero h1 {
            font-size: clamp(38px, 6vw, 68px);
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #fff 30%, #f472b6 65%, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero p {
            font-size: 18px;
            color: #c4b5d8;
            max-width: 650px;
            margin: 0 auto 36px;
            line-height: 1.7;
        }
        .hero-actions {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .hero-logo img {
            height: 85px;
            margin-bottom: 24px;
            filter: drop-shadow(0 0 24px rgba(233,30,140,0.5));
        }
        .section-wrap {
            max-width: 1200px;
            margin: 0 auto 80px;
            padding: 0 24px;
        }
        .section-header {
            text-align: center;
            margin-bottom: 48px;
        }
        .section-header h2 {
            font-size: 32px;
            margin-bottom: 12px;
            color: #fff;
        }
        .section-header p {
            font-size: 16px;
            color: #c4b5d8;
            max-width: 600px;
            margin: 0 auto;
        }
    </style>
</head>
<body>

<?php require_once 'partials/header.php'; ?>

<main>
    <!-- Hero Section -->
    <section class="hero" aria-labelledby="hero-heading">
        <div class="hero-logo">
            <img src="assets/django_girls_logo.jpg" alt="DjangoSpark SL Logo">
        </div>
        <span class="hero-badge">🇸🇱 DjangoSpark SL &bull; Limkokwing ICT Final Project</span>
        <h1 id="hero-heading">Empowering Women<br>Through Code</h1>
        <p>Welcome to <strong>DjangoSpark SL</strong>, the official community and organization portal for Django Girls Sierra Leone. Learn Python and Django, build real-world web applications, and connect with inspiring mentors across Sierra Leone.</p>
        <div class="hero-actions">
            <?php if (isLoggedIn()): ?>
                <a href="dashboard.php" class="btn btn-primary" style="width: auto; padding: 14px 36px;">Go to My Dashboard →</a>
                <a href="events.php" class="btn btn-outline" style="width: auto; padding: 14px 36px;">View Workshops</a>
            <?php else: ?>
                <a href="signup.php" class="btn btn-primary" style="width: auto; padding: 14px 36px;">Join DjangoSpark Free</a>
                <a href="login.php" class="btn btn-outline" style="width: auto; padding: 14px 36px;">Sign In to Portal</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Mission & Background Section -->
    <section class="section-wrap">
        <div class="section-header">
            <h2>Our Mission, Vision & Purpose</h2>
            <p>Bridging the digital gender divide by providing free, world-class programming education in an encouraging, beginner-friendly atmosphere.</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 28px;">
            <div class="card" style="border-top: 4px solid #e91e8c;">
                <div style="font-size: 36px; margin-bottom: 12px;">🎯</div>
                <h3 style="font-size: 20px; margin-bottom: 10px; color: #fff;">Our Mission</h3>
                <p style="color: #cbd5e1; font-size: 14px; line-height: 1.7;">
                    To inspire and equip women in Sierra Leone to fall in love with programming and technology, fostering a vibrant pipeline of female software developers, entrepreneurs, and tech leaders.
                </p>
            </div>

            <div class="card" style="border-top: 4px solid #8b5cf6;">
                <div style="font-size: 36px; margin-bottom: 12px;">🌍</div>
                <h3 style="font-size: 20px; margin-bottom: 10px; color: #fff;">Our Vision</h3>
                <p style="color: #cbd5e1; font-size: 14px; line-height: 1.7;">
                    A tech ecosystem where women are equal creators, architects, and decision-makers in digital solutions transforming Sierra Leone and Africa's future.
                </p>
            </div>

            <div class="card" style="border-top: 4px solid #10b981;">
                <div style="font-size: 36px; margin-bottom: 12px;">👩‍💻</div>
                <h3 style="font-size: 20px; margin-bottom: 10px; color: #fff;">Target Audience</h3>
                <p style="color: #cbd5e1; font-size: 14px; line-height: 1.7;">
                    Female university students, high school graduates, career switchers, and beginner enthusiasts with zero prior coding experience who want to learn software engineering.
                </p>
            </div>
        </div>
    </section>

    <!-- Impact Numbers Section -->
    <section style="background: rgba(255,255,255,0.02); border-top: 1px solid rgba(255,255,255,0.06); border-bottom: 1px solid rgba(255,255,255,0.06); padding: 50px 24px; margin-bottom: 80px;">
        <div style="max-width: 1100px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 32px; text-align: center;">
            <div>
                <div style="font-size: 44px; font-weight: 800; color: #f472b6;">350+</div>
                <div style="font-size: 14px; color: #c4b5d8; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 4px;">Women Trained</div>
            </div>
            <div>
                <div style="font-size: 44px; font-weight: 800; color: #a78bfa;">15+</div>
                <div style="font-size: 14px; color: #c4b5d8; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 4px;">Bootcamps Organized</div>
            </div>
            <div>
                <div style="font-size: 44px; font-weight: 800; color: #34d399;">40+</div>
                <div style="font-size: 14px; color: #c4b5d8; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 4px;">Volunteer Mentors</div>
            </div>
            <div>
                <div style="font-size: 44px; font-weight: 800; color: #fbbf24;">100%</div>
                <div style="font-size: 14px; color: #c4b5d8; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 4px;">Free & Non-Profit</div>
            </div>
        </div>
    </section>

    <!-- Upcoming Events Preview -->
    <section class="section-wrap">
        <div class="section-header">
            <h2>Upcoming Workshops & Training Sessions</h2>
            <p>Register today for our upcoming in-person and hybrid coding bootcamps.</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
            <?php foreach ($previewEvents as $ev): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #e91e8c;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <span class="badge"><?= htmlspecialchars($ev['category']) ?></span>
                            <span style="font-size: 12px; color: #f472b6;">📅 <?= date('M d, Y', strtotime($ev['event_date'])) ?></span>
                        </div>
                        <h3 style="font-size: 18px; margin-bottom: 10px; color: #fff;"><?= htmlspecialchars($ev['title']) ?></h3>
                        <p style="font-size: 14px; color: #cbd5e1; line-height: 1.6; margin-bottom: 16px;">
                            <?= htmlspecialchars($ev['description']) ?>
                        </p>
                    </div>
                    <div style="padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.06); display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 12px; color: #94a3b8;">📍 <?= htmlspecialchars($ev['location']) ?></span>
                        <a href="events.php" class="btn btn-outline" style="width: auto; padding: 6px 14px; font-size: 12px;">Register</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 36px;">
            <a href="events.php" class="btn btn-primary" style="width: auto; padding: 12px 32px;">View All Events & Workshops →</a>
        </div>
    </section>

    <!-- Community Projects Showcase Preview -->
    <section class="section-wrap">
        <div class="section-header">
            <span class="badge" style="background: rgba(139,92,246,0.15); color: #c084fc; border: 1px solid rgba(139,92,246,0.3); padding: 4px 14px; font-size: 12px; text-transform: uppercase;">Member Portfolios</span>
            <h2 style="margin-top: 10px;">Featured Community Projects</h2>
            <p>Explore software, open-source repositories, and web applications built by Django Girls SL students and mentors.</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
            <?php foreach ($featuredProjects as $proj): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #8b5cf6;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <span class="badge" style="background: rgba(233,30,140,0.15); color: #f472b6; border-color: rgba(233,30,140,0.3);">
                                <?= htmlspecialchars($proj['category']) ?>
                            </span>
                            <span style="font-size: 11px; color: #34d399; font-weight: 600; text-transform: uppercase;">
                                ● <?= htmlspecialchars($proj['status']) ?>
                            </span>
                        </div>
                        <h3 style="font-size: 18px; margin-bottom: 8px; color: #fff;"><?= htmlspecialchars($proj['title']) ?></h3>
                        <p style="font-size: 14px; color: #cbd5e1; line-height: 1.6; margin-bottom: 16px;">
                            <?= htmlspecialchars(mb_strimwidth($proj['description'], 0, 110, '...')) ?>
                        </p>
                    </div>
                    <div style="padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.06); display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 12px; color: #94a3b8;">By <?= htmlspecialchars($proj['full_name'] ?: $proj['username'] ?: 'Member') ?></span>
                        <div style="display: flex; gap: 8px;">
                            <?php if (!empty($proj['repo_url'])): ?>
                                <a href="<?= htmlspecialchars($proj['repo_url']) ?>" target="_blank" class="btn btn-outline" style="width: auto; padding: 4px 10px; font-size: 11px;">Repo</a>
                            <?php endif; ?>
                            <a href="projects.php" class="btn btn-primary" style="width: auto; padding: 4px 10px; font-size: 11px;">Explore</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 36px;">
            <a href="projects.php" class="btn btn-secondary" style="width: auto; padding: 12px 32px; border-radius: 50px;">
                Explore All Community Projects →
            </a>
        </div>
    </section>

    <!-- Call to action banner -->
    <section class="section-wrap">
        <div class="card" style="text-align: center; padding: 50px 24px; background: linear-gradient(135deg, rgba(233,30,140,0.15), rgba(109,40,217,0.2)); border: 1px solid rgba(233,30,140,0.3);">
            <h2 style="font-size: 30px; margin-bottom: 16px; color: #fff;">Ready to Ignite Your Coding Journey?</h2>
            <p style="font-size: 16px; color: #c4b5d8; max-width: 600px; margin: 0 auto 28px; line-height: 1.6;">
                Join our supportive network of women programmers and industry mentors on DjangoSpark SL today. It's completely free!
            </p>
            <a href="signup.php" class="btn btn-primary" style="width: auto; padding: 14px 36px; font-size: 16px;">
                🚀 Create Your Free Account
            </a>
        </div>
    </section>
</main>

<?php require_once 'partials/footer.php'; ?>
