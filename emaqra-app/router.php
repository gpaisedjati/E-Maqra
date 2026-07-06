<?php
/**
 * PHP built-in server router for E-Maqra'
 * Strips /emaqra prefix so the app works identically to XAMPP htdocs/emaqra/
 */

// Suppress notices/warnings — they break HTML output in the browser
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');

$uri     = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$docroot = __DIR__ . '/htdocs';

// Strip /emaqra prefix (proxy adds it)
$localUri = preg_replace('#^/emaqra#', '', $uri);
if ($localUri === '' || $localUri === '/') $localUri = '/index.php';

$file = $docroot . $localUri;

// ── Static files: serve them directly ──────────────────────────────────────
if (is_file($file) && !str_ends_with(strtolower($file), '.php')) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mime = [
        'css'   => 'text/css',
        'js'    => 'application/javascript',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'gif'   => 'image/gif',
        'ico'   => 'image/x-icon',
        'svg'   => 'image/svg+xml',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
        'eot'   => 'application/vnd.ms-fontobject',
        'mp3'   => 'audio/mpeg',
        'json'  => 'application/json',
        'xml'   => 'application/xml',
        'pdf'   => 'application/pdf',
        'xls'   => 'application/vnd.ms-excel',
        'xlsx'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ][$ext] ?? 'application/octet-stream';

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($file));
    readfile($file);
    return true;
}

// ── Directory → look for index.php ─────────────────────────────────────────
if (is_dir($file)) {
    $file     = rtrim($file, '/') . '/index.php';
    $localUri = rtrim($localUri, '/') . '/index.php';
}

// ── 404 if PHP file not found ───────────────────────────────────────────────
if (!is_file($file)) {
    http_response_code(404);
    echo "<h1>404 Not Found</h1><p>$localUri</p>";
    return true;
}

// ── Execute PHP file ────────────────────────────────────────────────────────
chdir(dirname($file));
$_SERVER['SCRIPT_FILENAME'] = $file;
$_SERVER['SCRIPT_NAME']     = '/emaqra' . $localUri;
$_SERVER['PHP_SELF']        = '/emaqra' . $localUri;

require $file;
return true;
