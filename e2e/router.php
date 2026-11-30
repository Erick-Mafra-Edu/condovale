<?php

/*
 * Router for PHP's built-in server: the same split the production
 * .htaccess makes. /api and /up go to Laravel; any other path is a file of the
 * Nuxt build or, when no file matches, the single-page entry point. Interface
 * and API share the origin, so the session cookie works as in production.
 *
 *   php -S 127.0.0.1:8090 -t ../frontend/.output/public router.php
 */
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if (preg_match('#^/(api|up)(/|$)#', $path)) {
    $public = realpath(__DIR__.'/../laravel/public');

    // Laravel derives its base URL from the script name; pointing it at its
    // own front controller keeps the routes at the root.
    $_SERVER['SCRIPT_FILENAME'] = $public.'/index.php';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    chdir($public);

    require $public.'/index.php';

    return true;
}

if ($path !== '/' && is_file($_SERVER['DOCUMENT_ROOT'].$path)) {
    // The built-in server sends the file with its MIME type.
    return false;
}

header('Content-Type: text/html; charset=utf-8');
readfile($_SERVER['DOCUMENT_ROOT'].'/index.html');

return true;
