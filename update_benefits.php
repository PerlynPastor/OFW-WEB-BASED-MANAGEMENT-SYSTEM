<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Handle Delete Benefit
if (isset($_GET["delete"])) {
    $id = intval($_GET["delete"]);
    $query = "DELETE FROM benefits WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Benefit deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete benefit.";
    }
    $stmt->close();
    header("Location: update_benefits.php");
    exit();
}

// Fetch all benefits
$benefits_query = "SELECT * FROM benefits ORDER BY created_at DESC";
$benefits_result = $conn->query($benefits_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Benefits</title>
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

<!-- Main Content -->
<div class="content">

    <div class="d-flex align-items-center mb-3">
        <h2 class="me-3 text-white">Manage Benefits</h2>
        <a href="add_benefits.php" class="btn btn-primary btn-sm">+ Add Benefits</a>
    </div>

    <!-- Flash messages -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <!-- Benefits Table -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Expiration Date</th>
                        <th>Status</th>
                        <th>Published At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = 1;
                    while ($benefit = $benefits_result->fetch_assoc()) { ?>
                        <tr>
                            <td><?= $count++; ?></td>
                            <td><?= htmlspecialchars($benefit["title"]); ?></td>
                            <td><?= nl2br(htmlspecialchars($benefit["description"])); ?></td>
                            <td><?= date("M d, Y", strtotime($benefit["expiration_date"])); ?></td>
                            <td>
                                <?php 
                                $expiration_date = $benefit["expiration_date"];
                                $current_date = date("Y-m-d");
                                if ($expiration_date && $expiration_date < $current_date) {
                                    echo '<span class="badge bg-danger">Expired</span>';
                                } else {
                                    echo '<span class="badge bg-success">Active</span>';
                                }
                                ?>
                            </td>
                            <td><?= date("M d, Y", strtotime($benefit["created_at"])); ?></td>
                            <td>
                                <a href="edit_benefits.php?id=<?= $benefit['id']; ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i> Edit</a>
                                <a href="update_benefits.php?delete=<?= $benefit['id']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this benefit?');">
                                   <i class="bi bi-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if($benefits_result->num_rows == 0) { ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">No benefits found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
