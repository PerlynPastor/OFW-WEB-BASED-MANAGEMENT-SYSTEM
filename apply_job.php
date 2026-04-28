<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "ofw") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

if (!isset($_GET["job_id"])) {
    echo "<script>alert('Invalid Job ID!'); window.location.href='view_jobs.php';</script>";
    exit();
}

$job_id = $_GET["job_id"];
$ofw_id = $_SESSION["user_id"];

// Fetch job details
$query = "SELECT * FROM jobs WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$result = $stmt->get_result();
$job = $result->fetch_assoc();
$stmt->close();

if (!$job) {
    echo "<script>alert('Job not found!'); window.location.href='view_jobs.php';</script>";
    exit();
}

// Parse requirements - properly handle line breaks
$requirements_list = [];
if (!empty($job['requirements'])) {
    // Split by newline and filter out empty lines
    $raw_requirements = preg_split('/\r\n|\r|\n/', $job['requirements']);
    foreach ($raw_requirements as $req) {
        $req = trim($req);
        if (!empty($req)) {
            $requirements_list[] = $req;
        }
    }
} else {
    // Default if no requirements specified
    $requirements_list = ['Resume'];
}

// If still empty after parsing, use default
if (empty($requirements_list)) {
    $requirements_list = ['Resume'];
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = mysqli_real_escape_string($conn, $_POST["full_name"]);
    $email = mysqli_real_escape_string($conn, $_POST["email"]);
    $phone = mysqli_real_escape_string($conn, $_POST["phone"]);
    
    // Handle Multiple Document Uploads
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $uploaded_files = [];
    $all_uploads_successful = true;

    foreach ($requirements_list as $index => $req_name) {
        $input_name = "req_" . $index;
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $req_name));
        if (empty($slug)) $slug = "req" . $index;

        if (!empty($_FILES[$input_name]["name"])) {
            $filename = time() . "_" . $slug . "_" . basename($_FILES[$input_name]["name"]);
            if (move_uploaded_file($_FILES[$input_name]["tmp_name"], $target_dir . $filename)) {
                $uploaded_files[] = $filename;
            } else {
                $all_uploads_successful = false;
                break;
            }
        } else {
            $all_uploads_successful = false;
            break;
        }
    }

    if (!$all_uploads_successful) {
        echo "<script>alert('Please upload all required documents.'); window.history.back();</script>";
        exit();
    }

    $documents = implode(",", $uploaded_files);

    // Check if already applied
    $check_query = "SELECT * FROM job_applications WHERE ofw_id = ? AND job_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $ofw_id, $job_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('You have already applied for this job!'); window.location.href='view_jobs.php';</script>";
    } else {
        // Insert application
        $apply_query = "INSERT INTO job_applications (ofw_id, job_id, full_name, email, phone, documents) 
                        VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($apply_query);
        $stmt->bind_param("iissss", $ofw_id, $job_id, $full_name, $email, $phone, $documents);
        $stmt->execute();
        echo "<script>alert('Application submitted successfully!'); window.location.href='view_jobs.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Job</title>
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
        .profile-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        .profile-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #007bff;
        }
        .form-control:focus {
            box-shadow: none;
            border-color: #007bff;
        }
        .btn-primary, .btn-success {
            width: 50%;
        }
        .upload-section {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
            border: 2px dashed #dee2e6;
            transition: all 0.3s ease;
        }
        .upload-section:hover {
            border-color: #0d6efd;
            background: #e7f1ff;
        }
        .card-header .badge {
            font-size: 0.9rem;
            padding: 6px 10px;
        }
        /* Compact card styling */
        .requirement-card {
            margin-bottom: 15px;
        }
        .requirement-card .card-header {
            padding: 10px 15px;
            font-size: 0.95rem;
        }
        .requirement-card .card-body {
            padding: 15px;
        }
        /* Compact form fields */
        .compact-form .mb-3 {
            margin-bottom: 1rem !important;
        }
        .compact-form .form-label {
            margin-bottom: 0.3rem;
            font-size: 0.9rem;
        }
        .compact-form .form-control {
            padding: 0.5rem;
        }
    </style>
