<?php
/**
 * Dev-server router for `php -S localhost:8000 -t . scripts/dev-server-router.php`
 * Emulates the IIS web.config / Apache .htaccess rewrite rules.
 */

$uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri  = rawurldecode($uri);
$doc  = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');

// ------------------------------------------------------------------
// 1. Serve static files directly (CSS, JS, images, fonts, etc.)
// ------------------------------------------------------------------
$ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
$staticExts = ['jpg','jpeg','png','gif','css','js','pdf','svg','ico','webp',
               'apk','zip','rar','txt','xml','json','mp4','webm','ogg',
               'woff','woff2','ttf','eot','map','html','htm'];

if ($ext && in_array($ext, $staticExts, true)) {
    $file = $doc . $uri;
    if (is_file($file)) {
        return false;   // let PHP's built-in server serve it
    }
    // file doesn't exist — fall through to CMS route (will 404)
}

// ------------------------------------------------------------------
// 2. If the request maps to a real file on disk, serve it
//    (covers /index.php, /proxy/api.php, etc.)
// ------------------------------------------------------------------
if ($uri !== '/' && is_file($doc . $uri)) {
    return false;
}

// ------------------------------------------------------------------
// 3. proxy/name  →  proxy/name.php
// ------------------------------------------------------------------
if (preg_match('#^/proxy/([A-Za-z0-9_-]+)/?$#', $uri, $m)) {
    $target = $doc . '/proxy/' . $m[1] . '.php';
    if (is_file($target)) {
        $_SERVER['SCRIPT_NAME']     = '/proxy/' . $m[1] . '.php';
        $_SERVER['SCRIPT_FILENAME'] = $target;
        require $target;
        return true;
    }
}

// ------------------------------------------------------------------
// 4. Strip trailing slash on non-directories
// ------------------------------------------------------------------
if ($uri !== '/' && substr($uri, -1) === '/' && !is_dir($doc . rtrim($uri, '/'))) {
    $uri = rtrim($uri, '/');
}

// ------------------------------------------------------------------
// 5. Directory index support  /dir/ → /dir/index.php
// ------------------------------------------------------------------
if (is_dir($doc . $uri) && is_file($doc . $uri . '/index.php')) {
    $_SERVER['SCRIPT_NAME']     = $uri . '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $doc . $uri . '/index.php';
    require $doc . $uri . '/index.php';
    return true;
}

// ------------------------------------------------------------------
// 6. Clean URL → .php   e.g. /about-us → /about-us.php
// ------------------------------------------------------------------
$clean = ltrim($uri, '/');
if ($clean !== '' && is_file($doc . '/' . $clean . '.php')) {
    $_SERVER['SCRIPT_NAME']     = '/' . $clean . '.php';
    $_SERVER['SCRIPT_FILENAME'] = $doc . '/' . $clean . '.php';
    require $doc . '/' . $clean . '.php';
    return true;
}

// ------------------------------------------------------------------
// 7. /home → index.php
// ------------------------------------------------------------------
if ($clean === 'home') {
    $_SERVER['SCRIPT_NAME']     = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $doc . '/index.php';
    require $doc . '/index.php';
    return true;
}

// ------------------------------------------------------------------
// 8. /blog/{slug} → cms-page.php?cms_path=blog/{slug}
// ------------------------------------------------------------------
if (preg_match('#^blog/([A-Za-z0-9-]+)$#', $clean, $m)) {
    $_GET['cms_path'] = 'blog/' . $m[1];
    $_SERVER['SCRIPT_NAME']     = '/cms-page.php';
    $_SERVER['SCRIPT_FILENAME'] = $doc . '/cms-page.php';
    require $doc . '/cms-page.php';
    return true;
}

// ------------------------------------------------------------------
// 9. /view/{slug} → detail-view.php?slug={slug}
// ------------------------------------------------------------------
if (preg_match('#^view/([A-Za-z0-9-]+)$#', $clean, $m)) {
    $_GET['slug'] = $m[1];
    $_SERVER['SCRIPT_NAME']     = '/detail-view.php';
    $_SERVER['SCRIPT_FILENAME'] = $doc . '/detail-view.php';
    require $doc . '/detail-view.php';
    return true;
}

// ------------------------------------------------------------------
// 10. CMS dynamic page — anything else with no matching .php file
// ------------------------------------------------------------------
if ($clean !== '' && !preg_match('#\.[a-zA-Z0-9]{2,5}$#', $clean)) {
    $_GET['cms_path'] = $clean;
    $_SERVER['SCRIPT_NAME']     = '/cms-page.php';
    $_SERVER['SCRIPT_FILENAME'] = $doc . '/cms-page.php';
    require $doc . '/cms-page.php';
    return true;
}

// ------------------------------------------------------------------
// Fallback — root or unmatched
// ------------------------------------------------------------------
if ($uri === '/' || $uri === '') {
    $_SERVER['SCRIPT_NAME']     = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $doc . '/index.php';
    require $doc . '/index.php';
    return true;
}

// Nothing matched — let PHP serve a 404
http_response_code(404);
echo '<h1>404 Not Found</h1>';
return true;
