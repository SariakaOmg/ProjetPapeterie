<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/config/db.php';
require_once __DIR__ . '/../app/bootstrap.php';

$db = getDbConnection();

require_once __DIR__ . '/../app/routes.php';

Flight::start();