<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Approve Job
if (isset($_GET["approve_id"])) {
    $approve_id = $_GET["approve_id"];
    $query = "UPDATE jobs SET status = 'approved' WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $approve_id);
    $stmt->execute();
    header("Location: manage_jobs.php");
    exit();
}

// Delete Job
if (isset($_GET["delete_id"])) {
    $delete_id = $_GET["delete_id"];
    $query = "DELETE FROM jobs WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    header("Location: manage_jobs.php");
    exit();
}

// Pagination
$limit_options = [5, 10, 20, 50];
$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], $limit_options) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total rows
$total_result = $conn->query("SELECT COUNT(id) as total FROM jobs");
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Sorting
$sort_columns = ['job_title', 'company_name', 'location', 'preferred_sex', 'salary'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $sort_columns) ? $_GET['sort'] : 'created_at';
$order = isset($_GET['order']) && strtoupper($_GET['order']) == 'ASC' ? 'ASC' : 'DESC';

// Fetch Jobs with pagination
$jobs_query = "SELECT id, job_title, company_name, location, preferred_sex, salary, image FROM jobs ORDER BY $sort $order LIMIT $limit OFFSET $offset";
$jobs_result = $conn->query($jobs_query);

// Helper for sort links
function sortLink($col, $label, $current_sort, $current_order) {
    $new_order = ($current_sort === $col && $current_order === 'ASC') ? 'DESC' : 'ASC';
    $params = $_GET;
    $params['sort'] = $col;
    $params['order'] = $new_order;
    $url = '?' . http_build_query($params);
    $icon = ($current_sort === $col) ? 
            (($current_order === 'ASC') ? ' <i class="bi bi-arrow-up"></i>' : ' <i class="bi bi-arrow-down"></i>') : 
            ' <i class="bi bi-arrow-down-up text-white-50" style="font-size: 0.8em;"></i>';
    return "<a href=\"$url\" class=\"text-white text-decoration-none\">$label$icon</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - OFW Management System</title>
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

        <!-- LEFT SIDE -->
        <div class="d-flex align-items-center gap-2">
            <h2 class="text-white mb-0">Manage Jobs</h2>
            <a href="add_job.php" class="btn btn-primary btn-sm">
                + Add Job
            </a>
        </div>

        <!-- RIGHT SIDE -->
        <form method="GET" class="d-flex gap-2 align-items-center ms-auto">
            <div class="text-nowrap text-white-50">Show:</div>
            <select name="limit" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="5" <?= ($limit == 5) ? 'selected' : '' ?>>5</option>
                <option value="10" <?= ($limit == 10) ? 'selected' : '' ?>>10</option>
                <option value="20" <?= ($limit == 20) ? 'selected' : '' ?>>20</option>
                <option value="50" <?= ($limit == 50) ? 'selected' : '' ?>>50</option>
            </select>
        </form>

    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Image</th>
                        <th><?= sortLink('job_title', 'Job Title', $sort, $order) ?></th>
                        <th><?= sortLink('company_name', 'Company/Agency Name', $sort, $order) ?></th>
                        <th><?= sortLink('location', 'Location', $sort, $order) ?></th>
                        <th><?= sortLink('preferred_sex', 'Preferred Sex', $sort, $order) ?></th>
                        <th><?= sortLink('salary', 'Salary', $sort, $order) ?></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = $offset + 1;
                    while ($row = $jobs_result->fetch_assoc()) { ?>
                        <tr>
                            <td><?= $count++; ?></td>
                            <td>
                                <?php if (!empty($row["image"])) { ?>
                                    <a href="#" data-bs-toggle="modal" data-bs-target="#imageModal" onclick="document.getElementById('modalImage').src='uploads/<?= htmlspecialchars($row['image']); ?>'">
                                        <img src="uploads/<?= htmlspecialchars($row["image"]); ?>" alt="Job Image" style="width: 80px; height: auto; border-radius: 5px; cursor: pointer;">
                                    </a>
                                <?php } else { ?>
                                    <span class="text-muted">No Image</span>
                                <?php } ?>
                            </td>
                            <td><?= htmlspecialchars($row["job_title"]) ?></td>
                            <td><?= htmlspecialchars($row["company_name"]) ?></td>
                            <td><?= htmlspecialchars($row["location"]) ?></td>
                            <td><?= htmlspecialchars($row["preferred_sex"]) ?></td>
                            <td><?= htmlspecialchars($row["salary"]) ?></td>
                            <td>
                                <a href="edit_job.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil-square"></i> Edit</a>
                                <a href="?delete_id=<?= $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i> Delete</a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <nav class="mt-3">
        <ul class="pagination justify-content-center">
            <?php 
            $query_params = $_GET;
            for ($i = 1; $i <= $total_pages; $i++): 
                $query_params['page'] = $i;
                $page_link = '?' . http_build_query($query_params);
            ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="<?= $page_link ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>

</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Job Image</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img id="modalImage" src="" class="img-fluid" alt="Full Size Image">
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
