<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: public/index.php
 * AI Contribution: 0% AI / 100% Laravel Framework
 * This is an unmodified default file from the Laravel 13 / Breeze skeleton. No AI-generated
 * and no independent changes were made to it; it is kept as shipped by the framework.
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
