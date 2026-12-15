<?php
error_log('URI: ' . ($_SERVER['REQUEST_URI'] ?? ''));

require_once __DIR__ . '/api/routes.php';

Flight::start();