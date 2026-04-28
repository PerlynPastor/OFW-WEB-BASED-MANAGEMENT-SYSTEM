<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

if (!isset($_GET['id'])) {
    echo "<script>alert('Invalid Job ID!'); window.location.href='manage_jobs.php';</script>";
    exit();
}

$job_id = $_GET['id'];

// Fetch job from database
$stmt = $conn->prepare("SELECT * FROM jobs WHERE id = ?");
$stmt->bind_param("i", $job_id);
$stmt->execute();
$result = $stmt->get_result();
$job = $result->fetch_assoc();
$stmt->close();

if (!$job) {
    echo "<script>alert('Job not found!'); window.location.href='manage_jobs.php';</script>";
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $job_title = mysqli_real_escape_string($conn, $_POST['job_title']);
    $company_name = mysqli_real_escape_string($conn, $_POST['company_name']);
    $preferred_sex = mysqli_real_escape_string($conn, $_POST['preferred_sex']);
    $salary = mysqli_real_escape_string($conn, $_POST['salary']);
    
    $req_options = isset($_POST['req_options']) ? $_POST['req_options'] : [];
    $req_custom = isset($_POST['req_custom']) ? trim($_POST['req_custom']) : '';
    if (!empty($req_custom)) {
        $req_options = array_merge($req_options, array_map('trim', explode("\n", $req_custom)));
    }
    // Don't escape requirements - we need actual line breaks, not escaped ones
    $requirements = implode("\n", array_filter($req_options));
    
    $image = $job['image']; // Keep existing image by default

    // Handle New Image Upload
    if (!empty($_FILES["image"]["name"])) {
        $target_dir = "uploads/";
        $image = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $image);
    }

    $stmt = $conn->prepare("UPDATE jobs SET job_title=?, company_name=?, preferred_sex=?, salary=?, requirements=?, image=? WHERE id=?");
    $stmt->bind_param("ssssssi", $job_title, $company_name, $preferred_sex, $salary, $requirements, $image, $job_id);
    $stmt->execute();
    $stmt->close();

    echo "<script>alert('Job updated successfully!'); window.location.href='manage_jobs.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Job</title>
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
            box-shadow: 0px 4px 10px rgba(13, 12, 12, 0.83);
        }
        .btn-success {
            width: 50%;
        }
       
        
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="content">

   
    <div class="d-flex justify-content-between align-items-center mb-3 position-relative">
        <h2 class="w-100 text-center m-3 text-white fw-bold">Edit Job</h2>
        <a href="manage_jobs.php" class="btn btn-secondary btn-sm position-absolute end-0">
            Back to Manage Jobs
        </a>
    </div>


    <div class="d-flex justify-content-center">
        <div class="card shadow-sm" style="max-width: 600px; width: 100%;">


            <div class="card-custom p-4">

                <form method="POST" enctype="multipart/form-data">

                    <div class="mb-3">
                        <label class="form-label">Job Title</label>
                        <input type="text" name="job_title" class="form-control" 
                               value="<?php echo isset($job['job_title']) ? htmlspecialchars($job['job_title']) : ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Company Name</label>
                        <input type="text" name="company_name" class="form-control" 
                               value="<?php echo isset($job['company_name']) ? htmlspecialchars($job['company_name']) : ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Preferred Sex</label>
                        <select name="preferred_sex" class="form-control" required>
                            <option value="Any" <?php echo (isset($job['preferred_sex']) && $job['preferred_sex']=='Any') ? 'selected' : ''; ?>>Any</option>
                            <option value="Male" <?php echo (isset($job['preferred_sex']) && $job['preferred_sex']=='Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($job['preferred_sex']) && $job['preferred_sex']=='Female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Salary</label>
                        <input type="text" name="salary" class="form-control" 
                               value="<?php echo isset($job['salary']) ? htmlspecialchars($job['salary']) : ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Requirements</label>
                        <div class="row g-2 mb-2">
                            <?php 
                            // Parse requirements properly - same as apply_job.php
                            $current_reqs = [];
                            if (!empty($job['requirements'])) {
                                $raw_requirements = preg_split('/\r\n|\r|\n/', $job['requirements']);
                                foreach ($raw_requirements as $req) {
                                    $req = trim($req);
                                    if (!empty($req)) {
                                        $current_reqs[] = $req;
                                    }
                                }
                            }
                            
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
                                $checked = in_array($req, $current_reqs) ? 'checked' : '';
                                echo '<div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="req_options[]" value="'.$req.'" id="req_'.preg_replace('/[^a-zA-Z0-9]/', '', $req).'" '.$checked.'>
                                            <label class="form-check-label" for="req_'.preg_replace('/[^a-zA-Z0-9]/', '', $req).'">'.$req.'</label>
                                        </div>
                                      </div>';
                            }
                            $other_reqs = array_diff($current_reqs, $common_reqs);
                            ?>
                        </div>
                        <label class="form-label small text-muted">Other Requirements (One per line)</label>
                        <textarea name="req_custom" class="form-control" rows="3"><?= htmlspecialchars(implode("\n", $other_reqs)) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Current Image</label><br>
                        <?php if (!empty($job['image'])) { ?>
                            <img src="uploads/<?= htmlspecialchars($job['image']); ?>" style="width: 150px; border-radius: 5px;" class="mb-2">
                        <?php } ?>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Upload a new image to replace the current one.</small>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-success">Update Job</button>
                    </div>

                </form>

            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
