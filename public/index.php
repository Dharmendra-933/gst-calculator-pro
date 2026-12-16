<?php
/**
 * Front controller. All requests (except static assets) are routed here by .htaccess.
 * Only this folder needs to be web-accessible; app/, config/, storage/ stay private.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

App\Core\App::run();
