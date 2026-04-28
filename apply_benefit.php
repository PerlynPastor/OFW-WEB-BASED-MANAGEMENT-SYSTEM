<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "ofw") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

if (isset($_GET['id'])) {
    $benefit_id = intval($_GET['id']);
    $query = "SELECT * FROM benefits WHERE id = $benefit_id";
    $result = $conn->query($query);
    
    if ($result->num_rows == 0) {
        echo "<script>alert('Benefit not found!'); window.location.href='benefits.php';</script>";
        exit();
    }
    $benefit = $result->fetch_assoc();
} else {
    header("Location: benefits.php");
    exit();
}

// Parse requirements - properly handle line breaks
$requirements_list = [];
if (!empty($benefit['requirements'])) {
    // Split by newline and filter out empty lines
    $raw_requirements = preg_split('/\r\n|\r|\n/', $benefit['requirements']);
    foreach ($raw_requirements as $req) {
        $req = trim($req);
        if (!empty($req)) {
            $requirements_list[] = $req;
        }
    }
} else {
    // Fallback for old records
    $requirements_list = ['Death Certificate', 'Burial Permit', 'Valid IDs', 'CENOMAR', 'Proof of Relationship', 'Passport', 'Police Report'];
}

// If still empty after parsing, use default
if (empty($requirements_list)) {
    $requirements_list = ['Death Certificate', 'Burial Permit', 'Valid IDs'];
}

// Handle Application Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION["user_id"];
    $benefit_id = intval($_POST["benefit_id"]);
    $application_type = mysqli_real_escape_string($conn, $_POST["application_type"]);
    $documents = "";

    // Handle Multiple Document Uploads
    $target_dir = "uploads/";
    $uploaded_files = [];
    $all_uploads_successful = true;

    foreach ($requirements_list as $index => $req_name) {
        $input_name = "req_" . $index;
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $req_name));
        if (empty($slug)) $slug = "req" . $index;

        if (!empty($_FILES[$input_name]["name"])) {
            // Check for upload errors
            if ($_FILES[$input_name]['error'] !== UPLOAD_ERR_OK) {
                // If a required file has an upload error, fail the entire process
                if (true) { // Assuming all listed requirements are mandatory
                    $all_uploads_successful = false;
                    break; 
                }
            }

            $filename = time() . "_" . $slug . "_" . basename($_FILES[$input_name]["name"]);
            if (move_uploaded_file($_FILES[$input_name]["tmp_name"], $target_dir . $filename)) {
                $uploaded_files[] = $filename;
            } else {
                // If moving a required file fails, fail the entire process
                if (true) {
                    $all_uploads_successful = false;
                    break;
                }
            }
        } else {
            // A required file was not submitted at all
            $all_uploads_successful = false;
            break;
        }
    }

    // If any required upload failed, clean up and show an error
    if (!$all_uploads_successful) {
        // Delete any files that were successfully uploaded during this attempt
        foreach ($uploaded_files as $file) {
            if (file_exists($target_dir . $file)) {
                unlink($target_dir . $file);
            }
        }
        echo "<script>alert('A required file upload failed. Please ensure all required documents are selected and try again.'); window.history.back();</script>";
        exit();
    }

    $documents = implode(",", $uploaded_files);

    // Check if already applied
    $check_stmt = $conn->prepare("SELECT id FROM benefit_applications WHERE user_id = ? AND benefit_id = ?");
    $check_stmt->bind_param("ii", $user_id, $benefit_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo "<script>alert('You have already applied for this benefit.'); window.location.href='benefits.php';</script>";
    } else {
        $stmt = $conn->prepare("INSERT INTO benefit_applications (user_id, benefit_id, application_type, documents, status, applied_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("iiss", $user_id, $benefit_id, $application_type, $documents);
        
        if ($stmt->execute()) {
            echo "<script>alert('Application submitted successfully!'); window.location.href='benefits.php';</script>";
        } else {
            echo "<script>alert('Error submitting application.');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply Benefit</title>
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
        .compact-form .form-control, .compact-form .form-select {
            padding: 0.5rem;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-3 position-relative">
        <h3 class="w-100 text-center m-3 text-white fw-bold">Apply for Benefit</h3>
        <a href="benefits.php" class="btn btn-secondary btn-sm position-absolute end-0">
            Back to Benefits
        </a>
    </div>
    
    <div class="d-flex justify-content-center">
        <div class="card shadow-lg border-0" style="max-width: 900px; width: 100%;">
            <div class="card-body p-4">
                <h5 class="text-center text-primary"><?= htmlspecialchars($benefit['title']) ?></h5>
                <p class="text-center text-muted"><?= htmlspecialchars($benefit['description']) ?></p>
                <hr>
                <form id="applicationForm" method="POST" enctype="multipart/form-data" class="compact-form">
                    <input type="hidden" name="benefit_id" value="<?= $benefit['id'] ?>">
                    
                    <div class="card mb-3 border-primary">
                        <div class="card-header bg-primary text-white fw-bold">
                            <i class="bi bi-check-circle-fill me-2"></i>Step 1: Select Assistance Type
                        </div>
                        <div class="card-body bg-light">
                            <div class="form-group">
                                <label class="form-label fw-bold">Type of Assistance:</label>
                                <select name="application_type" class="form-select" required>
                                    <option value="" disabled selected>Select an option</option>
                                    <option value="Death Assistance">Death Assistance</option>
                                    <option value="Burial Assistance">Burial Assistance</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <h5 class="mt-3 mb-3 text-primary fw-bold"><i class="bi bi-file-earmark-arrow-up-fill me-2"></i>Step 2: Upload Required Documents</h5>
                    <p class="text-muted mb-3 small">Please upload each required document separately below.</p>
                    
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
                        <button type="submit" id="submitBtn" class="btn btn-success btn-lg px-5" disabled>Submit Application</button>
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

document.addEventListener("DOMContentLoaded", function() {
    const submitBtn = document.getElementById("submitBtn");
    const requiredInputs = document.querySelectorAll("input[required], select[required]");

    function checkInputs() {
        let allFilled = true;
        requiredInputs.forEach(input => {
            if (!input.value) allFilled = false;
        });
        submitBtn.disabled = !allFilled;
    }

    requiredInputs.forEach(input => input.addEventListener("change", checkInputs));
    checkInputs(); // Initial check
});

document.getElementById("applicationForm").addEventListener("submit", function(event) {
    var confirmation = confirm("Are you sure you want to submit this application? Please review all your details and uploaded documents.");
    if (!confirmation) {
        event.preventDefault(); // Stop form submission if user clicks "Cancel"
    }
});
</script>
</body>
</html>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
