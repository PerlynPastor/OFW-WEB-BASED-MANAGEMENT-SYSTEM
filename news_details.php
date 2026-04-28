<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

if (!isset($_GET['id'])) {
    header("Location: news.php");
    exit();
}

$news_id = intval($_GET['id']);
$query = "SELECT * FROM news WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: news.php");
    exit();
}

$news = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($news['title']) ?> - OFW Management System</title>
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
            padding: 40px;
            min-height: 100vh;
        }
        .animation-fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
        .back-btn {
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .back-btn:hover {
            transform: translateX(-5px);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-3 position-relative">
        <h2 class="w-100 text-center m-3 text-white fw-bold">News Details</h2>
        <a href="news.php" class="btn btn-secondary btn-sm position-absolute end-0">
            Back to News
        </a>
    </div>
    
    <div class="container-fluid" style="max-width: 1000px;">
        
        <div class="card shadow-lg border-0 rounded-4 overflow-hidden animation-fade-in">
            <div class="card-body p-5">
                <h1 class="fw-bold mb-3 display-5"><?= htmlspecialchars($news['title']) ?></h1>
                <div class="d-flex align-items-center text-muted mb-4">
                    <i class="bi bi-calendar3 me-2"></i>
                    <span>Published on <?= date("F j, Y, g:i A", strtotime($news['created_at'])) ?></span>
                </div>

                <?php if (!empty($news['image'])): ?>
                <div class="mb-4 rounded-4 overflow-hidden shadow-sm">
                    <img src="uploads/<?= htmlspecialchars($news['image']) ?>" alt="News Image" class="img-fluid w-100" style="object-fit: cover; max-height: 500px;">
                </div>
                <?php endif; ?>
                
                <div class="fs-5 lh-lg text-secondary">
                    <?= nl2br(htmlspecialchars($news['content'])) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>