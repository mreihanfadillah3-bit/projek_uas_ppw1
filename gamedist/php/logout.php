<?php
// php/logout.php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_destroy();
    setcookie(session_name(), '', time()-3600, '/');
}
redirect(SITE_URL . '/index.php');
