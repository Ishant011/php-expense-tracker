<?php
// add.php - handles form submission for adding a transaction

require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type        = $_POST['type'] ?? '';
    $category    = trim($_POST['category'] ?? '');
    $amount      = floatval($_POST['amount'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $date        = $_POST['date'] ?? date('Y-m-d');

    // Basic validation
    if ($type && $category && $amount > 0 && $date) {
        addTransaction($type, $category, $amount, $description, $date);
        header("Location: index.php?msg=added");
    } else {
        header("Location: index.php?msg=error");
    }
    exit;
}

header("Location: index.php");
exit;
?>
