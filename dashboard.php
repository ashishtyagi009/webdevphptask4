<?php
session_start();
include 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?form=login");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// ---------------- Handle Create New Post ----------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == "create") {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if (!empty($title) && !empty($content)) {
        $stmt = $conn->prepare("INSERT INTO posts (user_id, title, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $title, $content);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - My Blog</title>
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }
        .header {
            background: rgba(44, 62, 80, 0.95);
            color: #fff;
            padding: 1rem 2rem;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .card {
            border-radius: 12px;
            border: none;
        }
        .card-body {
            padding: 1.5rem;
        }
        .post-title {
            font-weight: 600;
            font-size: 1.1rem;
        }
        .post-time {
            font-size: 0.85rem;
            color: gray;
        }
        .filter-bar {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
<div class="container py-4">

    <!-- Header -->
    <div class="header d-flex justify-content-between align-items-center shadow-sm">
        <h2 class="mb-0">Welcome, <?php echo htmlspecialchars($username); ?>!</h2>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>

    <!-- Content Layout -->
    <div class="row g-4">

        <!-- Left Side: Posts (60–70%) -->
        <div class="col-md-8">

            <!-- Search + Filters -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="filter-bar">
                        <input type="text" id="searchBox" class="form-control" placeholder="Search posts...">
                        <select id="filterTime" class="form-select">
                            <option value="">All Time</option>
                            <option value="24h">Last 24 Hours</option>
                            <option value="7d">Last 7 Days</option>
                            <option value="30d">Last 30 Days</option>
                        </select>
                        <button id="viewAllBtn" class="btn btn-secondary">Reset</button>
                    </div>
                </div>
            </div>

            <!-- Show Posts -->
            <h4 class="mb-3">Recent Posts</h4>
            <div id="postContainer">
                <!-- Posts will be loaded here dynamically -->
            </div>
        </div>

        <!-- Right Side: Create Post (30–40%) -->
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="mb-3">Create New Post</h4>
                    <form method="POST" action="dashboard.php">
                        <input type="text" name="title" class="form-control mb-3" placeholder="Post Title" required>
                        <textarea name="content" class="form-control mb-3" placeholder="Write your content..." rows="6" required></textarea>
                        <input type="hidden" name="action" value="create">
                        <button type="submit" class="btn btn-primary w-100">Add Post</button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
$(document).ready(function() {
    // Load all posts initially
    loadPosts("", "", 1);

    // Search while typing
    $("#searchBox").on("keyup", function() {
        let query = $(this).val();
        let filter = $("#filterTime").val();
        loadPosts(query, filter, 1);
    });

    // Time filter
    $("#filterTime").on("change", function() {
        let query = $("#searchBox").val();
        let filter = $(this).val();
        loadPosts(query, filter, 1);
    });

    // Reset button
    $("#viewAllBtn").click(function() {
        $("#searchBox").val("");
        $("#filterTime").val("");
        loadPosts("", "", 1);
    });

    // Function to load posts with AJAX
    function loadPosts(search, filter, page) {
        $.ajax({
            url: "search_posts.php",
            type: "GET",
            data: { search: search, filter: filter, page: page },
            success: function(data) {
                $("#postContainer").html(data);

                // Re-bind pagination links
                $(".pagination a").click(function(e) {
                    e.preventDefault();
                    let page = $(this).data("page");
                    loadPosts($("#searchBox").val(), $("#filterTime").val(), page);
                });
            }
        });
    }
});
</script>
</body>
</html>
