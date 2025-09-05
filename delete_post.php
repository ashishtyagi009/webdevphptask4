<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?form=login");
    exit();
}

$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'] ?? 'user';

// Check if post exists
$stmt = $conn->prepare("SELECT user_id FROM posts WHERE id=?");
$stmt->bind_param("i", $postId);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    header("Location: dashboard.php");
    exit();
}

$stmt->bind_result($postOwnerId);
$stmt->fetch();
$stmt->close();

// RBAC: user can delete own posts, editor/admin can delete all
if ($role === 'editor' || $role === 'admin' || $postOwnerId == $userId) {
    $stmt = $conn->prepare("DELETE FROM posts WHERE id=?");
    $stmt->bind_param("i", $postId);
    $stmt->execute();
    $stmt->close();

    // Log activity
    $details = "Deleted post ID $postId";
    $logStmt = $conn->prepare("INSERT INTO activity_log (user_id, action, details) VALUES (?, 'Delete Post', ?)");
    $logStmt->bind_param("is", $userId, $details);
    $logStmt->execute();
    $logStmt->close();
}

header("Location: dashboard.php");
exit();
?>
