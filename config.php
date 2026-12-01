<?php
/**
 * Application Configuration
 * Smart Online Marketplace System - Maseno University
 */

declare(strict_types=1);

define('APP_NAME', 'Maseno SmartMarket');
define('APP_TAGLINE', 'Trusted Campus & Local Trading for Maseno University');
define('APP_VERSION', '1.0.0');

// Database configuration: 'sqlite' (zero-config local) or 'mysql' (XAMPP / MySQL80)
define('DB_DRIVER', getenv('MSM_DB_DRIVER') ?: 'sqlite');
define('SQLITE_PATH', __DIR__ . '/../database/maseno_marketplace.sqlite');

// MySQL settings (used when DB_DRIVER === 'mysql')
define('MYSQL_HOST', getenv('MSM_DB_HOST') ?: '127.0.0.1');
define('MYSQL_PORT', getenv('MSM_DB_PORT') ?: '3306');
define('MYSQL_DB', getenv('MSM_DB_NAME') ?: 'maseno_marketplace');
define('MYSQL_USER', getenv('MSM_DB_USER') ?: 'root');
define('MYSQL_PASS', getenv('MSM_DB_PASS') ?: '');

// Upload settings
define('UPLOAD_DIR', __DIR__ . '/../public/uploads');
define('UPLOAD_MAX_BYTES', 3 * 1024 * 1024); // 3 MB

// Campus location zones
define('CAMPUS_LOCATIONS', [
    'Siriba Campus',
    'College Campus',
    'Main Gate / Student Center',
    'Nyawita',
    'Mabungo',
    'Tsunami Area',
    'Maseno Town',
    'Kombewa Road',
]);

define('PRODUCT_CONDITIONS', [
    'New',
    'Like New',
    'Used - Good',
    'Used - Fair',
    'Service / Rental',
]);
