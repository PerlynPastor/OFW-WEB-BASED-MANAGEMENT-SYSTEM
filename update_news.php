<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Handle Delete News
if (isset($_GET["delete"])) {
    $id = intval($_GET["delete"]);
    $query = "DELETE FROM news WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "News deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete news.";
    }
    $stmt->close();
    header("Location: update_news.php");
    exit();
}

// Fetch all news
$news_query = "SELECT * FROM news ORDER BY created_at DESC";
$news_result = $conn->query($news_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage News</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
/* Content section */
.content {
    margin-left: 256px;
    padding: 20px;
    min-height: 100vh;
}
body {
    background: url('images/back2.jpg') no-repeat center center fixed;
    background-size: cover;
}
</style>
</head>
<body>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<div class="content">

    <div class="d-flex align-items-center mb-3">
        <h2 class="me-3 text-white">Manage News</h2>
        <a href="add_news.php" class="btn btn-primary btn-sm">+ Add News</a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Title</th>
                <th>Image</th>
                <th>Content</th>
                <th>Published At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $count = 1;
            while ($news = $news_result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $count++; ?></td>
                    <td><?= htmlspecialchars($news["title"]); ?></td>
                    <td>
                        <?php if (!empty($news["image"])) { ?>
                            <img src="uploads/<?= htmlspecialchars($news["image"]); ?>" alt="News Image" style="width: 80px; height: auto; border-radius: 5px;">
                        <?php } else { ?>
                            <span class="text-muted">No Image</span>
                        <?php } ?>
                    </td>
                    <td><?= nl2br(htmlspecialchars($news["content"])); ?></td>
                    <td><?= $news["created_at"]; ?></td>
                    <td>
                        <a href="edit_news.php?id=<?= $news['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="update_news.php?delete=<?= $news['id']; ?>" 
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Are you sure you want to delete this news?');">
                           Delete
                        </a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
