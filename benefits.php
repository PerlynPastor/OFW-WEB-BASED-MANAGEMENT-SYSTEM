<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

$user_role = $_SESSION["role"]; // Get user role from session

// Handle Delete Application (For OFW)
if (isset($_GET['delete_application_id']) && $user_role == 'ofw') {
    $app_id = intval($_GET['delete_application_id']);
    $user_id = $_SESSION['user_id'];

    // Fetch documents to delete files, and confirm ownership/status
    $stmt = $conn->prepare("SELECT documents FROM benefit_applications WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->bind_param("ii", $app_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $files = explode(',', $row['documents']);
        foreach ($files as $file) {
            $file = trim($file);
            if (!empty($file) && file_exists("uploads/" . $file)) {
                unlink("uploads/" . $file);
            }
        }
        // Use prepared statement for deletion
        $delete_stmt = $conn->prepare("DELETE FROM benefit_applications WHERE id = ? AND user_id = ?");
        $delete_stmt->bind_param("ii", $app_id, $user_id);
        $delete_stmt->execute();
        $delete_stmt->close();

        echo "<script>alert('Application deleted successfully!'); window.location.href='benefits.php';</script>";
    } else {
        echo "<script>alert('Application cannot be deleted. It may have already been processed.'); window.location.href='benefits.php';</script>";
    }
    $stmt->close();
    exit();
}

// Fetch benefits from the database
$benefits_query = "SELECT id, title, description, expiration_date, created_at FROM benefits ORDER BY created_at DESC";
$benefits_result = $conn->query($benefits_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benefits - OFW Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            background: url('images/back2.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .content {
            margin-left: 256px;
            padding: 20px;
        }
        .table thead {
            background: #007bff;
            color: white;
        }
        .table td, .table th {
            vertical-align: middle;
        }
        .btn-sm {
            width: auto;
        }
        @media print {
            body { background: none; }
            .content {
                margin-left: 0;
                padding: 0;
                background: none;
            }
            .d-print-none, .btn, th:last-child, td:last-child {
                display: none !important;
            }
            .text-white, .text-white-50 {
                color: #000 !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar (Same as Dashboard) -->
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-0">
        <h2 class="text-white fw-bold">OFW Benefits</h2>
        
    </div>

    <p class="text-white-50">Here are the latest benefits provided by the admin.</p>

    <?php if ($benefits_result->num_rows > 0) { ?>
        <div class="card shadow-sm">
            <div class="card-body p-0">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Expiration Date</th>
                    <th>Status</th>
                    <th>Date Added</th>
                    <th>Action</th>
                </tr>
            </thead>


            <tbody>
                <?php while ($benefit = $benefits_result->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($benefit["title"]); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($benefit["description"])); ?></td>
                        <td><?php echo date("M d, Y", strtotime($benefit["expiration_date"])); ?></td>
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
                        <td><?php echo date("M d, Y", strtotime($benefit["created_at"])); ?></td>

                        <td>
                            <?php if ($user_role == 'ofw'): ?>
                                <?php
                                $b_id = $benefit["id"];
                                $u_id = $_SESSION["user_id"];
                                $expiration_date = $benefit["expiration_date"];
                                $current_date = date("Y-m-d");

                                if ($expiration_date && $expiration_date < $current_date) {
                                    echo '<span class="badge bg-secondary">Expired</span>';
                                } else {
                                    $check_stmt = $conn->prepare("SELECT id, status FROM benefit_applications WHERE user_id = ? AND benefit_id = ?");
                                    $check_stmt->bind_param("ii", $u_id, $b_id);
                                    $check_stmt->execute();
                                    $check_result = $check_stmt->get_result();

                                    if ($check_result->num_rows > 0) {
                                        $row = $check_result->fetch_assoc();

                                        if ($row["status"] == "pending") {
                                            echo '<span class="badge bg-warning text-dark">Pending</span>';
                                            echo '<div class="mt-2">';
                                            echo '<a href="edit_benefit_application.php?id='.$row['id'].'" class="btn btn-warning btn-sm me-1"><i class="bi bi-pencil-square"></i></a>';
                                            echo '<a href="benefits.php?delete_application_id='.$row['id'].'" class="btn btn-danger btn-sm" onclick="return confirm(\'Are you sure you want to delete this application?\');"><i class="bi bi-trash"></i></a>';
                                            echo '</div>';
                                        } elseif ($row["status"] == "approved") {
                                            echo '<span class="badge bg-success">Approved</span>';
                                        } elseif ($row["status"] == "rejected") {
                                            echo '<span class="badge bg-danger">Rejected</span>';
                                        }
                                    } else {
                                        echo '<a href="apply_benefit.php?id='.$b_id.'" class="btn btn-primary btn-sm">Apply</a>';
                                    }
                                    $check_stmt->close();
                                }
                                ?>
                            <?php elseif ($user_role == 'admin'): ?>
                                <a href="edit_benefits.php?id=<?= $benefit['id']; ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                                <a href="update_benefits.php?delete=<?= $benefit['id']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this benefit?');">
                                   <i class="bi bi-trash"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
            </div>
        </div>
    <?php } else { ?>
        <p class="text-muted">No benefits have been added yet.</p>
    <?php } ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
