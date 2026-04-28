<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Automatically delete logs older than 30 days
$conn->query("DELETE FROM activity_logs WHERE created_at < NOW() - INTERVAL 30 DAY");

// Pagination
$limit_options = [10, 20, 50, 100, 200];
$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], $limit_options) ? (int)$_GET['limit'] : 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';

$where_sql = "";
$params = [];
$types = "";

if (!empty($search)) {
    $where_sql .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($date)) {
    $where_sql .= " AND DATE(l.created_at) = ?";
    $params[] = $date;
    $types .= "s";
}

// Sorting
$sort_mapping = [
    'name' => 'u.name',
    'role' => 'u.role',
    'action' => 'l.action',
    'ip_address' => 'l.ip_address',
    'created_at' => 'l.created_at'
];
$sort = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_mapping) ? $_GET['sort'] : 'created_at';
$order = isset($_GET['order']) && strtoupper($_GET['order']) == 'ASC' ? 'ASC' : 'DESC';
$sort_sql = $sort_mapping[$sort];

// Count total logs with filters
$total_query = "SELECT COUNT(*) as total FROM activity_logs l JOIN users u ON l.user_id = u.id WHERE 1=1 $where_sql";
$stmt = $conn->prepare($total_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_result = $stmt->get_result();
$total_logs = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_logs / $limit);

// Fetch logs with filters
$query = "SELECT l.*, u.name, u.email, u.role 
          FROM activity_logs l 
          JOIN users u ON l.user_id = u.id 
          WHERE 1=1 $where_sql
          ORDER BY $sort_sql $order 
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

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
    <title>Activity Logs</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .content { margin-left: 256px; padding: 20px; min-height: 100vh; }
        body { background: url('images/back2.jpg') no-repeat center center fixed; background-size: cover; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="text-white">Activity Logs <small class="fs-6 text-white-50">(Auto-deleted after 30 days)</small></h2>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <div class="text-nowrap text-white-50">Show:</div>
            <select name="limit" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="10" <?= ($limit == 10) ? 'selected' : '' ?>>10</option>
                <option value="20" <?= ($limit == 20) ? 'selected' : '' ?>>20</option>
                <option value="50" <?= ($limit == 50) ? 'selected' : '' ?>>50</option>
                <option value="100" <?= ($limit == 100) ? 'selected' : '' ?>>100</option>
                <option value="200" <?= ($limit == 200) ? 'selected' : '' ?>>200</option>
            </select>
            <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($date) ?>"> 
            <input type="text" name="search" class="form-control" placeholder="Search User..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="export_logs.php?search=<?= urlencode($search) ?>&date=<?= urlencode($date) ?>" class="btn btn-success text-nowrap"><i class="bi bi-file-earmark-spreadsheet"></i> Export</a>
            
        </form>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th><?= sortLink('name', 'User', $sort, $order) ?></th>
                        <th><?= sortLink('role', 'Role', $sort, $order) ?></th>
                        <th><?= sortLink('action', 'Action', $sort, $order) ?></th>
                        <th><?= sortLink('ip_address', 'IP Address', $sort, $order) ?></th>
                        <th><?= sortLink('created_at', 'Time', $sort, $order) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($row['name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($row['email']) ?></small>
                            </td>
                            <td><span class="badge bg-secondary"><?= ucfirst($row['role']) ?></span></td>
                            <td>
                                <?php if ($row['action'] == 'Login'): ?>
                                    <span class="badge bg-success">Login</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Logout</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['ip_address']) ?></td>
                            <td><?= date("M d, Y h:i A", strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php } ?>
                    <?php if ($result->num_rows == 0): ?>
                        <tr><td colspan="5" class="text-center">No logs found.</td></tr>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>