<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

$user_id = $_GET["id"];
$query = "SELECT * FROM users WHERE id='$user_id'";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $_POST["name"];
    $email = $_POST["email"];
    $role = $_POST["role"];

    $update_query = "UPDATE users SET name='$full_name', email='$email', role='$role' WHERE id='$user_id'";
    mysqli_query($conn, $update_query);

    echo "<script>alert('User updated successfully!'); window.location.href='manage_users.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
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
        <h2 class="w-100 text-center m-3 text-white fw-bold">Edit User</h2>
        <a href="manage_users.php" class="btn btn-secondary btn-sm position-absolute end-0">
            Back to Manage Users
        </a>
    </div>


    <div class="d-flex justify-content-center">
        <div class="card shadow-sm" style="max-width: 600px; width: 100%;">

            <div class="card-custom">
                <form method="POST">

                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" 
                               value="<?php echo $user['name']; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo $user['email']; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-control">
                            <option value="admin" <?php echo ($user["role"] == "admin") ? "selected" : ""; ?>>Admin</option>
                            <option value="ofw" <?php echo ($user["role"] == "ofw") ? "selected" : ""; ?>>OFW</option>
                        </select>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-success">Update User</button>
                    </div>

                </form>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
