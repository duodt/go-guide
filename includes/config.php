<?php

if (!defined('GOGUIDE_DB_HOST')) {
    define('GOGUIDE_DB_HOST', '127.0.0.1');
    define('GOGUIDE_DB_NAME', 'localtourist-313235c0cd');
    define('GOGUIDE_DB_USER', 'localtourist-313235c0cd');
    define('GOGUIDE_DB_PASSWORD', '-hBn@3[]vz|I');
    define('GOGUIDE_DB_CHARSET', 'utf8mb4');
}

if (!defined('WEATHERAPI_KEY')) {
    define('WEATHERAPI_KEY', 'f11b14f555114e1c887142948250809');
}

if (!defined('OPENWEATHER_KEY')) {
    define('OPENWEATHER_KEY', 'ff53b47faa3a97c07b3c913883ba6d22');
}

if (!defined('MAPBOX_TOKEN')) {
    define('MAPBOX_TOKEN', 'pk.eyJ1IjoiZHVvZHQiLCJhIjoiY2xnejBpamxxMGV6cDNscXhwZm9tYjVoZyJ9.sdvFK95_ptD097uyHcGCfw');
}

if (!defined('MAPBOX_TOKEN_ALT')) {
    define('MAPBOX_TOKEN_ALT', 'pk.eyJ1Ijoidm9nYWx1ayIsImEiOiJjbGVnM3B0dXcwMnB0M3pteDl6YXB1OXAxIn0.9j7oInDiNz0Hk1KtOuEZQA');
}

if (!defined('GOOGLE_ELEVATION_API_KEY')) {
    define('GOOGLE_ELEVATION_API_KEY', 'AIzaSyDOUhhHm2KM34PiFylPdeCnRurwTwxSEzI');
}

if (!defined('GOOGLE_DIRECTIONS_API_KEY')) {
    define('GOOGLE_DIRECTIONS_API_KEY', 'AIzaSyCaIksImCLaVPvNEELB3YeM7B7GyxpJPj0');
}

if (!defined('GOOGLE_GEOCODING_API_KEY')) {
    define('GOOGLE_GEOCODING_API_KEY', 'AIzaSyAqnhr5ikILazpT0ak-x6bNw7-fPMRsuE4');
}

if (!defined('ONESIGNAL_REST_API_KEY')) {
    define('ONESIGNAL_REST_API_KEY', 'Yjg4ZTZiN2EtNDdkYy00MzU1LWE4MzgtMTFmMGZkZGViNTVk');
}

if (!defined('ONESIGNAL_APP_ID')) {
    define('ONESIGNAL_APP_ID', '73fe6ba4-6aad-49c6-94ad-8c29a70aa375');
}

if (!defined('ONESIGNAL_VOUCHER_APP_ID')) {
    define('ONESIGNAL_VOUCHER_APP_ID', '200c3bf9-0c59-47f7-b679-2c11426b3823');
}

if (!defined('VISUALCROSSING_API_KEY')) {
    define('VISUALCROSSING_API_KEY', '');
}

if (!defined('RAPIDAPI_WEATHER_KEY')) {
    define('RAPIDAPI_WEATHER_KEY', 'f23f516336msh5d44ea2b9409951p127542jsnaff940211b9c');
}

if (!defined('CLICKSEND_USERNAME')) {
    define('CLICKSEND_USERNAME', 'shane@duodt.co.uk');
}

if (!defined('CLICKSEND_API_KEY')) {
    define('CLICKSEND_API_KEY', 'F23CB6FE-C301-4C7A-B345-FC05922EA4EE');
}

function goguide_db(): mysqli
{
    static $db = null;

    if ($db instanceof mysqli) {
        return $db;
    }

    $db = new mysqli(
        GOGUIDE_DB_HOST,
        GOGUIDE_DB_USER,
        GOGUIDE_DB_PASSWORD,
        GOGUIDE_DB_NAME
    );

    if ($db->connect_error) {
        die('Unable to connect database: ' . $db->connect_error);
    }

    $db->set_charset(GOGUIDE_DB_CHARSET);

    return $db;
}

function goguide_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO(
        'mysql:host=' . GOGUIDE_DB_HOST . ';dbname=' . GOGUIDE_DB_NAME . ';charset=' . GOGUIDE_DB_CHARSET,
        GOGUIDE_DB_USER,
        GOGUIDE_DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    return $pdo;
}

function goguide_normalize_phone(string $rawPhone): string
{
    $digits = preg_replace('/\D+/', '', $rawPhone);
    if ($digits === null || $digits === '') {
        return '';
    }

    if (strpos($digits, '44') === 0) {
        return '+' . $digits;
    }

    if ($digits[0] === '0') {
        return '+44' . substr($digits, 1);
    }

    if ($digits[0] === '7') {
        return '+44' . $digits;
    }

    return '+' . $digits;
}

// Legacy variable names kept for backward compatibility while pages are migrated.
$dbHost = GOGUIDE_DB_HOST;
$dbUsername = GOGUIDE_DB_USER;
$dbPassword = GOGUIDE_DB_PASSWORD;
$dbName = GOGUIDE_DB_NAME;

$host = GOGUIDE_DB_HOST;
$dbname = GOGUIDE_DB_NAME;
$user = GOGUIDE_DB_USER;
$pass = GOGUIDE_DB_PASSWORD;
$username = GOGUIDE_DB_USER;
$password = GOGUIDE_DB_PASSWORD;
$dsn = 'mysql:host=' . GOGUIDE_DB_HOST . ';dbname=' . GOGUIDE_DB_NAME;

$db = goguide_db();
$pdo = goguide_pdo();
