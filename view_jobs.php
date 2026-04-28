<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "ofw") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

$ofw_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"]; // Fix undefined variable

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch available jobs and check if the OFW has already applied
$query = "SELECT jobs.*, 
                 (SELECT COUNT(*) FROM job_applications WHERE job_applications.ofw_id = ? AND job_applications.job_id = jobs.id) AS applied
          FROM jobs";

if (!empty($search)) {
    $query .= " WHERE (job_title LIKE ? OR location LIKE ?)";
}

$stmt = $conn->prepare($query);

if (!empty($search)) {
    $search_param = "%" . $search . "%";
    $stmt->bind_param("iss", $ofw_id, $search_param, $search_param);
} else {
    $stmt->bind_param("i", $ofw_id);
}

$stmt->execute();
$result = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile</title>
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
    .btn-sm {
        width: auto;
    }
    .job-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .job-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important;
    }
    @media print {
        .content {
            margin-left: 0;
            padding: 20px;
            background: none;
        }
        .job-card {
            page-break-inside: avoid;
            box-shadow: none !important;
        }
    }
</style>
</head>
<body>
<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Page Content -->
<div class="content">
    <div class="d-print-none d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-white fw-bold"><i class="bi bi-briefcase-fill me-2"></i>Available Jobs</h2>
        <div class="d-flex">
            <form method="GET" class="d-flex me-2" style="max-width: 300px;">
                <input class="form-control me-2" type="search" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-light text-primary fw-bold" type="submit"><i class="bi bi-search"></i></button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <?php while ($job = $result->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 rounded-4 overflow-hidden job-card">
                    <div class="position-relative">
                        <?php if (!empty($job["image"])) { ?>
                            <a href="#" data-bs-toggle="modal" data-bs-target="#imageModal" data-job-id="<?= $job['id'] ?>" onclick="document.getElementById('modalImage').src='uploads/<?= htmlspecialchars($job['image']); ?>'">
                                <img src="uploads/<?= htmlspecialchars($job["image"]); ?>" class="card-img-top" alt="Job Image" style="height: 200px; object-fit: cover;">
                            </a>
                        <?php } else { ?>
                            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="bi bi-briefcase fs-1 text-muted"></i>
                            </div>
                        <?php } ?>
                        <span class="badge bg-dark position-absolute top-0 end-0 m-3 shadow-sm"><?= htmlspecialchars($job["preferred_sex"]); ?></span>
                    </div>
                    
                    <div class="card-body d-flex flex-column p-4">
                        <h5 class="card-title fw-bold text-dark mb-1"><?= htmlspecialchars($job["job_title"]); ?></h5>
                        <p class="text-muted small mb-3"><i class="bi bi-building me-1"></i><?= htmlspecialchars($job["company_name"]); ?></p>
                        
                        <div class="mb-4">
                            <div class="d-flex align-items-center mb-2 text-secondary">
                                <i class="bi bi-geo-alt-fill me-2 text-danger"></i> <?= htmlspecialchars($job["location"]); ?>
                            </div>
                            <div class="d-flex align-items-center text-secondary">
                                <i class="bi bi-cash-stack me-2 text-success"></i> <?= htmlspecialchars($job["salary"]); ?>
                            </div>
                        </div>

                        <div class="mt-auto">
                            <?php if ($job["applied"] > 0): ?>
                                <button class="btn btn-secondary w-100 rounded-pill py-2" disabled><i class="bi bi-check-circle-fill me-1"></i> Applied</button>
                            <?php else: ?>
                                <a href="apply_job.php?job_id=<?= $job["id"]; ?>" class="btn btn-primary w-100 rounded-pill py-2 shadow-sm fw-bold">Apply Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade d-print-none" id="imageModal" tabindex="-1" aria-hidden="true">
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    var imageModal = document.getElementById('imageModal');
    imageModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var jobId = button.getAttribute('data-job-id');

        // Send the job ID to the tracking script
        if (jobId) {
            fetch('track_view.php?job_id=' + jobId);
        }

        // Populate modal content (if you have a job details modal)
        // ... your existing modal population logic
    });
});
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
