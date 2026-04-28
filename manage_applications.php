<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Handle Delete Application
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Get documents path to delete file
    $stmt = $conn->prepare("SELECT documents FROM job_applications WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $files = explode(',', $row['documents']);
        foreach ($files as $file) {
            if (!empty($file) && file_exists("uploads/" . trim($file))) {
                unlink("uploads/" . trim($file));
            }
        }
    }
    $stmt->close();

    $conn->query("DELETE FROM job_applications WHERE id = $delete_id");
    echo "<script>alert('Application deleted successfully!'); window.location.href='manage_applications.php';</script>";
}

// Pagination
$limit_options = [10, 20, 50, 100];
$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], $limit_options) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get search term
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// Base query and where clause
$base_query = "FROM job_applications a JOIN jobs j ON a.job_id = j.id";
$where_clause = "";
$params = [];
$types = "";

if (!empty($search_term)) {
    $where_clause = " WHERE a.full_name LIKE ? OR j.job_title LIKE ?";
    $search_like = "%" . $search_term . "%";
    $params[] = $search_like;
    $params[] = $search_like;
    $types .= "ss";
}

// Count total rows
$total_query = "SELECT COUNT(a.id) as total " . $base_query . $where_clause;
$stmt_total = $conn->prepare($total_query);
if (!empty($params)) {
    $stmt_total->bind_param($types, ...$params);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);
$stmt_total->close();

// Sorting
$sort_mapping = [
    'job_title' => 'j.job_title',
    'company_name' => 'j.company_name',
    'full_name' => 'a.full_name',
    'applied_at' => 'a.applied_at'
];
$sort = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_mapping) ? $_GET['sort'] : 'applied_at';
$order = isset($_GET['order']) && strtoupper($_GET['order']) == 'ASC' ? 'ASC' : 'DESC';
$sort_sql = $sort_mapping[$sort];

// Fetch applications with pagination
$applications_query = "SELECT a.id, j.job_title, j.company_name, a.full_name, a.email, a.phone, a.documents, a.applied_at " . $base_query . $where_clause . " ORDER BY $sort_sql $order LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($applications_query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$applications_result = $stmt->get_result();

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
        @media print {
            .sidebar, .btn, form, .no-print { display: none !important; }
            .content { margin: 0 !important; padding: 0 !important; }
            body { background: none !important; color: black !important; }
            .text-white { color: black !important; }
            .card { border: none !important; shadow: none !important; }
            table { width: 100% !important; border-collapse: collapse !important; }
            th, td { border: 1px solid #000 !important; color: black !important; }
            th:last-child, td:last-child { display: none !important; }
            a { text-decoration: none !important; color: black !important; }
            .badge { border: 1px solid #000; color: black !important; background: none !important; }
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
            <h2 class="text-white mb-0">Manage Applicants</h2>
            <button onclick="window.print()" class="btn btn-success btn-sm no-print">
                <i class="bi bi-printer"></i> Print
            </button>
        </div>

        <!-- RIGHT SIDE -->
        <form method="GET" class="d-flex gap-2 align-items-center ms-auto">
            <div class="text-nowrap text-white-50">Show:</div>
            <select name="limit" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="10" <?= ($limit == 10) ? 'selected' : '' ?>>10</option>
                <option value="20" <?= ($limit == 20) ? 'selected' : '' ?>>20</option>
                <option value="50" <?= ($limit == 50) ? 'selected' : '' ?>>50</option>
                <option value="100" <?= ($limit == 100) ? 'selected' : '' ?>>100</option>
            </select>

            <input type="text" name="search" class="form-control" placeholder="Search by Name or Job Title..." value="<?= htmlspecialchars($search_term) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>

            <?php if(!empty($search_term)): ?>
                <a href="manage_applications.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>

    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th><?= sortLink('job_title', 'Job Title', $sort, $order) ?></th>
                        <th><?= sortLink('company_name', 'Company', $sort, $order) ?></th>
                        <th><?= sortLink('full_name', 'Applicant Name', $sort, $order) ?></th>
                        <th>Contact Info</th>
                        <th>Documents</th>
                        <th><?= sortLink('applied_at', 'Applied At', $sort, $order) ?></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = $offset + 1;
                    while ($applicant = $applications_result->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($applicant["job_title"]); ?></td>
                            <td><?php echo htmlspecialchars($applicant["company_name"]); ?></td>
                            <td><?php echo htmlspecialchars($applicant["full_name"]); ?></td>
                            <td>
                                <small>Email: <?php echo htmlspecialchars($applicant["email"]); ?></small><br>
                                <small>Phone: <?php echo htmlspecialchars($applicant["phone"]); ?></small>
                            </td>
                            <td>
                                <?php if (!empty($applicant['documents'])): ?>
                                    <?php 
                                    $file_list = [];
                                    $files_arr = explode(',', $applicant['documents']);
                                    foreach ($files_arr as $file) {
                                        $file = trim($file);
                                        if(empty($file)) continue;
                                        $file_list[] = ['file' => $file, 'label' => basename($file)];
                                    }
                                    $files_json = htmlspecialchars(json_encode($file_list), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <button class="btn btn-info btn-sm text-white" data-files="<?= $files_json ?>" onclick="viewDocuments(this)"><i class="bi bi-folder2-open"></i> View Files</button>
                                <?php else: ?>
                                    <span class="text-muted">No Documents</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date("M d, Y", strtotime($applicant["applied_at"])); ?></td>
                            <td>
                                <a href="edit_application.php?id=<?= $applicant['id']; ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                                <a href="manage_applications.php?delete_id=<?= $applicant['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this application?');"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if($applications_result->num_rows == 0): ?>
                        <tr><td colspan="8" class="text-center text-muted">No applications found.</td></tr>
                    <?php endif; ?>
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

<!-- Documents Modal -->
<div class="modal fade" id="documentsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="bi bi-file-earmark-text-fill me-2"></i>Submitted Documents</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <ul class="list-group list-group-flush" id="fileList">
            <!-- Files will be loaded here via JS -->
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
function viewDocuments(btn) {
    const files = JSON.parse(btn.getAttribute('data-files'));
    const list = document.getElementById('fileList');
    list.innerHTML = '';

    files.forEach(file => {
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center';
        li.innerHTML = `
            <span class="text-truncate" style="max-width: 200px;">${file.label}</span>
            <a href="uploads/${file.file}" class="btn btn-sm btn-outline-primary" target="_blank"><i class="bi bi-eye"></i> View</a>
        `;
        list.appendChild(li);
    });

    var myModal = new bootstrap.Modal(document.getElementById('documentsModal'));
    myModal.show();
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>