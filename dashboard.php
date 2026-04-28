<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Fetch approved users
$approved_users_query = "SELECT COUNT(*) AS approved_users FROM users WHERE status = 'approved'";
$approved_users_result = $conn->query($approved_users_query);
$approved_users = $approved_users_result->fetch_assoc()["approved_users"];

// Fetch pending users
$pending_users_query = "SELECT COUNT(*) AS pending_users FROM users WHERE status = 'pending'";
$pending_users_result = $conn->query($pending_users_query);
$pending_users = $pending_users_result->fetch_assoc()["pending_users"];

// Fetch total jobs
$total_jobs_query = "SELECT COUNT(*) AS total_jobs FROM jobs";
$total_jobs_result = $conn->query($total_jobs_query);
$total_jobs = $total_jobs_result->fetch_assoc()["total_jobs"];

// Fetch job applicants
$job_applicants_query = "SELECT COUNT(*) AS total_job_applicants FROM job_applications";
$job_applicants_result = $conn->query($job_applicants_query);
$total_job_applicants = $job_applicants_result->fetch_assoc()["total_job_applicants"];

// Fetch benefits applicants
$benefits_applicants_query = "SELECT COUNT(*) AS total_benefits_applicants FROM benefit_applications";
$benefits_applicants_result = $conn->query($benefits_applicants_query);
$total_benefits_applicants = $benefits_applicants_result->fetch_assoc()["total_benefits_applicants"];

// Fetch latest job postings
$latest_jobs_query = "SELECT id, job_title, company_name, location, preferred_sex, salary, image, created_at FROM jobs ORDER BY created_at DESC LIMIT 6";
$latest_jobs_result = $conn->query($latest_jobs_query);

// Check if the query executed successfully
if (!$latest_jobs_result) {
    die("Error fetching jobs: " . $conn->error);
}

