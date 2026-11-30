<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/helpers/env.php';
require_once dirname(__DIR__, 2) . '/helpers/response.php';
require_once dirname(__DIR__, 2) . '/database/Connection.php';
require_once dirname(__DIR__, 2) . '/controllers/SitemapController.php';

load_env(dirname(__DIR__, 3) . '/.env');
(new SitemapController())->index();
