<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Where the app is. Normally one folder up (this file is in public/). On GoDaddy the contents of
// public/ are moved into public_html/ and the app sits beside it in krishna_laravel/, which is
// found automatically, so this file never needs editing.
$appRoot = is_file(__DIR__.'/../krishna_laravel/bootstrap/app.php') ? __DIR__.'/../krishna_laravel' : __DIR__.'/..';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $appRoot.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $appRoot.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $appRoot.'/bootstrap/app.php';

// This folder holds the built CSS/JS, photos and videos, wherever it is (public/ or public_html/).
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
