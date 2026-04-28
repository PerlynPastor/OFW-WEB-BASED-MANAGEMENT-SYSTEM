<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

// Check if 'requirements' column exists, if not, add it to prevent errors
$check_column = $conn->query("SHOW COLUMNS FROM benefits LIKE 'requirements'");
if ($check_column && $check_column->num_rows == 0) {
    $conn->query("ALTER TABLE benefits ADD COLUMN requirements TEXT DEFAULT NULL AFTER description");
}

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
    $created_by = $_SESSION["user_id"];

    $query = "INSERT INTO benefits (title, description, requirements, expiration_date, created_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssi", $title, $description, $requirements, $expiration_date, $created_by);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Benefit added successfully!";
        header("Location: update_benefits.php");
        exit();
    } else {
        $error = "Failed to add benefit.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Benefit</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
/* Content section */
.content {
    margin-left: 256px;
    padding: 20px;
    min-height: 100vh;
    position: relative;
    z-index: 1;
}
body {
    background: url('images/back2.jpg') no-repeat center center fixed;
    background-size: cover;
}
</style>
</head>
<body>

<!-- Sidebar -->
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div class="content">
    <div class="flex justify-between items-center mb-6 relative">
        <h2 class="w-full text-center text-2xl font-bold text-white">Add New Benefits</h2>
        <a href="update_benefits.php" class="absolute right-0 px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium rounded-lg transition duration-200">
            Back to Manage Benefits
        </a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-center mb-4">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="flex justify-center">
        <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-4xl">
            <form method="POST">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Benefit Title</label>
                    <input type="text" name="title" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Benefit Description</label>
                    <textarea name="description" rows="5" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required></textarea>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-3">Requirements</label>
                    <div class="space-y-2 mb-3">
                        <?php 
                        $common_reqs = ['Death Certificate', 'Burial Permit', 'Valid IDs', 'CENOMAR', 'Proof of Relationship', 'Passport', 'Police Report', 'Official Receipt'];
                        foreach ($common_reqs as $req) {
                            echo '<div class="flex items-center">
                                    <input type="checkbox" name="req_options[]" value="'.$req.'" id="req_'.str_replace(' ', '', $req).'" class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 focus:ring-2">
                                    <label for="req_'.str_replace(' ', '', $req).'" class="ml-2 text-sm text-gray-700">'.$req.'</label>
                                  </div>';
                        }
                        ?>
                    </div>
                    <label class="block text-gray-600 text-xs mb-2">Other Requirements (One per line)</label>
                    <textarea name="req_custom" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Enter other requirements..."></textarea>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Expiration Date</label>
                    <input type="date" name="expiration_date" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                </div>

                <div class="text-center">
                    <button type="submit" name="add_benefits" class="px-8 py-3 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg transition duration-200 shadow-md hover:shadow-lg">
                        Add Benefits
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