// Fetch OFW Applications (if role is OFW)
$my_applications_result = null;
$completion_percentage = 0;
$recently_viewed_jobs = [];
if (isset($_SESSION["role"]) && $_SESSION["role"] == "ofw") {
    $user_id = $_SESSION["user_id"];
    $app_query = "SELECT ba.status, ba.applied_at, b.title, ba.application_type 
                  FROM benefit_applications ba 
                  JOIN benefits b ON ba.benefit_id = b.id 
                  WHERE ba.user_id = ? 
                  ORDER BY ba.applied_at DESC LIMIT 5";
    $stmt = $conn->prepare($app_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $my_applications_result = $stmt->get_result();

    // Fetch latest news (From Cache or API)
    $news_items = [];
    $cache_file = __DIR__ . '/cache/news_cache.json';
    
    if (file_exists($cache_file)) {
        $news_items = json_decode(file_get_contents($cache_file), true);
    }
    
    // If cache is empty, try to fetch immediately
    if (empty($news_items)) {
        $api_url = "https://api.rss2json.com/v1/api.json?rss_url=" . urlencode("https://owwa.gov.ph/feed/");
        $json = @file_get_contents($api_url);
        if ($json) {
            $data = json_decode($json, true);
            if ($data && $data['status'] == 'ok') {
                foreach ($data['items'] as $item) {
                    $news_items[] = [
                        'title' => $item['title'],
                        'link' => $item['link'],
                        'date' => $item['pubDate'],
                        'content' => strip_tags($item['description'])
                    ];
                }
            }
        }
    }
    // Limit to 3 items
    $news_items = array_slice($news_items, 0, 3);

    // Fetch recently viewed jobs
    if (!empty($_SESSION['viewed_jobs'])) {
        $viewed_ids = implode(',', $_SESSION['viewed_jobs']);
        $viewed_jobs_query = "SELECT id, job_title, company_name, image FROM jobs WHERE id IN ($viewed_ids) ORDER BY FIELD(id, $viewed_ids)";
        $viewed_jobs_result = $conn->query($viewed_jobs_query);
        if ($viewed_jobs_result) {
            $recently_viewed_jobs = $viewed_jobs_result->fetch_all(MYSQLI_ASSOC);
        }
    }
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
        .main-content {
            margin-left: 256px;
            padding: 20px;
            min-height: 100vh;
            background: url('images/back2.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        /* Footer */
        .footer {
            position: fixed;
            left: 250px;
            bottom: 0;
            width: calc(100% - 250px);  

            color: white;
            text-align: center;
            padding: 10px;
        }
        /* Clickable cards hover effect */
        a.text-decoration-none .card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        a.text-decoration-none .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .welcome-banner {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-left: 5px solid #0d6efd;
        }
        .icon-square {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            font-size: 1.5rem;
            border-radius: 0.75rem;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <header class="welcome-banner d-flex justify-content-between align-items-center">
        <div>
            <h2 class="fw-bold text-dark mb-1">Welcome back, <?php echo ucfirst($_SESSION["role"]); ?>! 👋</h2>
            <p class="text-muted mb-0">Here is your dashboard overview.</p>
        </div>
        <div class="d-none d-md-block">
            <span class="badge bg-white text-primary border border-primary px-3 py-2 rounded-pill shadow-sm">
                <i class="bi bi-calendar-event me-2"></i><?= date("F d, Y") ?>
            </span>
        </div>
    </header>

    <?php if ($_SESSION["role"] == "admin") { ?>
        <!-- Admin Dashboard Stats -->
        <section class="row row-cols-1 row-cols-sm-2 row-cols-lg-5 g-3 mb-4" aria-label="Admin Statistics">
            <div class="col">
                <a href="manage_users.php?status=approved" class="text-decoration-none">
                    <div class="card text-white bg-primary h-100 shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-2 opacity-75">Approved Users</h6>
                                <p class="card-text display-6 fw-bold mb-0"><?php echo $approved_users; ?></p>
                            </div>
                            <i class="bi bi-person-check-fill fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col">
                <a href="manage_users.php?status=pending" class="text-decoration-none">
                    <div class="card text-white bg-danger h-100 shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-2 opacity-75">Pending Users</h6>
                                <p class="card-text display-6 fw-bold mb-0"><?php echo $pending_users; ?></p>
                            </div>
                            <i class="bi bi-person-exclamation fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col">
                <a href="manage_jobs.php" class="text-decoration-none">
                    <div class="card text-white bg-warning h-100 shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-2 opacity-75">Total Jobs</h6>
                                <p class="card-text display-6 fw-bold mb-0"><?php echo $total_jobs; ?></p>
                            </div>
                            <i class="bi bi-briefcase-fill fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col">
                <a href="manage_applications.php" class="text-decoration-none">
                    <div class="card text-white bg-success h-100 shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-2 opacity-75">Job Applicants</h6>
                                <p class="card-text display-6 fw-bold mb-0"><?php echo $total_job_applicants; ?></p>
                            </div>
                            <i class="bi bi-file-earmark-person-fill fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col">
                <a href="view_benefit_applications.php" class="text-decoration-none">
                    <div class="card text-white bg-info h-100 shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-2 opacity-75">Benefits Applicants</h6>
                                <p class="card-text display-6 fw-bold mb-0"><?php echo $total_benefits_applicants; ?></p>
                            </div>
                            <i class="bi bi-heart-pulse-fill fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>
        </section>
          <!-- Latest Jobs Section -->
          <section class="card mt-4" aria-label="Latest Jobs">
            <div class="card-header bg-success text-white">
                <h5>Latest Job Postings</h5>
            </div>
            <div class="card-body">
                <?php if ($latest_jobs_result->num_rows > 0) { ?>
                    <div class="row">
                        <?php while ($job = $latest_jobs_result->fetch_assoc()) { ?>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100 shadow-sm" style="cursor: pointer;" 
                                     data-bs-toggle="modal" data-bs-target="#jobDetailsModal"
                                     data-title="<?= htmlspecialchars($job['job_title']) ?>"
                                     data-company="<?= htmlspecialchars($job['company_name']) ?>"
                                     data-location="<?= htmlspecialchars($job['location']) ?>"
                                     data-salary="<?= htmlspecialchars($job['salary']) ?>"
                                     data-sex="<?= htmlspecialchars($job['preferred_sex']) ?>"
                                     data-image="<?= !empty($job['image']) ? 'uploads/'.htmlspecialchars($job['image']) : '' ?>">
                                    <?php if (!empty($job["image"])) { ?>
                                        <img src="uploads/<?= htmlspecialchars($job["image"]); ?>" class="card-img-top" alt="Job Image" style="height: 200px; object-fit: cover;">
                                    <?php } else { ?>
                                        <div class="card-img-top bg-secondary text-white d-flex justify-content-center align-items-center" style="height: 200px;">
                                            <span>No Image</span>
                                        </div>
                                    <?php } ?>
                                    <div class="card-body">
                                        <h5 class="card-title text-truncate"><?= htmlspecialchars($job["job_title"]); ?></h5>
                                        <p class="card-text"><small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($job["location"]); ?></small></p>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <p class="text-muted">No jobs added yet.</p>
                <?php } ?>
            </div>
        </div>
        </div>
    </div>
  </div>
    <?php } elseif ($_SESSION["role"] == "ofw") { ?>
        <!-- My Benefit Applications Section -->
        <div class="row">
            <div class="col-lg-8">
                <!-- My Benefit Applications Section -->
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>My Benefit Applications</h5>
                        <a href="benefits.php" class="btn btn-sm btn-light text-primary fw-bold">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if ($my_applications_result && $my_applications_result->num_rows > 0) { ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4">Benefit Title</th>
                                            <th>Assistance Type</th>
                                            <th>Date Applied</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($app = $my_applications_result->fetch_assoc()) { ?>
                                            <tr>
                                                <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($app['title']) ?></td>
                                                <td class="text-secondary"><?= htmlspecialchars($app['application_type']) ?></td>
                                                <td class="text-muted small"><i class="bi bi-calendar3 me-1"></i><?= date("M d, Y", strtotime($app['applied_at'])) ?></td>
                                                <td>
                                                    <?php 
                                                        $status = strtolower($app['status']);
                                                        $badgeClass = 'bg-secondary';
                                                        if ($status == 'approved') $badgeClass = 'bg-success';
                                                        elseif ($status == 'pending') $badgeClass = 'bg-warning text-dark';
                                                        elseif ($status == 'rejected') $badgeClass = 'bg-danger';
                                                    ?>
                                                    <span class="badge rounded-pill <?= $badgeClass ?> px-3 py-2"><?= ucfirst($status) ?></span>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } else { ?>
                            <div class="text-center py-4">
                                <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                                <p class="text-muted mt-2 mb-0">You haven't applied for any benefits yet.</p>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <!-- Latest Jobs Section -->
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="card-header bg-dark text-white py-3">
                        <h5 class="mb-0"><i class="bi bi-briefcase-fill me-2"></i>Latest Job Postings</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($latest_jobs_result->num_rows > 0) { ?>
                            <div class="row">
                                <?php mysqli_data_seek($latest_jobs_result, 0); // Reset pointer for reuse ?>
                                <?php while ($job = $latest_jobs_result->fetch_assoc()) { ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card h-100 shadow-sm" style="cursor: pointer;" 
                                             data-bs-toggle="modal" data-bs-target="#jobDetailsModal"
                                             data-title="<?= htmlspecialchars($job['job_title']) ?>"
                                             data-company="<?= htmlspecialchars($job['company_name']) ?>"
                                             data-location="<?= htmlspecialchars($job['location']) ?>"
                                             data-salary="<?= htmlspecialchars($job['salary']) ?>"
                                             data-sex="<?= htmlspecialchars($job['preferred_sex']) ?>"
                                             data-image="<?= !empty($job['image']) ? 'uploads/'.htmlspecialchars($job['image']) : '' ?>">
                                            <?php if (!empty($job["image"])) { ?>
                                                <img src="uploads/<?= htmlspecialchars($job["image"]); ?>" class="card-img-top" alt="Job Image" style="height: 150px; object-fit: cover;">
                                            <?php } else { ?>
                                                <div class="card-img-top bg-secondary text-white d-flex justify-content-center align-items-center" style="height: 150px;">
                                                    <span>No Image</span>
                                                </div>
                                            <?php } ?>
                                            <div class="card-body">
                                                <h6 class="card-title text-truncate fw-bold"><?= htmlspecialchars($job["job_title"]); ?></h6>
                                                <p class="card-text mb-0"><small class="text-muted"><i class="bi bi-building"></i> <?= htmlspecialchars($job["company_name"]); ?></small></p>
                                                <p class="card-text"><small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($job["location"]); ?></small></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } else { ?>
                            <p class="text-muted">No jobs added yet.</p>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <!-- Recently Viewed Jobs -->
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-eye-fill me-2"></i>Recently Viewed Jobs</h5>
                    </div>
                    <?php if (!empty($recently_viewed_jobs)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recently_viewed_jobs as $job): ?>
                                <a href="view_jobs.php" class="list-group-item list-group-item-action d-flex align-items-center">
                                    <img src="<?= !empty($job['image']) ? 'uploads/'.htmlspecialchars($job['image']) : 'https://via.placeholder.com/60' ?>" alt="Job" class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                    <div>
                                        <h6 class="mb-1 fw-bold text-truncate"><?= htmlspecialchars($job['job_title']) ?></h6>
                                        <p class="mb-0 small text-muted"><?= htmlspecialchars($job['company_name']) ?></p>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="card-body text-center text-muted py-4">
                            <i class="bi bi-clock-history fs-3"></i>
                            <p class="mt-2 mb-0">Jobs you view will appear here.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Latest News -->
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="bi bi-newspaper me-2"></i>Latest News</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if (!empty($news_items)): ?>
                            <?php foreach ($news_items as $news_item): ?>
                                <a href="<?= htmlspecialchars($news_item['link']) ?>" target="_blank" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1 fw-bold text-truncate"><?= htmlspecialchars($news_item['title']) ?></h6>
                                        <small class="text-muted"><?= date("M d", strtotime($news_item['date'])) ?></small>
                                    </div>
                                    <p class="mb-1 small text-muted text-truncate"><?= htmlspecialchars($news_item['content']) ?></p>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="list-group-item text-center text-muted py-4">
                                <i class="bi bi-newspaper fs-3"></i>
                                <p class="mt-2 mb-0">No news available.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>
</div>

<!-- Footer -->
<div class="footer">
    &copy; <?php echo date("Y"); ?> OFW Management System | All Rights Reserved
</div>

<!-- Job Details Modal -->
<div class="modal fade" id="jobDetailsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalJobTitle">Job Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <img id="modalJobImage" src="" class="img-fluid mb-3 rounded" style="width: 100%; height: 250px; object-fit: cover; display: none;">
        <h4 id="modalJobTitleHeader" class="mb-3"></h4>
        <p><strong><i class="bi bi-building"></i> Company:</strong> <span id="modalCompany"></span></p>
        <p><strong><i class="bi bi-geo-alt"></i> Location:</strong> <span id="modalLocation"></span></p>
        <p><strong><i class="bi bi-cash"></i> Salary:</strong> <span id="modalSalary"></span></p>
        <p><strong><i class="bi bi-gender-ambiguous"></i> Preferred Sex:</strong> <span id="modalSex"></span></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var jobModal = document.getElementById('jobDetailsModal');
    jobModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        document.getElementById('modalJobTitle').innerText = button.getAttribute('data-title');
        document.getElementById('modalJobTitleHeader').innerText = button.getAttribute('data-title');
        document.getElementById('modalCompany').innerText = button.getAttribute('data-company');
        document.getElementById('modalLocation').innerText = button.getAttribute('data-location');
        document.getElementById('modalSalary').innerText = button.getAttribute('data-salary');
        document.getElementById('modalSex').innerText = button.getAttribute('data-sex');
        
        var img = document.getElementById('modalJobImage');
        var imgSrc = button.getAttribute('data-image');
        if (imgSrc) {
            img.src = imgSrc;
            img.style.display = 'block';
        } else {
            img.style.display = 'none';
        }
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>