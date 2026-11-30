<?php
/**
 * docker/init_db.php – Cloud Database Auto-Initializer for Render.com
 * Executed automatically by docker/start.sh during container startup.
 */

require_once __DIR__ . '/../config/database.php';

echo "init_db: Checking database connection and schema state...\n";

try {
    $db = getDB();

    // Check if users table exists in PostgreSQL
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    $tableExists = false;

    if ($driver === 'pgsql') {
        $stmt = $db->query("SELECT to_regclass('public.users')");
        $tableExists = !empty($stmt->fetchColumn());
    } else {
        $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
        $tableExists = !empty($stmt->fetchColumn());
    }

    if (!$tableExists) {
        echo "init_db: Fresh database detected! Initializing schema from database_postgres.sql...\n";
        $sqlFile = __DIR__ . '/../database_postgres.sql';
        if (file_exists($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            $db->exec($sql);
            echo "init_db: All 9 tables and initial seed data applied successfully!\n";
        } else {
            echo "init_db: Warning - database_postgres.sql not found.\n";
        }
    } else {
        echo "init_db: Database tables already exist. Checking projects table...\n";
        // Ensure projects table exists
        $db->exec("
            CREATE TABLE IF NOT EXISTS projects (
                id          SERIAL PRIMARY KEY,
                title       VARCHAR(180) NOT NULL,
                description TEXT         NOT NULL,
                category    VARCHAR(60)  NOT NULL DEFAULT 'Web Development',
                repo_url    VARCHAR(255) DEFAULT '',
                demo_url    VARCHAR(255) DEFAULT '',
                status      VARCHAR(20)  NOT NULL DEFAULT 'active',
                created_by  INTEGER      DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL,
                created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
            );
        ");
        echo "init_db: Ready!\n";
    }
} catch (Throwable $e) {
    echo "init_db ERROR: " . $e->getMessage() . "\n";
}
