<?php
session_start();
include "config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$query = "SELECT id, name, email, role, address, contact, gender, status FROM users WHERE 1=1";

if ($status_filter == 'approved') {
    $query .= " AND status = 'approved'";
} elseif ($status_filter == 'pending') {
    $query .= " AND status = 'pending'";
}
if (!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
}

// Sorting
$sort_columns = ['name', 'email', 'role', 'address', 'contact', 'gender', 'status'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $sort_columns) ? $_GET['sort'] : 'name';
$order = isset($_GET['order']) && strtoupper($_GET['order']) == 'DESC' ? 'DESC' : 'ASC';

$query .= " ORDER BY $sort $order";

$result = mysqli_query($conn, $query);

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
    <title>Manage Users</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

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

<!-- Main Content -->
<div class="content">
    <div class="flex flex-wrap items-center gap-3 mb-6">
        <h2 class="text-2xl font-bold text-white mr-4">Manage Users</h2>
        <a href="add_user.php" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition duration-200 shadow-md hover:shadow-lg">
            <i class="bi bi-plus-circle mr-1"></i> Add User
        </a>
        <button onclick="window.print()" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition duration-200 shadow-md hover:shadow-lg">
            <i class="bi bi-printer mr-1"></i> Print
        </button>

        <div class="flex gap-1 ml-auto bg-white rounded-lg shadow-sm overflow-hidden">
            <a href="manage_users.php<?= !empty($search) ? '?search='.urlencode($search) : '' ?>" 
               class="px-4 py-2 text-sm font-medium transition duration-200 <?= $status_filter == '' ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' ?>">
                All
            </a>
            <a href="manage_users.php?status=approved<?= !empty($search) ? '&search='.urlencode($search) : '' ?>" 
               class="px-4 py-2 text-sm font-medium transition duration-200 <?= $status_filter == 'approved' ? 'bg-green-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' ?>">
                Approved
            </a>
            <a href="manage_users.php?status=pending<?= !empty($search) ? '&search='.urlencode($search) : '' ?>" 
               class="px-4 py-2 text-sm font-medium transition duration-200 <?= $status_filter == 'pending' ? 'bg-yellow-500 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' ?>">
                Pending
            </a>
        </div>

        <form method="GET" class="flex gap-2">
            <?php if($status_filter): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>"><?php endif; ?>
            <input type="text" name="search" 
                   class="px-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   placeholder="Search name or email..." 
                   value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition duration-200">
                <i class="bi bi-search"></i>
            </button>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-800 text-white">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold"><?= sortLink('name', 'Name', $sort, $order) ?></th>
                        <th class="px-6 py-4 text-left text-sm font-semibold"><?= sortLink('email', 'Email', $sort, $order) ?></th>
                        <th class="px-6 py-4 text-left text-sm font-semibold"><?= sortLink('role', 'Role', $sort, $order) ?></th>
                        <th class="px-6 py-4 text-left text-sm font-semibold"><?= sortLink('address', 'Address', $sort, $order) ?></th>
                        <th class="px-6 py-4 text-left text-sm font-semibold"><?= sortLink('contact', 'Contact', $sort, $order) ?></th>
                        <th class="px-6 py-4 text-left text-sm font-semibold"><?= sortLink('gender', 'Gender', $sort, $order) ?></th>
                        <th class="px-6 py-4 text-left text-sm font-semibold"><?= sortLink('status', 'Status', $sort, $order) ?></th>
                        <th class="px-6 py-4 text-left text-sm font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                    <tr class="hover:bg-gray-50 transition duration-150">
                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($row['name']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($row['email']) ?></td>
                        <td class="px-6 py-4 text-sm">
                            <span class="px-2 py-1 text-xs font-medium rounded-full <?= $row['role'] == 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' ?>">
                                <?= htmlspecialchars($row['role']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($row['address']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($row['contact']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($row['gender']) ?></td>
                        <td class="px-6 py-4 text-sm">
                            <?php if ($row['role'] == 'ofw' && $row['status'] != 'approved') { ?>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                            <?php } else { ?>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Approved</span>
                            <?php } ?>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div class="flex gap-2">
                                <?php if ($row['role'] == 'ofw' && $row['status'] != 'approved') { ?>
                                    <form method="POST" action="approve_user.php" class="inline">
                                        <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                        <button type="submit" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-medium rounded-md transition duration-200">
                                            Approve
                                        </button>
                                    </form>
                                <?php } ?>
                        
                                <a href="edit_user.php?id=<?= $row['id'] ?>" 
                                   class="px-3 py-1.5 bg-yellow-500 hover:bg-yellow-600 text-white text-xs font-medium rounded-md transition duration-200">
                                    Edit
                                </a>

                                <form method="POST" action="delete_user.php" class="inline">
                                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                    <button type="submit" 
                                            class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded-md transition duration-200" 
                                            onclick="return confirm('Are you sure you want to delete this user?');">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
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