</head>
    <body>
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>


        <!-- Page Content -->
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-3 position-relative">
                <h2 class="w-100 text-center m-3 text-white fw-bold">Apply for Job: <?= htmlspecialchars($job["job_title"]); ?></h2>
                <a href="view_jobs.php" class="btn btn-secondary btn-sm position-absolute end-0">
                    Back to Job Listings
                </a>
            </div>


            <div class="d-flex justify-content-center">
                <div class="card shadow-lg border-0 rounded-4" style="max-width: 900px; width: 100%;">
                    <div class="card-body p-4">
                        <form method="POST" enctype="multipart/form-data" class="compact-form">
                            <h5 class="mb-3 text-primary fw-bold"><i class="bi bi-person-lines-fill me-2"></i>Personal Information</h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone" class="form-control" required>
                                </div>
                            </div>
                            
                            <h5 class="mt-3 mb-3 text-primary fw-bold"><i class="bi bi-file-earmark-arrow-up-fill me-2"></i>Upload Requirements</h5>
                            <p class="text-muted mb-3 small">Please upload each required document separately below. Each requirement must be uploaded individually.</p>
                            
                            <div class="row g-2">
                                <?php foreach ($requirements_list as $index => $req_name): ?>
                                    <div class="col-12">
                                        <div class="card border-primary shadow-sm requirement-card">
                                            <div class="card-header bg-primary text-white d-flex align-items-center">
                                                <span class="badge bg-white text-primary me-2"><?= ($index + 1) ?></span>
                                                <strong class="small"><?= htmlspecialchars($req_name) ?></strong>
                                            </div>
                                            <div class="card-body">
                                                <div class="upload-section">
                                                    <label class="form-label fw-bold text-dark small mb-1">
                                                        <i class="bi bi-cloud-upload me-1"></i>Upload Document:
                                                    </label>
                                                    <input 
                                                        type="file" 
                                                        name="req_<?= $index ?>" 
                                                        id="req_<?= $index ?>" 
                                                        class="form-control form-control-sm" 
                                                        required 
                                                        onchange="previewImage(this)"
                                                        accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                                    <div class="form-text small">
                                                        <i class="bi bi-info-circle me-1"></i>
                                                        PDF, DOC, DOCX, JPG, PNG (Max 5MB)
                                                    </div>
                                                </div>
                                                
                                                <div id="preview-container-req_<?= $index ?>" class="mt-2 p-2 bg-light rounded" style="display: none;">
                                                    <div class="d-flex align-items-center text-success mb-1 small">
                                                        <i class="bi bi-check-circle-fill me-1"></i>
                                                        <strong>File Uploaded</strong>
                                                    </div>
                                                    <div class="preview-content">
                                                        <img id="preview-req_<?= $index ?>" class="rounded border mb-1" style="max-width: 100%; max-height: 120px; object-fit: contain; display: none;">
                                                        <div id="filename-req_<?= $index ?>" class="text-muted" style="font-size: 0.8rem;"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="text-center mt-3">
                                <button type="submit" class="btn btn-success btn-lg px-5 shadow-sm">Submit Application</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

<script>
function previewImage(input) {
    var index = input.id;
    var preview = document.getElementById('preview-' + index);
    var previewContainer = document.getElementById('preview-container-' + index);
    var filename = document.getElementById('filename-' + index);
    
    if (input.files && input.files[0]) {
        var file = input.files[0];
        filename.textContent = 'File: ' + file.name + ' (' + (file.size / 1024).toFixed(2) + ' KB)';
        
        // Only preview if it is an image
        if (file.type.startsWith('image/')) {
            var reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                previewContainer.style.display = 'block';
            }
            reader.readAsDataURL(file);
        } else {
            preview.style.display = 'none';
            previewContainer.style.display = 'block';
        }
    } else {
        preview.style.display = 'none';
        previewContainer.style.display = 'none';
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>
