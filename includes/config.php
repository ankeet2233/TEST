<?php
/**
 * Central configuration.
 *
 * Values can be overridden with environment variables or by creating
 * includes/config.local.php (git-ignored) that returns an array of overrides.
 */

$config = [
    'db_host'       => getenv('DB_HOST') ?: 'localhost',
    'db_user'       => getenv('DB_USER') ?: 'root',
    'db_pass'       => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'db_name'       => getenv('DB_NAME') ?: 'library',
    'db_port'       => (int)(getenv('DB_PORT') ?: 3306),

    // Show PHP errors in the browser (never enable in production).
    'debug'         => getenv('APP_DEBUG') === '1',

    // Uploads
    'upload_dir'    => __DIR__ . '/../admin/uploads/',
    'upload_url'    => 'admin/uploads/',          // relative to the site root
    'max_file_mb'   => 20,
    'allowed_mime'  => [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'pdf'  => 'application/pdf',
    ],

    // Admin session / login protection
    'session_idle_minutes' => 60,
    'login_max_attempts'   => 5,
    'login_lock_minutes'   => 15,

    // Public listing
    'per_page'      => 16,
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_merge($config, (array) require $local);
}

/* Master lists used by both the public filters and the admin forms, so
   that what an admin can pick is exactly what a visitor can filter by.
   Values already stored in the database are merged in at runtime. */
const THEMES = [
    'Abortion', 'Aged People', 'Agriculture', 'Business & Trade',
    'Child Abuse', 'Child Labor', 'Child Marriage', 'Conservation',
    'Constitution', 'Corruption', 'Crime', 'Education', 'Environment',
    'Health', 'Human Rights', 'Law', 'Politics', 'Security', 'Women',
];

const NEWSPAPERS = [
    'Annapurna Post', 'Gorkhapatra', 'Kantipur', 'Kathmandu Post',
    'Nagarik', 'Republica', 'The Himalayan Times',
];

return $config;
