<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"]; // Get user role from session

// Fetch user details
$query = "SELECT name, email, contact, address, profile_picture FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle form submission for updating profile
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $name = $_POST["name"];
    $contact = $_POST["contact"];
    $address = $_POST["address"];

    $params = [$name, $contact, $address];
    $types = "sss";
    $update_query_sql = "UPDATE users SET name = ?, contact = ?, address = ?";

    // Handle profile picture upload
    if (!empty($_FILES["profile_picture"]["name"])) {
        $target_dir = "uploads/";
        $file_name = basename($_FILES["profile_picture"]["name"]);
        $target_file = $target_dir . time() . "_" . $file_name;
        if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $target_file)) {
            $update_query_sql .= ", profile_picture = ?";
            $types .= "s";
            $params[] = $target_file;
        }
    }

    $update_query_sql .= " WHERE id = ?";
    $types .= "i";
    $params[] = $user_id;

    // Update user details in DB
    $update_stmt = $conn->prepare($update_query_sql);
    $update_stmt->bind_param($types, ...$params);

    if ($update_stmt->execute()) {
        $_SESSION["success_message"] = "Profile updated successfully!";
        header("Location: profile.php");
        exit();
    } else {
        $_SESSION["error_message"] = "Error updating profile.";
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Fetch current password hash
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    if (password_verify($current_password, $row['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hash, $user_id);
                if ($update_stmt->execute()) {
                    $_SESSION["success_message"] = "Password updated successfully!";
                } else {
                    $_SESSION["error_message"] = "Error updating password.";
                }
            } else {
                $_SESSION["error_message"] = "New password must be at least 6 characters.";
            }
        } else {
            $_SESSION["error_message"] = "New passwords do not match.";
        }
    } else {
        $_SESSION["error_message"] = "Incorrect current password.";
    }
    header("Location: profile.php");
    exit();
}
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
            background-color: #f8f9fa;
            background: url('images/back2.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .content {
            margin-left: 256px;
            padding: 20px;
        }
        .profile-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            overflow: hidden;
        }
        .profile-cover {
            height: 180px;
            background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
        }
        .profile-picture {
            width: 160px; 
            height: 160px; 
            object-fit: cover; 
            border: 5px solid #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin-top: -90px;
            background-color: white;
        }
        .upload-btn {
            width: 40px; 
            height: 40px; 
            padding: 0; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            cursor: pointer;
            border: 2px solid white;
        }
        .info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        .info-item i {
            font-size: 1.2rem;
            width: 40px;
            text-align: center;
        }
        .form-control:focus {
            box-shadow: none;
            border-color: #007bff;
        }
        hr {
            border: 0;
            height: 1px;
            background-image: linear-gradient(to right, rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0));
            opacity: 1;
            margin: 3rem 0;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Content -->
<div class="content">
    <div class="mb-4">
        <h2 class="text-white fw-bold">Profile Settings</h2>
        <p class="text-white-50">Manage your account information and security settings.</p>
    </div>

    <?php if (isset($_SESSION["success_message"])): ?>
        <div class="alert alert-success"><?php echo $_SESSION["success_message"]; unset($_SESSION["success_message"]); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION["error_message"])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION["error_message"]; unset($_SESSION["error_message"]); ?></div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="card shadow-lg border-0 rounded-4 profile-card">
                <div class="profile-cover"></div>
                <div class="card-body p-5">
                    <!-- Profile Summary -->
                    <div class="text-center mb-5">
                        <div class="position-relative d-inline-block mb-3">
                                <img src="<?php echo !empty($user['profile_picture']) ? $user['profile_picture'] : 'uploads/default.png'; ?>" 
                                     class="rounded-circle profile-picture" id="profile-preview">
                                <label for="profile_picture_input" class="btn btn-primary btn-sm position-absolute bottom-0 end-0 rounded-circle shadow-sm upload-btn">
                                    <i class="bi bi-camera-fill"></i>
                                </label>
                            </div>
                            <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($user["name"]); ?></h4>
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($user["email"]); ?></p>
                            <span class="badge bg-primary px-3 py-2 rounded-pill text-uppercase"><?php echo htmlspecialchars($user_role); ?></span>
                        </div>
        
                    <hr class="my-5">
        
                    <!-- Edit Forms -->
                    <div>
                            <!-- Edit Profile Form -->
                        <h5 class="fw-bold mb-4 text-primary text-center"><i class="bi bi-person-gear me-2"></i>Edit Personal Details</h5>
                            
                            <form action="profile.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="update_profile" value="1">
                                <!-- Hidden file input triggered by label in left col -->
                                <input type="file" name="profile_picture" id="profile_picture_input" class="d-none" onchange="previewFile()">
        
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Full Name</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user["name"]); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Email Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user["email"]); ?>" disabled>
                                        </div>
                                        <small class="text-muted">Email cannot be changed.</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Contact Number</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-phone"></i></span>
                                            <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($user["contact"]); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Address</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-house"></i></span>
                                            <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user["address"]); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end mt-4">
                                    <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm rounded-pill"><i class="bi bi-save me-2"></i>Save Changes</button>
                                </div>
                            </form>
        
                            <hr class="my-5">
        
                            <!-- Change Password Form -->
                        <h5 class="fw-bold mb-4 text-warning text-center"><i class="bi bi-shield-lock me-2"></i>Change Password</h5>
                            <form action="profile.php" method="POST">
                                <input type="hidden" name="change_password" value="1">
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label fw-bold">Current Password</label>
                                        <div class="input-group"><span class="input-group-text"><i class="bi bi-key"></i></span><input type="password" name="current_password" class="form-control" required></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">New Password</label>
                                        <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span><input type="password" name="new_password" class="form-control" required></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">Confirm Password</label>
                                        <div class="input-group"><span class="input-group-text"><i class="bi bi-lock-fill"></i></span><input type="password" name="confirm_password" class="form-control" required></div>
                                    </div>
                                </div>
                                <div class="text-end mt-4">
                                    <button type="submit" class="btn btn-warning text-dark px-4 fw-bold shadow-sm rounded-pill"><i class="bi bi-arrow-repeat me-2"></i>Update Password</button>
                                </div>
                            </form>
                        </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewFile() {
    const preview = document.getElementById('profile-preview');
    const file = document.getElementById('profile_picture_input').files[0];
    const reader = new FileReader();

    reader.addEventListener("load", function () {
        // convert image file to base64 string
        preview.src = reader.result;
    }, false);

    if (file) {
        reader.readAsDataURL(file);
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
