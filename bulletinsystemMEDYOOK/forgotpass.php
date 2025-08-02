<?php
session_start();
require_once("connections.php");

// Get the role from URL parameter
$role = isset($_GET['role']) ? $_GET['role'] : 'student';
// Validate role to prevent injection
if (!in_array($role, ['student', 'professor'])) {
    $role = 'student'; // Default to student if invalid role
}

// Store role in session
$_SESSION['current_role'] = $role;

$email = $security_answer1 = $security_answer2 = $new_password = $confirm_password = "";
$emailErr = $answer1Err = $answer2Err = $passwordErr = $confirmPasswordErr = $resetErr = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $isValid = true;
    
    // Email validation
    if (empty($_POST["email"])) {
        $emailErr = "Email is required!";
        $isValid = false;
    } else {
        $email = trim($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr = "Invalid email format.";
            $isValid = false;
        } elseif (!preg_match("/^[a-zA-Z0-9._%+-]+@cvsu\.edu\.ph$/", $email)) {
            $emailErr = "Use a CvSU email address.";
            $isValid = false;
        }
    }

    // Security answers validation
    if (empty($_POST["security_question1"]) || empty($_POST["security_answer1"])) {
        $answer1Err = "Both security question and answer are required!";
        $isValid = false;
    } else {
        $security_question1 = trim($_POST["security_question1"]);
        $security_answer1 = trim($_POST["security_answer1"]);
    }

    if (empty($_POST["security_question2"]) || empty($_POST["security_answer2"])) {
        $answer2Err = "Both security question and answer are required!";
        $isValid = false;
    } else {
        $security_question2 = trim($_POST["security_question2"]);
        $security_answer2 = trim($_POST["security_answer2"]);
    }

    // Password validation with stronger requirements
    if (empty($_POST["new_password"])) {
        $passwordErr = "New password is required!";
        $isValid = false;
    } else {
        $new_password = trim($_POST["new_password"]);
        if (strlen($new_password) < 8) {
            $passwordErr = "Password must be at least 8 characters!";
            $isValid = false;
        } elseif (!preg_match("/[A-Z]/", $new_password)) {
            $passwordErr = "Password must contain at least one uppercase letter!";
            $isValid = false;
        } elseif (!preg_match("/[a-z]/", $new_password)) {
            $passwordErr = "Password must contain at least one lowercase letter!";
            $isValid = false;
        } elseif (!preg_match("/[0-9]/", $new_password)) {
            $passwordErr = "Password must contain at least one number!";
            $isValid = false;
        }
    }

    if (empty($_POST["confirm_password"])) {
        $confirmPasswordErr = "Please confirm your password!";
        $isValid = false;
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if ($new_password !== $confirm_password) {
            $confirmPasswordErr = "Passwords do not match!";
            $isValid = false;
        }
    }

    // If all fields are valid, proceed with verification
    if ($isValid) {
        $connections = getDBConnection();
        
        try {
            // First check if email exists with correct role and security questions
            $email_check = "SELECT user_id, email, role, security_question1, security_question2, security_answer1, security_answer2 
                           FROM users_tbl 
                           WHERE email = ? AND role = ?";
            $email_stmt = mysqli_prepare($connections, $email_check);
            
            if (!$email_stmt) {
                throw new Exception("Database error: " . mysqli_error($connections));
            }
            
            mysqli_stmt_bind_param($email_stmt, "ss", $email, $role);
            mysqli_stmt_execute($email_stmt);
            $result = mysqli_stmt_get_result($email_stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($email_stmt);

            if (!$user) {
                $resetErr = "Email not found or incorrect role selected.";
            } else {
                // Verify both questions and answers match
                if ($user['security_question1'] === $security_question1 && 
                    $user['security_answer1'] === $security_answer1 &&
                    $user['security_question2'] === $security_question2 && 
                    $user['security_answer2'] === $security_answer2) {
                    
                    // Update password without hashing
                    $update_query = "UPDATE users_tbl SET password = ? WHERE user_id = ?";
                    $update_stmt = mysqli_prepare($connections, $update_query);
                    
                    if (!$update_stmt) {
                        throw new Exception("Database error: " . mysqli_error($connections));
                    }
                    
                    mysqli_stmt_bind_param($update_stmt, "si", $new_password, $user['user_id']);
                    
                    if (mysqli_stmt_execute($update_stmt)) {
                        $_SESSION["reset_success"] = "Your password has been successfully updated! You can now go back to login.";
                        // Clear the form data
                        $email = $security_answer1 = $security_answer2 = $new_password = $confirm_password = "";
                    } else {
                        throw new Exception("Failed to update password: " . mysqli_stmt_error($update_stmt));
                    }
                    mysqli_stmt_close($update_stmt);
                } else {
                    $resetErr = "Security questions or answers do not match our records.";
                }
            }
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            $resetErr = "An error occurred while resetting your password. Please try again.";
        } finally {
            mysqli_close($connections);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Forgot Password | CvSU Silang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="styles.css">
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

        .signup-text {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 3rem;
            text-align: left;
            margin-bottom: 1.5rem;
        }

        .row {
            margin-left: -0.40;
            margin-right: -0.40;
            display: flex;
            align-items: flex-start;
        }

        .col-md-6 {
            padding: 0;
        }

        .form-label {
            font-size: 0.8125rem;
            margin-bottom: 0.25rem;
            text-align: left;
            display: block;
            font-weight: 500;
            color: #333;
            height: 1rem;
        }

        .form-control {
            font-size: 0.8125rem;
            height: calc(2.1rem + 2px);
            padding: 0.25rem 0.5rem;
            margin-bottom: 0.5rem;
        }

        .form-check-label {
            font-size: 0.8125rem;
        }

        .invalid-feedback {
            font-size: 0.75rem;
            margin-top: 0.125rem;
            position: absolute;
        }

        .btn {
            font-size: 0.8125rem;
            padding: 0.375rem 0.75rem;
        }

        .mb-3 {
            margin-bottom: 0.75rem !important;
            position: relative;
            min-height: 3.5rem;
        }

        /* Button Styling */
        .submit-btn {
            background-color: #3b5736 !important;
            border-color: #3b5736 !important;
            color: white !important;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background-color: #3b5736 !important;
            border-color: #3b5736 !important;
            transform: translateY(-2px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        }

        .submit-btn:active,
        .submit-btn:focus {
            background-color: #253c21 !important;
            border-color: #253c21 !important;
            box-shadow: 0 0 0 0.15rem rgba(59, 87, 54, 0.3) !important;
            outline: none !important;
        }

        /* Login Link Styling */
        .login-link-btn {
            background-color: #fff;
            color: black;
            border: 1px solid black;
            transition: all 0.3s ease;
        }

        .login-link-btn:hover {
            background-color: #f8f9fa;
            color: black;
            border-color: black;
            transform: translateY(-2px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .login-link-btn:active,
        .login-link-btn:focus {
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
    </style>
</head>

<body class="login-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6 p-0">
                <div class="left-container">
                    <img src="img/cvsucampus.jpg" alt="Department Bulletin" class="left-container-img">
                    <div class="overlay">
                        <span class="kabsu-font">WELCOME KABSUHENYOS!</span>
                        <p>Producing professional, skilled and morally upright individuals for global competitiveness.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 d-flex align-items-center justify-content-center">
                <div class="right-container">
                    <h2 class="mb-4 signup-text">Password Recovery</h2>

                    <?php if (isset($_SESSION["reset_success"])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php 
                                echo htmlspecialchars($_SESSION["reset_success"]); 
                                unset($_SESSION["reset_success"]);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($resetErr)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($resetErr); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?role=' . htmlspecialchars($role); ?>" method="post">
                        <!-- Email Section -->
                        <div class="mb-3">
                            <label for="email" class="form-label">Enter your CvSU Email</label>
                            <input type="email" class="form-control <?php echo !empty($emailErr) ? 'is-invalid' : ''; ?>"
                                id="email" name="email" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
                            <?php if (!empty($emailErr)): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($emailErr); ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Security Questions Section -->
                        <div class="mb-3">
                            <label for="security_question1" class="form-label">Security Question 1</label>
                            <select class="form-select mb-2" id="security_question1" name="security_question1" required>
                                <option value="" disabled selected>Select a question</option>
                                <option value="What was your first pet's name?">What was your first pet's name?</option>
                                <option value="What city were you born in?">What city were you born in?</option>
                                <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                            </select>
                            <input type="text" class="form-control <?php echo !empty($answer1Err) ? 'is-invalid' : ''; ?>"
                                name="security_answer1" placeholder="Your answer" required>
                            <?php if (!empty($answer1Err)): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($answer1Err); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="security_question2" class="form-label">Security Question 2</label>
                            <select class="form-select mb-2" id="security_question2" name="security_question2" required>
                                <option value="" disabled selected>Select a question</option>
                                <option value="What was the name of your first school?">What was the name of your first school?</option>
                                <option value="What was your childhood nickname?">What was your childhood nickname?</option>
                                <option value="What is your favorite book?">What is your favorite book?</option>
                            </select>
                            <input type="text" class="form-control <?php echo !empty($answer2Err) ? 'is-invalid' : ''; ?>"
                                name="security_answer2" placeholder="Your answer" required>
                            <?php if (!empty($answer2Err)): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($answer2Err); ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- New Password Section -->
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <div class="password-field-wrapper">
                                <input type="password" class="form-control <?php echo !empty($passwordErr) ? 'is-invalid' : ''; ?>"
                                    id="new_password" name="new_password" required>
                                <i class="bi bi-eye-slash password-toggle" id="togglePassword"></i>
                                <?php if (!empty($passwordErr)): ?>
                                    <div class="invalid-feedback"><?php echo htmlspecialchars($passwordErr); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="password-field-wrapper">
                                <input type="password" class="form-control <?php echo !empty($confirmPasswordErr) ? 'is-invalid' : ''; ?>"
                                    id="confirm_password" name="confirm_password" required>
                                <i class="bi bi-eye-slash password-toggle" id="togglePassword-2"></i>
                                <?php if (!empty($confirmPasswordErr)): ?>
                                    <div class="invalid-feedback"><?php echo htmlspecialchars($confirmPasswordErr); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn submit-btn">Verify and Reset Password</button>
                            <a href="login.php?role=<?php echo htmlspecialchars($role); ?>" class="btn login-link-btn">Back to Login</a>
                        </div>
                    </form>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const togglePassword = document.querySelector('#togglePassword');
                            const password = document.querySelector('#new_password');
                            const togglePassword2 = document.querySelector('#togglePassword-2');
                            const confirmPassword = document.querySelector('#confirm_password');

                            togglePassword.addEventListener('click', function() {
                                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                                password.setAttribute('type', type);
                                this.classList.toggle('bi-eye');
                                this.classList.toggle('bi-eye-slash');
                            });

                            togglePassword2.addEventListener('click', function() {
                                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                                confirmPassword.setAttribute('type', type);
                                this.classList.toggle('bi-eye');
                                this.classList.toggle('bi-eye-slash');
                            });
                        });
                    </script>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>