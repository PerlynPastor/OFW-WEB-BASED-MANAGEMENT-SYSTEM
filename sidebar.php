<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar with Tailwind CSS -->
<div class="fixed left-0 top-0 h-screen w-64 bg-gradient-to-b from-gray-800 to-gray-900 text-white shadow-2xl z-50 flex flex-col print:hidden">
    <!-- Logo Section -->
    <div class="text-center p-6 border-b border-gray-700">
        <img src="images/logo.png" alt="OFW Management Logo" class="w-32 h-32 mx-auto rounded-full object-cover mb-3 ring-4 ring-gray-700 shadow-lg">
        <h2 class="text-3xl font-bold tracking-wide">OFW Management</h2>
    </div>
        
    <!-- Navigation Links -->
    <nav class="flex-1 overflow-y-auto py-4">
        <a href="dashboard.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'dashboard.php' || $current_page == 'main_dashboard.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-speedometer2 text-xl w-7"></i>
            <span class="ml-3">Dashboard</span>
        </a>
    
    <?php if (isset($_SESSION["role"]) && $_SESSION["role"] == "admin") { ?>
        <a href="manage_users.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'manage_users.php' || $current_page == 'add_user.php' || $current_page == 'edit_user.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-people-fill text-xl w-7"></i>
            <span class="ml-3">Manage Users</span>
        </a>
        <a href="manage_jobs.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'manage_jobs.php' || $current_page == 'add_job.php' || $current_page == 'edit_job.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-briefcase-fill text-xl w-7"></i>
            <span class="ml-3">Manage Jobs</span>
        </a>
        <a href="update_news.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'update_news.php' || $current_page == 'add_news.php' || $current_page == 'edit_news.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-newspaper text-xl w-7"></i>
            <span class="ml-3">Update News</span>
        </a>
        <a href="update_benefits.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'update_benefits.php' || $current_page == 'add_benefits.php' || $current_page == 'edit_benefits.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-cash-coin text-xl w-7"></i>
            <span class="ml-3">Update Benefits</span>
        </a>
        <a href="view_benefit_applications.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'view_benefit_applications.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-file-earmark-person text-xl w-7"></i>
            <span class="ml-3">Benefits Applicants</span>
        </a>
        <a href="manage_applications.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'manage_applications.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-person-lines-fill text-xl w-7"></i>
            <span class="ml-3">Job Applicants</span>
        </a>
        <a href="activity_logs.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'activity_logs.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-clock-history text-xl w-7"></i>
            <span class="ml-3">Activity Logs</span>
        </a>
    <?php } elseif (isset($_SESSION["role"]) && $_SESSION["role"] == "ofw") { ?>
        <a href="benefits.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'benefits.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-gift text-xl w-7"></i>
            <span class="ml-3">Benefits</span>
        </a>
        <a href="view_jobs.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'view_jobs.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-search text-xl w-7"></i>
            <span class="ml-3">Jobs</span>
        </a>
        <a href="news.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'news.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-newspaper text-xl w-7"></i>
            <span class="ml-3">News</span>
        </a>
        <a href="profile.php" class="flex items-center px-5 py-3 text-gray-300 hover:bg-white/10 hover:text-white transition-all duration-200 border-l-4 <?= ($current_page == 'profile.php') ? 'border-blue-500 bg-blue-500/15 text-white font-semibold' : 'border-transparent' ?>">
            <i class="bi bi-person-circle text-xl w-7"></i>
            <span class="ml-3">Update Profile</span>
        </a>
    <?php } ?>
    </nav>
    
    <!-- Logout Button -->
    <div class="border-t border-gray-700">
        <a href="#" class="flex items-center px-5 py-4 text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all duration-200" data-bs-toggle="modal" data-bs-target="#confirmLogoutModal">
            <i class="bi bi-box-arrow-right text-xl w-7"></i>
            <span class="ml-3 font-medium">Logout</span>
        </a>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div class="modal fade" id="confirmLogoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-gradient-to-r from-red-500 to-red-600 text-white">
        <h5 class="modal-title font-bold" id="logoutModalLabel">
            <i class="bi bi-exclamation-triangle-fill mr-2"></i>Confirm Logout
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-gray-700 py-6">
        <p class="text-center text-lg">Are you sure you want to log out?</p>
      </div>
      <div class="modal-footer bg-gray-50">
        <button type="button" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium rounded-lg transition duration-200" data-bs-dismiss="modal">Cancel</button>
        <a href="logout.php" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition duration-200">
            <i class="bi bi-box-arrow-right mr-1"></i>Logout
        </a>
      </div>
    </div>
  </div>
</div>