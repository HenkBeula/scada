<?php

$timeout = 1800; // 30 minutos

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header('Location: ../login.php');
    exit;
}

$_SESSION['last_activity'] = time();
