<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

/* ===============================
   HANDLE APPROVE / REJECT ACTION
   =============================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["application_id"], $_POST["action"])) {
    $application_id = intval($_POST["application_id"]);
    $action = $_POST["action"];

    if (in_array($action, ["approved", "rejected"])) {
        $stmt = $conn->prepare("UPDATE benefit_applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $application_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: view_benefit_applications.php");
    exit();
}

/* ===============================
   FETCH BENEFIT APPLICATIONS
   =============================== */
$query = "
    SELECT 
        ba.id AS application_id,
        b.title AS benefit_title,
        ba.application_type,
        ba.documents,
        u.name AS ofw_name,
        u.email AS ofw_email,
        ba.applied_at,
        ba.status
    FROM benefit_applications ba
    INNER JOIN users u ON ba.user_id = u.id
    INNER JOIN benefits b ON ba.benefit_id = b.id
    ORDER BY ba.applied_at DESC
";

$result = $conn->query($query);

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
    <div class="d-flex align-items-center gap-2 mb-4">
        <h2 class="text-white">Benefits Applicants</h2>
        <button onclick="window.print()" class="btn btn-success btn-sm no-print">
            <i class="bi bi-printer"></i> Print
        </button>
    </div>

    <?php if ($result->num_rows > 0) { ?>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Benefit</th>
                            <th>Applicant</th>
                            <th>Application Type</th>
                            <th>Date Applied</th>
                            <th>Documents</th>
                            <th>Status</th>
                            <th style="width: 15%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td><?= htmlspecialchars($row['benefit_title']) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['ofw_name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($row['ofw_email']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($row['application_type']) ?></td>
                            <td><?= date("M d, Y h:i A", strtotime($row['applied_at'])) ?></td>
                            <td>
                                <?php if (!empty($row['documents'])) { ?>
                                    <?php 
                                    $file_list = [];
                                    $files_arr = explode(',', $row['documents']);
                                    foreach ($files_arr as $file) {
                                        $file = trim($file);
                                        if(empty($file)) continue;
                                        if (preg_match('/^\d+_([a-zA-Z0-9_]+)_/', $file, $matches)) {
                                            $label = ucwords(str_replace('_', ' ', $matches[1]));
                                        } else {
                                            $label = "Document";
                                        }
                                        $file_list[] = ['file' => $file, 'label' => $label];
                                    }
                                    $files_json = htmlspecialchars(json_encode($file_list), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <button class="btn btn-info btn-sm text-white" data-files="<?= $files_json ?>" onclick="viewDocuments(this)">
                                        <i class="bi bi-folder2-open"></i> View Files
                                    </button>
                                <?php } else { ?>
                                    <span class="text-muted">None</span>
                                <?php } ?>
                            </td>
                            <td>
                        <?php if ($row['status'] == 'pending') { ?>
                            <span class="badge bg-warning">Pending</span>
                        <?php } elseif ($row['status'] == 'approved') { ?>
                            <span class="badge bg-success">Approved</span>
                        <?php } else { ?>
                            <span class="badge bg-danger">Rejected</span>
                        <?php } ?>
                    </td>
                            <td>
                        <?php if ($row['status'] == 'pending') { ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="application_id" value="<?= $row['application_id'] ?>">
                                <input type="hidden" name="action" value="approved">
                                <button class="btn btn-success btn-sm" title="Approve"><i class="bi bi-check-lg"></i></button>
                            </form>

                            <form method="POST" class="d-inline">
                                <input type="hidden" name="application_id" value="<?= $row['application_id'] ?>">
                                <input type="hidden" name="action" value="rejected">
                                <button class="btn btn-danger btn-sm" title="Reject"><i class="bi bi-x-lg"></i></button>
                            </form>
                        <?php } else { ?>
                            <em class="text-muted">Done</em>
                        <?php } ?>
                    </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php } else { ?>
        <div class="alert alert-light text-center">No benefit applications yet.</div>
    <?php } ?>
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
            <div>
                <i class="bi bi-file-earmark-check text-success me-2"></i>
                <span class="fw-bold">${file.label}</span>
            </div>
            <div>
                <a href="uploads/${file.file}" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="bi bi-eye"></i> View</a>
                <a href="uploads/${file.file}" class="btn btn-sm btn-outline-primary" download>
                    <i class="bi bi-download"></i> Download
                </a>
            </div>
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
