<?php
/**
 * Database Configuration & Schema Migration
 * Supports both PostgreSQL (pgAdmin) and Portable SQLite (zero configuration).
 */

// Choose database driver: 'pgsql' (PostgreSQL) or 'sqlite'
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'pgsql'); 

// PostgreSQL Settings (for pgAdmin / PostgreSQL 17 / Docker)
define('PG_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('PG_PORT', getenv('DB_PORT') ?: '5432');
define('PG_NAME', getenv('DB_NAME') ?: 'Django_Spark_SL');
define('PG_USER', getenv('DB_USER') ?: 'postgres');
define('PG_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'kai12345');

// SQLite Path (Fallback or standalone)
define('DB_PATH', __DIR__ . '/../data/users.db');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    // 1. Cloud Deployment (Render.com / Railway / Heroku DATABASE_URL support)
    $dbUrl = getenv('DATABASE_URL');
    if (!empty($dbUrl)) {
        try {
            $parsed = parse_url($dbUrl);
            $host   = $parsed['host'] ?? '127.0.0.1';
            $port   = $parsed['port'] ?? 5432;
            $dbName = ltrim($parsed['path'] ?? 'Django_Spark_SL', '/');
            $user   = $parsed['user'] ?? 'postgres';
            $pass   = $parsed['pass'] ?? '';

            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=prefer', $host, $port, $dbName);
            $pdo = new PDO($dsn, $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        } catch (PDOException $e) {
            error_log('Cloud DATABASE_URL connection failed: ' . $e->getMessage());
        }
    }

    // 2. Standard Local PostgreSQL Engine
    if (DB_DRIVER === 'pgsql') {
        try {
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', PG_HOST, PG_PORT, PG_NAME);
            $pdo = new PDO($dsn, PG_USER, PG_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        } catch (PDOException $e) {
            // Fallback to SQLite if PostgreSQL server is unreachable
            error_log('PostgreSQL connection failed, falling back to SQLite: ' . $e->getMessage());
        }
    }

    // Default: Portable SQLite Engine
    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $uploadsDir = __DIR__ . '/../uploads/avatars';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
    }

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    return $pdo;
}
