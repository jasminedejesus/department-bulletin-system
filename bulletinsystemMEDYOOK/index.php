<?php
include("connections.php");
session_start();

$adminErr = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["secret_code"])) {
    $connections = getDBConnection();
    
    // Prepare and sanitize input
    $secret_code = trim($_POST["secret_code"]);
    
    // Check admin credentials
    $query = "SELECT user_id, email, password, full_name FROM users_tbl WHERE role = 'admin' AND password = ?";
    $stmt = mysqli_prepare($connections, $query);
    mysqli_stmt_bind_param($stmt, "s", $secret_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($admin = mysqli_fetch_assoc($result)) {
        // Set admin session variables
        $_SESSION['user_id'] = $admin['user_id'];
        $_SESSION['role'] = 'admin';
        $_SESSION['email'] = $admin['email'];
        $_SESSION['full_name'] = $admin['full_name'];
        
        // Clear any existing error messages
        $adminErr = "";
        
        header("Location: admin_page.php");
        exit();
    } else {
        $adminErr = "Invalid secret code!";
    }
    
    mysqli_stmt_close($stmt);
    mysqli_close($connections);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CvSU Silang - Department Bulletin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins&display=swap" rel="stylesheet">
  <style>
    body {
      position: relative;
      background-color: #edeeeb;
      font-family: "Poppins", sans-serif;
      margin: 0;
      padding: 0;
    }

    .top-container {
      height: 25px;
      background: hsl(111, 23%, 28%);
      width: 100%;
    }

    .header-content {
      height: 50px;
      background: #fbfefb;
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 20px;
      border-bottom: 1px solid #e0e0e0;
    }

    .logo-img {
      height: 40px;
      width: auto;
    }

    .dept-bulletin-container {
      position: relative;
      height: 170px;
      background: #253c21;
      width: 100%;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .dept-bulletin-img {
      height: 100%;
      width: 100%;
      object-fit: cover;
      position: absolute;
      top: 0;
      left: 0;
      z-index: 1;
      opacity: 0.2;
    }

    .dept-bulletin-title {
      font-family: "Bebas Neue", sans-serif;
      font-size: 65px;
      position: relative;
      z-index: 2;
      color: white;
      text-align: center;
      text-shadow: 5px 5px 7px rgba(0, 0, 0, 0.5);
      letter-spacing: 1px;
      margin: 0;
      padding: 0 20px;
    }

    .admin-btn {
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: rgba(255, 255, 255, 0.8);
      border-radius: 50%;
      color: #3b5736;
      text-decoration: none;
      opacity: 0.7;
      transition: all 0.3s ease;
      border: 1px solid #3b5736;
    }

    .admin-btn:hover {
      opacity: 1;
      background-color: #253c21;
      color: white;
      transform: scale(1.1);
    }

    .admin-btn i {
      font-size: 1rem;
    }

    .role-card {
      top: 60px;
      transition: all 0.3s ease;
      cursor: pointer;
      height: 100%;
      border-radius: 8px;
      border: none;
      background-color: #ffffff;
      color: #3b5736;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      padding: 1.5rem;
      text-align: center;
    }

    .role-card:hover {
      background-color: #3b5736;
      color: #ffffff;
      transform: translateY(-5px);
      box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
    }

    .role-card i,
    .role-card h3,
    .role-card p {
      color: inherit;
      transition: color 0.3s ease;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .header-content {
        padding: 0 15px;
      }

      .admin-btn {
        width: 28px;
        height: 28px;
      }

      .logo-img {
        height: 35px;
      }
    }

    /* Admin Modal Styles */
    .admin-modal .modal-content {
        border-radius: 10px;
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .admin-modal .modal-header {
        background-color: #3b5736;
        color: white;
        border-bottom: none;
        padding: 0.75rem 1.25rem;
        min-height: 45px;
    }

    .admin-modal .modal-title {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 1.25rem;
        margin: 0;
        line-height: 1;
    }

    .admin-modal .modal-body {
        padding: 1.5rem;
        background: white;
    }

    .admin-modal .btn-close {
        filter: brightness(0) invert(1);
        opacity: 0.8;
        padding: 0.5rem;
        font-size: 0.7rem;
        width: 20px;
        height: 20px;
        box-shadow: none !important;
        outline: none !important;
    }
    
    .admin-modal .btn-close:focus {
        box-shadow: none !important;
        outline: none !important;
    }

    .admin-modal .form-label {
        color: #495057;
        font-weight: 500;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .admin-modal .form-control {
        border: 1px solid #ced4da;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        transition: all 0.2s ease;
    }

    .admin-modal .form-control:focus {
        border-color: #3b5736;
        box-shadow: 0 0 0 0.2rem rgba(59, 87, 54, 0.15);
    }

    .admin-submit-btn {
        background-color: #3b5736 !important;
        border: none !important;
        color: white !important;
        padding: 0.5rem 1rem !important;
        border-radius: 6px !important;
        font-weight: 500 !important;
        width: 100%;
        transition: all 0.2s ease !important;
    }

    .admin-submit-btn:hover {
        background-color: #253c21 !important;
        transform: translateY(-1px);
    }

    .admin-modal .alert {
        padding: 0.75rem 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
        font-size: 0.9rem;
    }

    .password-field-wrapper {
        position: relative;
    }

    .password-toggle {
        position: absolute;
        right: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: #6c757d;
        cursor: pointer;
        font-size: 0.9rem;
    }

    .password-toggle:hover {
        color: #3b5736;
    }

    /* Admin button tooltip */
    .admin-tooltip {
        position: relative;
        display: inline-block;
    }

    .admin-tooltip:hover::before {
        content: "Restricted: Administrator Access Only";
        position: absolute;
        background-color: rgba(220, 53, 69, 0.95);  /* Bootstrap danger red */
        color: white;
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 12px;
        white-space: nowrap;
        right: 100%;
        top: 50%;
        transform: translateY(-50%);
        margin-right: 10px;
        z-index: 1000;
        font-weight: 500;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    .admin-tooltip:hover::after {
        content: "";
        position: absolute;
        right: 100%;
        top: 50%;
        transform: translateY(-50%);
        border-width: 5px;
        border-style: solid;
        border-color: transparent transparent transparent rgba(220, 53, 69, 0.95);
        margin-right: 0px;
        z-index: 1000;
    }
  </style>
</head>

<body>
  <!-- Header Section -->
  <header>
    <div class="top-container"></div>
    <div class="header-content">
      <img src="img/cvsulogo.jpg" alt="CvSU Logo" class="logo-img">
      <!-- Admin Login Button -->
      <div class="admin-tooltip">
        <a href="#" class="admin-btn" title="Admin Login" data-bs-toggle="modal" data-bs-target="#adminModal">
          <i class="bi bi-shield-lock"></i>
        </a>
      </div>
    </div>
    <div class="dept-bulletin-container">
      <img src="img/cvsucampus.jpg" alt="Department Bulletin" class="dept-bulletin-img">
      <h1 class="dept-bulletin-title">Department Bulletin</h1>
    </div>

    <!-- Main Content -->
    <main class="container my-5">
      <div class="row g-4 justify-content-center">

        <!-- Student Card -->
        <div class="col-md-4">
          <a href="login.php?role=student" class="text-decoration-none">
            <div class="card role-card student-card h-100">
              <div class="card-body text-center py-4">
                <i class="bi bi-person-fill display-1 mb-3"></i>
                <h3>Student</h3>
                <p>Access announcements and updates from your department.</p>
              </div>
            </div>
          </a>
        </div>

        <!-- Professor Card -->
        <div class="col-md-4">
          <a href="login.php?role=professor" class="text-decoration-none">
            <div class="card role-card professor-card h-100">
              <div class="card-body text-center py-4">
                <i class="bi bi-mortarboard-fill display-1 mb-3"></i>
                <h3>Professor</h3>
                <p>Share and view announcements across departments.</p>
              </div>
            </div>
          </a>
        </div>
      </div>
    </main>
  </header>

  <!-- Admin Login Modal -->
  <div class="modal fade admin-modal" id="adminModal" tabindex="-1" aria-labelledby="adminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="adminModalLabel">Admin</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php if (!empty($adminErr)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <i class="bi bi-exclamation-circle me-1"></i>
              <?php echo htmlspecialchars($adminErr); ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>
          
          <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="mb-3">
              <label for="secret_code" class="form-label">
                <i class="bi bi-key me-1"></i>Administrator Password
              </label>
              <div class="password-field-wrapper">
                <input type="password" class="form-control" id="secret_code" name="secret_code" required>
                <i class="bi bi-eye-slash password-toggle" id="togglePassword"></i>
              </div>
            </div>
            <button type="submit" class="btn admin-submit-btn">Sign In</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    // Show modal if there was an error
    <?php if (!empty($adminErr)): ?>
    var adminModal = new bootstrap.Modal(document.getElementById('adminModal'));
    adminModal.show();
    <?php endif; ?>

    // Password toggle functionality
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#secret_code');

    togglePassword.addEventListener('click', function() {
      const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
      password.setAttribute('type', type);
      this.classList.toggle('bi-eye');
      this.classList.toggle('bi-eye-slash');
    });
  });
  </script>
</body>

</html>