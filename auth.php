<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function require_authentication(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_guest(): void
{
    if (is_logged_in()) {
        header('Location: dashboard.php');
        exit;
    }
}
