<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit();
}

include "config/database.php";

$user_role = $_SESSION["role"]; // Get user role from session

// Pagination logic
$limit = 6; // Number of news items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get total number of news items
$total_news_query = "SELECT COUNT(*) as total FROM news";
$total_news_result = $conn->query($total_news_query);
$total_news = $total_news_result->fetch_assoc()['total'];
$total_pages = ceil($total_news / $limit);

// Fetch news updates from the database
$news_query = "SELECT id, title, content, image, created_at FROM news ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$news_result = $conn->query($news_query);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News - OFW Management System</title>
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
        .news-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.95);
            height: 100%;
        }
        .news-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        .news-img-wrapper {
            height: 220px;
            overflow: hidden;
            position: relative;
        }
        .news-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .news-card:hover .news-img-wrapper img {
            transform: scale(1.1);
        }
        .news-date {
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 10px;
            display: block;
        }
        .read-more-btn {
            background-color: #0d6efd;
            color: white;
            border-radius: 50px;
            padding: 8px 20px;
            font-size: 0.9rem;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .read-more-btn:hover {
            background-color: #0b5ed7;
            color: white;
        }
        .pagination .page-link {
            border-radius: 50%;
            margin: 0 5px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            color: #333;
            background-color: rgba(255, 255, 255, 0.9);
        }
        .pagination .page-item.active .page-link {
            background-color: #0d6efd;
            color: white;
        }
    </style>
</head>
<body>

<!-- Sidebar (Same as Benefits Page) -->
<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div class="content">
    <div class="mb-4">
        <h2 class="text-white fw-bold display-6"><i class="bi bi-newspaper me-2"></i>Latest News & Updates</h2>
        <p class="text-white-50 fs-5">Stay informed with the latest announcements and opportunities.</p>
    </div>

    <div class="row g-4">
        <?php if ($news_result->num_rows > 0) { ?>
            <?php 
            while ($news = $news_result->fetch_assoc()) { 
                $news_id = $news['id'];
                $content_preview = substr(strip_tags($news["content"]), 0, 120) . '...';
            ?>
                <div class="col-lg-6 col-xl-4">
                    <div class="card news-card h-100">
                        <div class="news-img-wrapper">
                            <?php if (!empty($news["image"])) { ?>
                                <img src="uploads/<?php echo htmlspecialchars($news["image"]); ?>" alt="News Image">
                            <?php } else { ?>
                                <div class="d-flex align-items-center justify-content-center h-100 bg-light text-muted">
                                    <i class="bi bi-image fs-1"></i>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="card-body d-flex flex-column p-4">
                            <small class="news-date"><i class="bi bi-calendar3 me-1"></i> <?php echo date("F j, Y", strtotime($news["created_at"])); ?></small>
                            <h5 class="card-title fw-bold mb-3 text-dark"><?= htmlspecialchars($news["title"]) ?></h5>
                            <p class="card-text text-muted flex-grow-1"><?= htmlspecialchars($content_preview) ?></p>
                            <div class="mt-3">
                                <a href="news_details.php?id=<?= $news_id ?>" class="read-more-btn">Read Full Story <i class="bi bi-arrow-right ms-1"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="col-12">
                <div class="alert alert-light text-center py-5 shadow-sm rounded-4">
                    <i class="bi bi-inbox fs-1 text-muted mb-3 d-block"></i>
                    <h4 class="text-muted">No news available at the moment.</h4>
                </div>
            </div>
    <?php } ?>
</div>
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <nav aria-label="Page navigation" class="mt-5">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item"><a class="page-link shadow-sm" href="?page=<?= $page - 1 ?>"><i class="bi bi-chevron-left"></i></a></li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link shadow-sm" href="?page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <li class="page-item"><a class="page-link shadow-sm" href="?page=<?= $page + 1 ?>"><i class="bi bi-chevron-right"></i></a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
