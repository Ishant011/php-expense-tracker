<?php
// delete.php - deletes a transaction by ID

require_once 'includes/functions.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    deleteTransaction((int)$_GET['id']);
    header("Location: index.php?msg=deleted");
} else {
    header("Location: index.php");
}
exit;
?>
