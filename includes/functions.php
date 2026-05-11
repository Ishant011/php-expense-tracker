<?php
// includes/functions.php

require_once 'db.php';

// Get all transactions with optional filters
function getTransactions($month = '', $year = '', $type = '', $category = '') {
    $db = getDB();
    $sql = "SELECT * FROM transactions WHERE 1=1";
    $params = [];

    if ($month && $year) {
        $sql .= " AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?";
        $params[] = $month;
        $params[] = $year;
    }
    if ($type) {
        $sql .= " AND type = ?";
        $params[] = $type;
    }
    if ($category) {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY transaction_date DESC, created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Add a new transaction
function addTransaction($type, $category, $amount, $description, $date) {
    $db = getDB();
    $sql = "INSERT INTO transactions (type, category, amount, description, transaction_date) VALUES (?, ?, ?, ?, ?)";
    $stmt = $db->prepare($sql);
    return $stmt->execute([$type, $category, $amount, $description, $date]);
}

// Delete a transaction
function deleteTransaction($id) {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM transactions WHERE id = ?");
    return $stmt->execute([$id]);
}

// Get totals (income, expense, balance)
function getTotals($month = '', $year = '') {
    $db = getDB();
    $where = "WHERE 1=1";
    $params = [];

    if ($month && $year) {
        $where .= " AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?";
        $params[] = $month;
        $params[] = $year;
    }

    $sql = "SELECT
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS total_expense
        FROM transactions $where";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $income  = $row['total_income']  ?? 0;
    $expense = $row['total_expense'] ?? 0;
    return [
        'income'  => $income,
        'expense' => $expense,
        'balance' => $income - $expense
    ];
}

// Get spending by category (for chart)
function getCategoryBreakdown($month = '', $year = '') {
    $db = getDB();
    $where = "WHERE type = 'expense'";
    $params = [];

    if ($month && $year) {
        $where .= " AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?";
        $params[] = $month;
        $params[] = $year;
    }

    $sql = "SELECT category, SUM(amount) AS total FROM transactions $where GROUP BY category ORDER BY total DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get monthly summary for bar chart (last 6 months)
function getMonthlySummary() {
    $db = getDB();
    $sql = "SELECT
        DATE_FORMAT(transaction_date, '%b %Y') AS month_label,
        YEAR(transaction_date) AS yr,
        MONTH(transaction_date) AS mn,
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expense
        FROM transactions
        GROUP BY yr, mn, month_label
        ORDER BY yr DESC, mn DESC
        LIMIT 6";
    $stmt = $db->query($sql);
    return array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
}

// Get all distinct categories
function getCategories() {
    $db = getDB();
    $stmt = $db->query("SELECT DISTINCT category FROM transactions ORDER BY category");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
