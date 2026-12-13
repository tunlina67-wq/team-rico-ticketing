<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// Only admin can delete tickets
if ($_SESSION['user']['role'] !== 'admin') {
    echo "Access Denied.";
    exit();
}

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // Delete related comments and remote sessions first (foreign key safety)
    $conn->query("DELETE FROM comments WHERE ticket_id = $id");
    $conn->query("DELETE FROM remote_sessions WHERE ticket_id = $id");
    $conn->query("DELETE FROM tickets WHERE ticket_id = $id");
}

header("Location: tickets.php");
exit();
