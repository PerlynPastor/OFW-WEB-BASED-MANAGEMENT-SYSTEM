<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

if (!isset($_GET["id"])) {
    header("Location: update_news.php");
    exit();
}

$id = intval($_GET["id"]);

// Fetch existing news
$query = "SELECT * FROM news WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$news = $result->fetch_assoc();
$stmt->close();

// Handle Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_news"])) {
    $title = mysqli_real_escape_string($conn, $_POST["title"]);
    $content = mysqli_real_escape_string($conn, $_POST["content"]);
    $image = $news['image']; // Keep existing image by default

    // Handle New Image Upload
    if (!empty($_FILES["image"]["name"])) {
        $target_dir = "uploads/";
        $image = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $image);
    }

    $update_query = "UPDATE news SET title = ?, content = ?, image = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sssi", $title, $content, $image, $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "News updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update news.";
    }

    $stmt->close();
    header("Location: update_news.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit News</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background: url('images/back2.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .content {
            margin-left: 256px;
            padding: 20px;
        }
        .card-custom {
            background: #fff;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.1);
        }
        .btn-success {
            width: 35%;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Page Content -->
<div class="content">

    <!-- Title + Back Button -->
    <div class="d-flex justify-content-between align-items-center mb-3 position-relative">
        <h2 class="w-100 text-center m-3 text-white fw-bold">Edit News</h2>
        <a href="update_news.php" class="btn btn-secondary btn-sm position-absolute end-0">
            Back to Manage News
        </a>
    </div>

    <!-- Card -->
    <div class="d-flex justify-content-center">
        <div class="card shadow-sm" style="max-width: 850px; width: 100%;">
            <div class="card-body">

                <form method="POST" enctype="multipart/form-data">

                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control"
                               value="<?php echo htmlspecialchars($news['title']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea name="content" class="form-control" rows="5" required><?= htmlspecialchars($news['content']); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Current Image</label><br>
                        <?php if (!empty($news['image'])) { ?>
                            <img src="uploads/<?= htmlspecialchars($news['image']); ?>" style="width: 150px; border-radius: 5px;" class="mb-2">
                        <?php } ?>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Upload a new image to replace the current one.</small>
                    </div>

                    <div class="text-center">
                        <button type="submit" name="update_news" class="btn btn-success">Update News</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
