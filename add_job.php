<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $job_title = mysqli_real_escape_string($conn, $_POST["job_title"]);
    $company_name = mysqli_real_escape_string($conn, $_POST["company_name"]);
    $location = mysqli_real_escape_string($conn, $_POST["location"]);
    $preferred_sex = mysqli_real_escape_string($conn, $_POST["preferred_sex"]);
    $salary = mysqli_real_escape_string($conn, $_POST["salary"]);
    
    $req_options = isset($_POST['req_options']) ? $_POST['req_options'] : [];
    $req_custom = isset($_POST['req_custom']) ? trim($_POST['req_custom']) : '';
    if (!empty($req_custom)) {
        $req_options = array_merge($req_options, array_map('trim', explode("\n", $req_custom)));
    }
    // Don't escape requirements - we need actual line breaks, not escaped ones
    $requirements = implode("\n", array_filter($req_options));
    
    $image = "";

    // Handle Image Upload
    if (!empty($_FILES["image"]["name"])) {
        $target_dir = "uploads/";
        $image = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $image);
    }

    $stmt = $conn->prepare("INSERT INTO jobs (job_title, company_name, location, preferred_sex, salary, requirements, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $job_title, $company_name, $location, $preferred_sex, $salary, $requirements, $image);
    $stmt->execute();
    $stmt->close();

    echo "<script>alert('Job added successfully!'); window.location.href='manage_jobs.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Job</title>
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
        .card-custom {
            background: #fff;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.1);
        }
        .btn-success {
            width: 50%;
        }
       
        
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Page Content -->
<div class="content">

    <!-- Title + Back Button -->
    <div class="d-flex justify-content-between align-items-center mb-3 position-relative">
        <h2 class="w-100 text-center m-3 text-white fw-bold">Add New Job</h2>
        <a href="manage_jobs.php" class="btn btn-secondary btn-sm position-absolute end-0">
            Back to Manage Jobs
        </a>
    </div>



    <div class="d-flex justify-content-center">
        <div class="card shadow-sm" style="max-width: 600px; width: 100%;">

            <div class="card-custom">
                <form method="POST" enctype="multipart/form-data">

                    <div class="mb-3">
                        <label class="form-label">Job Title</label>
                        <input type="text" name="job_title" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Company Name</label>
                        <input type="text" name="company_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Preferred Sex</label>
                        <select name="preferred_sex" class="form-control" required>
                            <option value="Any">Any</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Salary</label>
                        <input type="text" name="salary" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Requirements</label>
                        <div class="row g-2 mb-2">
                            <?php 
                            $common_reqs = [
                                'Passport: Valid for at least six months.',
                                'Employment Contract: Signed and verified by the Philippine embassy/labor office in the destination country.',
                                'Work Visa/Permit: Proper documentation to work legally.',
                                'Medical Certificate: Valid, DOH-accredited clinic clearance.',
                                'NBI Clearance: Valid for travel/work abroad.',
                                'PSA Birth Certificate: Valid for identification.',
                                'Transcript of Records/Diploma: Educational background.',
                                'Resume/CV: Updated work history.',
                                'Photos: 2x2 pictures.'
                            ];
                            foreach ($common_reqs as $req) {
                                echo '<div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="req_options[]" value="'.$req.'" id="req_'.preg_replace('/[^a-zA-Z0-9]/', '', $req).'">
                                            <label class="form-check-label" for="req_'.preg_replace('/[^a-zA-Z0-9]/', '', $req).'">'.$req.'</label>
                                        </div>
                                      </div>';
                            }
                            ?>
                        </div>
                        <label class="form-label small text-muted">Other Requirements (One per line)</label>
                        <textarea name="req_custom" class="form-control" rows="3" placeholder="Enter other requirements..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Upload Image (Optional)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-success">Add Job</button>
                    </div>

                </form>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
