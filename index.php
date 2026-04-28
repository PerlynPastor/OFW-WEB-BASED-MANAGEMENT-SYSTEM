<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OFW Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        /* Ensure the page takes full height and the footer stays at the bottom */
        html, body {
            height: 100%;
            margin: 0;
            font-family: 'Poppins', sans-serif;
            scroll-behavior: smooth;
        }
        body {
            display: flex;
            flex-direction: column;
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('images/back4.png') no-repeat center center fixed;
            background-size: cover;
            color: white;
            animation: fadeIn 1.5s ease-in-out;
        }
        .navbar {

            backdrop-filter: blur(10px);
            padding: 15px 0;
        }
        .navbar-logo {
            height: 80px;
            width: 120px;
            border-radius: 50%;
        }
    
        .btn-custom {
            padding: 15px 40px;
            font-size: 1.2rem;
            border-radius: 50px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            margin: 10px;
        }
        .btn-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.4);
        }
        .logo {
            max-width: 350px;
            height: 200px;
            object-fit: contain 
            margin-bottom: 30px;
            filter: drop-shadow(0 0 10px rgba(255,255,255,0.5));
            border-radius: 70%;
        }
        h1 {
            font-weight: 800;
            font-size: 3rem;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        .lead {
            font-size: 1.3rem;
            margin-bottom: 40px;
            font-weight: 300;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideInUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        #about {
            animation: slideInUp 1s ease-out forwards;
            animation-delay: 0.5s;
            opacity: 0;
        }
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-color: white;
            box-shadow: none;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
            <img src="images/logo.png" alt="OFW Logo" class="navbar-logo"> OFW Management
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto me-4">
                <li class="nav-item"><a class="nav-link text-white" href="#home">Home</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="#about">About Us</a></li>
            </ul>
            <div class="d-flex">
            <?php if (isset($_SESSION["user_id"])) { ?>
                <a href="dashboard.php" class="btn btn-outline-light me-2 rounded-pill px-4">Dashboard</a>
                 <button type="button" class="btn btn-danger rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</button>
            <?php } else { ?>
                <a href="auth/login.php" class="btn btn-outline-light me-2 rounded-pill px-4">Login</a>
                <a href="auth/register.php" class="btn btn-primary rounded-pill px-4">Register</a>
            <?php } ?>
            </div>
        </div>
    </div>
</nav>

<!-- Main Content -->
<section id="home" class="text-center py-5 d-flex align-items-center" style="padding-top: 100px !important; min-height: 100vh;">
   
        <!-- Image Slider -->
        <div id="aboutCarousel" class="carousel slide mb-4 shadow-lg rounded-4 overflow-hidden mx-auto" data-bs-ride="carousel" style="max-width: 1000px;">
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#aboutCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#aboutCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            </div>
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <img src="images/OFW HOTLINE FINAL 2.png" class="d-block w-100" alt="About Us Image 1">
                </div>
                <div class="carousel-item">
                    <img src="images/OFW HOTLINE FINAL.png" class="d-block w-100" alt="About Us Image 2">
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#aboutCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#aboutCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
</section>

<section id="about" class="py-5 text-center">
    <div class="container">
       


        <div class="row justify-content-center mb-4 ">
            <div class="col-lg-8">
                <h2 class="fw-bold display-5 mb-3 text-white">About Us</h2>
                <p class="lead text-white-50 fs-5">The OFW Management System is dedicated to streamlining the process for Overseas Filipino Workers. We provide a centralized platform for job searching, benefits application, and essential updates to ensure the welfare of our modern-day heroes.</p>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-4">
                <div class="p-3">
                    <i class="bi bi-shield-check fs-1 text-info"></i>
                    <h5 class="mt-3 fw-bold">Secure</h5>
                    <p class="small">Verified employers and secure data handling.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <i class="bi bi-globe fs-1 text-success"></i>
                    <h5 class="mt-3 fw-bold">Global</h5>
                    <p class="small">Connecting you to opportunities worldwide.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <i class="bi bi-people fs-1 text-warning"></i>
                    <h5 class="mt-3 fw-bold">Supportive</h5>
                    <p class="small">24/7 assistance and community benefits.</p>
                </div>
            </div>
        </div>
    </div>
</section>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
