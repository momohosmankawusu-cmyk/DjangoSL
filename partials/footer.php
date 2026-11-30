<?php
/**
 * Shared footer partial.
 * Limkokwing University of Creative Technology – Sierra Leone
 * Faculty of Information and Communication Technology
 */

if (!defined('STUDENT_FIRST')) {
    define('STUDENT_FIRST', 'Osman Kawusu');
    define('STUDENT_LAST',  'Momoh');
    define('STUDENT_PROG',  'BSEM');
    define('STUDENT_SEM',   '05');
    define('STUDENT_ID',    '905004351');
    define('STUDENT_YEAR',  'Year 3');
}
?>
    <footer class="site-footer" role="contentinfo">
        <div style="max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 32px; text-align: left; margin-bottom: 24px;">
            <div>
                <h4 style="color: #fff; margin-bottom: 12px; font-size: 16px;">DjangoSpark SL 🇸🇱</h4>
                <p style="font-size: 13px; color: #94a3b8; line-height: 1.6;">
                    The official digital community platform for <strong>Django Girls Sierra Leone</strong>, dedicated to empowering women with practical software engineering skills, mentorship, and career opportunities.
                </p>
            </div>
            <div>
                <h4 style="color: #fff; margin-bottom: 12px; font-size: 16px;">Platform Sections</h4>
                <ul style="list-style: none; padding: 0; margin: 0; font-size: 13px; line-height: 2;">
                    <li><a href="index.php" style="color: #cbd5e1; text-decoration: none;">Home & Mission</a></li>
                    <li><a href="events.php" style="color: #cbd5e1; text-decoration: none;">Workshops & RSVP</a></li>
                    <li><a href="resources.php" style="color: #cbd5e1; text-decoration: none;">Tutorials & Progress</a></li>
                    <li><a href="projects.php" style="color: #cbd5e1; text-decoration: none;">Projects & Portfolio</a></li>
                    <li><a href="community.php" style="color: #cbd5e1; text-decoration: none;">Discussion Forum</a></li>
                    <li><a href="mentorship.php" style="color: #cbd5e1; text-decoration: none;">1-on-1 Mentorship</a></li>
                </ul>
            </div>
            <div>
                <h4 style="color: #fff; margin-bottom: 12px; font-size: 16px;">Academic Project Details</h4>
                <p style="font-size: 13px; color: #94a3b8; line-height: 1.6;">
                    <strong>Institution:</strong> Limkokwing University of Creative Technology – Sierra Leone<br>
                    <strong>Faculty:</strong> Information & Communication Technology<br>
                    <strong>Semester:</strong> 05 (Sept 2026 – Feb 2027)<br>
                    <strong>Course Assignment:</strong> Final Project Web Application
                </p>
            </div>
        </div>

        <div style="border-top: 1px solid rgba(255,255,255,0.08); padding-top: 20px; font-size: 13px; color: #94a3b8;">
            <p>
                &copy; <?= date('Y') ?> <strong>DjangoSpark SL</strong> &bull; Developed by <strong><?= STUDENT_FIRST . ' ' . STUDENT_LAST ?></strong> &bull;
                Student ID: <strong><?= STUDENT_ID ?></strong> &bull;
                Programme: <strong><?= STUDENT_PROG ?></strong> &bull;
                Semester: <strong><?= STUDENT_SEM ?> (<?= STUDENT_YEAR ?>)</strong>
            </p>
        </div>
    </footer>

</body>
</html>
