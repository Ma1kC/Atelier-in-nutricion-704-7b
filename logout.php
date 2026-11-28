<?php require __DIR__ . '/config/config.php'; session_start(); session_destroy(); header('Location: ' . BASE . '/login.php');
