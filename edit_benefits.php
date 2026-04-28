<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

if (!isset($_GET["id"])) {
    echo "<script>alert('Invalid Benefit ID!'); window.location.href='update_benefits.php';</script>";
    exit();
}

$benefit_id = intval($_GET["id"]);

// Fetch existing benefit
$query = "SELECT * FROM benefits WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $benefit_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Benefit not found!'); window.location.href='update_benefits.php';</script>";
    exit();
}

$benefit = $result->fetch_assoc();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = mysqli_real_escape_string($conn, $_POST["title"]);
    $description = mysqli_real_escape_string($conn, $_POST["description"]);
    
    $req_options = isset($_POST['req_options']) ? $_POST['req_options'] : [];
    $req_custom = isset($_POST['req_custom']) ? trim($_POST['req_custom']) : '';
    if (!empty($req_custom)) {
        $req_options = array_merge($req_options, array_map('trim', explode("\n", $req_custom)));
    }
    // Don't escape requirements - we need actual line breaks, not escaped ones
    $requirements = implode("\n", array_filter($req_options));
    
    $expiration_date = mysqli_real_escape_string($conn, $_POST["expiration_date"]);

    $updateQuery = "UPDATE benefits SET title = ?, description = ?, requirements = ?, expiration_date = ? WHERE id = ?";
    $stmtUpdate = $conn->prepare($updateQuery);
    $stmtUpdate->bind_param("ssssi", $title, $description, $requirements, $expiration_date, $benefit_id);

    if ($stmtUpdate->execute()) {
        $_SESSION['message'] = "Benefit updated successfully!";
        header("Location: update_benefits.php");
        exit();
    } else {
        $error = "Failed to update benefit.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Benefits</title>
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
            width: 35%;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-3 position-relative">
        <h2 class="w-100 text-center m-3 text-white fw-bold">Edit Benefits</h2>

        <a href="update_benefits.php" class="btn btn-secondary btn-sm position-absolute end-0">
            Back to Manage Benefits
        </a>
    </div>

    <?php if (isset($error)) : ?>
        <div class="alert alert-danger"><?= $error; ?></div>
    <?php endif; ?>

    <div class="d-flex justify-content-center">
        <div class="card shadow-sm" style="max-width: 850px; width: 100%;">
            <div class="card-body">

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control"
                               value="<?= htmlspecialchars($benefit['title']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="5" required><?= htmlspecialchars($benefit['description']); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Requirements</label>
                        <div class="row g-2 mb-2">
                            <?php 
                            // Parse requirements properly - same as apply_benefit.php
                            $current_reqs = [];
                            if (!empty($benefit['requirements'])) {
                                $raw_requirements = preg_split('/\r\n|\r|\n/', $benefit['requirements']);
                                foreach ($raw_requirements as $req) {
                                    $req = trim($req);
                                    if (!empty($req)) {
                                        $current_reqs[] = $req;
                                    }
                                }
                            }
                            
                            $common_reqs = ['Death Certificate', 'Burial Permit', 'Valid IDs', 'CENOMAR', 'Proof of Relationship', 'Passport', 'Police Report', 'Official Receipt'];
                            foreach ($common_reqs as $req) {
                                $checked = in_array($req, $current_reqs) ? 'checked' : '';
                                echo '<div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="req_options[]" value="'.$req.'" id="req_'.str_replace(' ', '', $req).'" '.$checked.'>
                                            <label class="form-check-label" for="req_'.str_replace(' ', '', $req).'">'.$req.'</label>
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
                        <label class="form-label">Expiration Date</label>
                        <input type="date" name="expiration_date" class="form-control" value="<?= htmlspecialchars($benefit['expiration_date']); ?>" required>
                    </div>

                    <div class="text-center">
                        <button type="submit" name="update_benefits" class="btn btn-success">Update Benefits</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
