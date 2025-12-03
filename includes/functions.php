<?php
// includes/functions.php
session_start();

function generateAccountNumber() {
    return 'ACC' . date('Ymd') . rand(1000, 9999);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}
?>