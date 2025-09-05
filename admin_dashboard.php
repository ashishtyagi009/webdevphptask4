<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?form=login");
    exit();
}

$username = $_SESSION['username'];

// ---------------- Handle Role Update ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $userId = (int)$_POST['user_id'];
    $newRole = $_POST['role'];

    $stmt = $conn->prepare("UPDATE users SET role=? WHERE id=?");
    $stmt->bind_param("si", $newRole, $userId);
    $stmt->execute();
    $stmt->close();

    $conn->query("INSERT INTO activity_log (user_id, action, details) 
                  VALUES ({$_SESSION['user_id']}, 'Role Update', 'Changed role of user ID $userId to $newRole')");
}

// ---------------- Handle Password Reset ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $userId = (int)$_POST['user_id'];
    $newPassword = $_POST['new_password'];

    if (!empty($newPassword)) {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $hashed, $userId);
        $stmt->execute();
        $stmt->close();

        $conn->query("INSERT INTO activity_log (user_id, action, details) 
                      VALUES ({$_SESSION['user_id']}, 'Password Reset', 'Changed password of user ID $userId')");
    }
}

// ---------------- Handle User Deletion ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $userId = (int)$_POST['user_id'];
    if ($userId !== $_SESSION['user_id']) { // prevent self-delete
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();

        $conn->query("INSERT INTO activity_log (user_id, action, details) 
                      VALUES ({$_SESSION['user_id']}, 'Delete User', 'Deleted user ID $userId')");
    }
}

// ---------------- Stats + Data ----------------
$totalUsers = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$totalPosts = $conn->query("SELECT COUNT(*) as c FROM posts")->fetch_assoc()['c'];
$recentPosts = $conn->query("SELECT * FROM posts ORDER BY created_at DESC LIMIT 5");
$users = $conn->query("SELECT id, username, role FROM users ORDER BY id ASC");
$logs = $conn->query("SELECT activity_log.*, users.username 
                      FROM activity_log 
                      LEFT JOIN users ON activity_log.user_id = users.id 
                      ORDER BY activity_log.created_at DESC 
                      LIMIT 10");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <h2>👑 Admin Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($username); ?> (Admin)</p>
    <a href="logout.php" class="btn btn-danger">Logout</a>

    <hr>
    <div class="row">
        <div class="col-md-6">
            <div class="card text-bg-primary mb-3">
                <div class="card-body">
                    <h4>Total Users</h4>
                    <p class="fs-3"><?php echo $totalUsers; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card text-bg-success mb-3">
                <div class="card-body">
                    <h4>Total Posts</h4>
                    <p class="fs-3"><?php echo $totalPosts; ?></p>
                </div>
            </div>
        </div>
    </div>

    <h4>Recent Posts</h4>
    <ul class="list-group mb-4">
        <?php while ($row = $recentPosts->fetch_assoc()): ?>
            <li class="list-group-item">
                <strong><?php echo htmlspecialchars($row['title']); ?></strong> 
                by User <?php echo $row['user_id']; ?> 
                <small>(<?php echo $row['created_at']; ?>)</small>
            </li>
        <?php endwhile; ?>
    </ul>

    <h4>Manage Users</h4>
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>User ID</th>
                <th>Username</th>
                <th>Role</th>
                <th>Change Role</th>
                <th>Reset Password</th>
                <th>Delete User</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><span class="badge bg-info"><?php echo $u['role']; ?></span></td>
                    <td>
                        <form method="POST" class="d-flex">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <select name="role" class="form-select form-select-sm me-2">
                                <option value="user" <?php if ($u['role']=='user') echo 'selected'; ?>>User</option>
                                <option value="editor" <?php if ($u['role']=='editor') echo 'selected'; ?>>Editor</option>
                                <option value="admin" <?php if ($u['role']=='admin') echo 'selected'; ?>>Admin</option>
                            </select>
                            <button type="submit" name="update_role" class="btn btn-sm btn-primary">Update</button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" class="d-flex">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <input type="password" name="new_password" placeholder="New Password" class="form-control form-control-sm me-2" required>
                            <button type="submit" name="reset_password" class="btn btn-sm btn-warning">Change</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                        <form method="POST">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <button type="submit" name="delete_user" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                        </form>
                        <?php else: ?>
                            <span class="text-muted">N/A</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <h4>Activity Log (Last 10)</h4>
    <ul class="list-group">
        <?php while ($log = $logs->fetch_assoc()): ?>
            <li class="list-group-item">
                <strong><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></strong>
                - <?php echo htmlspecialchars($log['action']); ?> :
                <?php echo htmlspecialchars($log['details']); ?>
                <small class="text-muted">(<?php echo $log['created_at']; ?>)</small>
            </li>
        <?php endwhile; ?>
    </ul>
</body>
</html>
