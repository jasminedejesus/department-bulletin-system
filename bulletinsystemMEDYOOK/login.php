<?php
session_start();

$email = $password = "";
$emailErr = $passwordErr = $loginErr = "";
$expected_role = isset($_GET['role']) ? $_GET['role'] : '';

// SET CORRECT SIGNUP LINK BASED ON ROLE
$signupLink = "#";
if ($expected_role === 'student') {
    $signupLink = 'signup_student.php';
} elseif ($expected_role === 'professor') {
    $signupLink = 'signup_professor.php';
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Email validation
    if (empty($_POST["email"])) {
        $emailErr = "Email is required!";
    } else {
        $email = trim($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr = "Invalid email format.";
        } elseif (!preg_match("/^[a-zA-Z0-9._%+-]+@cvsu\.edu\.ph$/", $email)) {
            $emailErr = "Use a CvSU email address.";
        }
    }

    // Password validation
    if (empty($_POST["password"])) {
        $passwordErr = "Password is required!";
    } else {
        $password = trim($_POST["password"]);
    }

    if (empty($emailErr) && empty($passwordErr)) {
        require_once("connections.php");
        $connections = getDBConnection(); // Get connection using the function

        if (!$connections) {
            $loginErr = "Database connection error. Please try again later.";
        } else {
            $query = "SELECT user_id, email, password, role, full_name FROM users_tbl WHERE email = ?";
            $stmt = mysqli_prepare($connections, $query);

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $email);

                if (mysqli_stmt_execute($stmt)) {  // Fixed: Changed from $insert_stmt to $stmt
                    $result = mysqli_stmt_get_result($stmt);

                    if ($user = mysqli_fetch_assoc($result)) {
                        if (trim($password) === trim($user['password'])) {
                            // Verify role if coming from specific portal
                            if (!empty($expected_role) && $user['role'] !== $expected_role) {
                                $loginErr = "Please login using the correct role portal.";
                            } else {
                                session_regenerate_id(true);
                                $_SESSION['user_id'] = $user['user_id'];
                                $_SESSION['role'] = $user['role'];
                                $_SESSION['email'] = $user['email'];
                                $_SESSION['full_name'] = $user['full_name'];

                                switch ($user['role']) {
                                    case 'admin':
                                        $redirect = 'admin_page.php';
                                        break;
                                    case 'student':
                                        $redirect = 'student_page.php';
                                        break;
                                    case 'professor':
                                        $redirect = 'professor_page.php?section=dashboard';
                                        break;
                                    default:
                                        $redirect = 'index.php';
                                }

                                header("Location: $redirect");
                                exit();
                            }
                        } else {
                            $loginErr = "Invalid email or password.";
                        }
                    } else {
                        $loginErr = "Invalid email or password.";
                    }
                } else {
                    $loginErr = "Database error. Please try again. Error: " . mysqli_error($connections);
                }

                mysqli_stmt_close($stmt);
                mysqli_close($connections); // Close connection when done
            } else {
                $loginErr = "Database error. Please try again. Error: " . mysqli_error($connections);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login | CvSU Silang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins&display=swap" rel="stylesheet">
    <style>
        body {
            position: relative;
            background-color: #edeeeb;
            font-family: "Poppins", sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .error {
            color: #dc3545;
            font-size: 0.875em;
        }

        .left-container {
            position: relative;
            height: 100vh;
            background: #253c21;
            width: 110vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .left-container-img {
            height: 100%;
            width: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
            z-index: 1;
            opacity: 0.2;
        }

        .overlay {
            color: white;
            max-width: 1000px;
            text-align: left;
            z-index: 1;
            position: relative;
            padding: 20px;
        }

        .right-container {
            background: #fff;
            border-radius: 3px;
            padding: 3rem 2.5rem;
            min-width: 340px;
            max-width: 400px;
            position: absolute;
            right: 7.5%;
            top: 50%;
            transform: translateY(-50%);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .right-container h2 {
            font-size: 2.5rem;
            color: rgb(0, 0, 0);
            text-align: left;
            margin-bottom: 1.3rem;
        }

        .kabsu-font {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 5rem;
            text-align: left;
            margin-bottom: 1rem;
        }

        .login-text {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 3rem;
            text-align: left;
            margin-bottom: 1.5rem;
        }

        /* Login Button Styling */
        .login-btn {
            background-color: #3b5736 !important;
            /* Your green color */
            border-color: #3b5736 !important;
            color: white !important;
            transition: all 0.3s ease;
        }

        /* LOGIN BUTTON STYLES */
        .login-btn {
            background-color: #3b5736 !important;
            border-color: #3b5736 !important;
            color: white !important;
            transition: all 0.2s ease;
        }

        .login-btn:hover {
            background-color: #3b5736 !important;
            /* Lighter green for hover */
            border-color: #3b5736 !important;
            transform: translateY(-2px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        }

        .login-btn:active,
        .login-btn:focus {
            background-color: #253c21 !important;
            /* Darker green for active */
            border-color: #253c21 !important;
            box-shadow: 0 0 0 0.15rem rgba(59, 87, 54, 0.3) !important;
            outline: none !important;
        }

        /* SIGNUP BUTTON STYLES */
        .signup-btn {
            background-color: #fff;
            color: black;
            border: 1px solid black;
            /* Thinner border */
            transition: all 0.2s ease;
        }

        .signup-btn:hover {
            background-color: #f8f9fa;
            /* Slightly off-white */
            color: black;
            border-color: black;
            transform: translateY(-2px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .signup-btn:active,
        .signup-btn:focus {
            background-color: #fff !important;
            color: black !important;
            border: 1px solid black !important;
            box-shadow: 0 0 0 0.15rem rgba(59, 87, 54, 0.2) !important;
            outline: none !important;
        }

        @media (max-width: 768px) {
            .left-container {
                width: 100%;
                height: 25vh;
            }

            .overlay {
                max-width: 95vw;
                font-size: 1rem;
            }

            .right-container {
                position: relative;
                right: auto;
                top: auto;
                transform: none;
                margin: 2rem auto;
                width: 90%;
            }
        }

        /* Add these styles at the beginning of your style section */
        .form-group {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .form-control {
            margin-bottom: 0;
        }

        .invalid-feedback {
            position: absolute;
            bottom: -20px;
            left: 0;
            margin-bottom: 0;
            font-size: 12px;
            width: 100%;
            color: #dc3545;
        }

        .form-label {
            margin-bottom: 8px;
            display: block;
        }

        /* Specific styles for the password field */
        .password-field-wrapper {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .password-field-wrapper .invalid-feedback {
            bottom: -20px;
        }

        /* Add spacing between form elements */
        .form-control + .form-control,
        .form-control + .password-field-wrapper {
            margin-top: 1.5rem;
        }

        /* Ensure error messages don't overlap */
        .is-invalid {
            margin-bottom: 1.5rem !important;
        }
    </style>
</head>

<body class="login-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6 p-0">
                <div class="left-container">
                    <!-- Grid of dots -->
                    <a href="index.php" class="position-absolute top-0 end-0 m-4 text-light" style="font-size: 10px; z-index: 2; line-height: 0.6;">
                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 2px;">
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                            <i class="bi bi-dot"></i><i class="bi bi-dot"></i><i class="bi bi-dot"></i>
                        </div>
                    </a>
                    <img src="img/cvsucampus.jpg" alt="Department Bulletin" class="left-container-img">
                    <div class="overlay">
                        <span class="kabsu-font" h1>WELCOME KABSUHENYOS!</span>
                        <p>Producing professional, skilled and morally upright individuals for global competitiveness.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 d-flex align-items-center justify-content-center">
                <div class="right-container">
                    <h2 class="mb-4 login-text">Log In</h2>

                    <?php if (!empty($loginErr)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($loginErr); ?></div>
                    <?php endif; ?>
                    <!-- ADD REGISTRATION SUCCESS NOTIFICATION HERE -->
                    <?php if (isset($_SESSION['signup_success']) && $_SESSION['signup_success']): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert" style="background-color: #3b5736; color: white;">
                            Registration successful! You can now login with your credentials.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION['signup_success']); ?>
                    <?php endif; ?>

                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . (!empty($expected_role) ? '?role=' . htmlspecialchars($expected_role) : ''); ?>" method="post">
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control <?php echo !empty($emailErr) ? 'is-invalid' : ''; ?>"
                                id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
                            <?php if (!empty($emailErr)): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($emailErr); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-field-wrapper">
                                <input type="password" class="form-control <?php echo !empty($passwordErr) ? 'is-invalid' : ''; ?>"
                                    id="password" name="password" required>
                                <i class="bi bi-eye-slash password-toggle" id="togglePassword"></i>
                                <?php if (!empty($passwordErr)): ?>
                                    <div class="invalid-feedback"><?php echo htmlspecialchars($passwordErr); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <a href="forgotpass.php<?php echo !empty($expected_role) ? '?role=' . htmlspecialchars($expected_role) : ''; ?>" 
                               class="text-decoration-none" style="color: #3b5736;">Forgot Password?</a>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary login-btn">Log In</button>

                            <a href="<?php
                                        echo $expected_role === 'professor' ? 'signup_professor.php' : 'signup_student.php';
                                        echo ($expected_role ? '?role=' . htmlspecialchars($expected_role) : '');
                                        ?>" class="btn btn-success signup-btn">
                                Sign Up
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.querySelector('#togglePassword');
            const password = document.querySelector('#password');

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