<?php
session_start();
require_once("connections.php");
// Initialize variables
$full_name = $email = $password = $confirm_password = $department = "";
$nameErr = $emailErr = $passwordErr = $confirmPasswordErr = $departmentErr = $signupErr = "";
$dataErr = "";
$security_question1 = $security_answer1 = $security_question2 = $security_answer2 = "";
$question1Err = $answer1Err = $question2Err = $answer2Err = "";
// Get database connection
$connections = getDBConnection();
if (!$connections) {
    die("Database connection failed: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Name validation
    if (empty($_POST["full_name"])) {
        $nameErr = "Full name is required!";
    } else {
        $full_name = trim($_POST["full_name"]);
        if (!preg_match("/^[a-zA-Z ]*$/", $full_name)) {
            $nameErr = "Only letters and white space allowed";
        }
    }

    // Department validation
    $department = isset($_POST["department"]) ? trim($_POST["department"]) : "";
    $department_id = null;

    if (empty($department)) {
        $departmentErr = "Department is required!";
    } else {
        // Get department details from departments_tbl based on department_id
        $dept_query = "SELECT department_id FROM departments_tbl WHERE department_id = ?";
        $dept_stmt = mysqli_prepare($connections, $dept_query);
        mysqli_stmt_bind_param($dept_stmt, "i", $department);
        mysqli_stmt_execute($dept_stmt);
        mysqli_stmt_bind_result($dept_stmt, $department_id);
        mysqli_stmt_fetch($dept_stmt);
        mysqli_stmt_close($dept_stmt);

        if (!$department_id) {
            $departmentErr = "Invalid department selected";
        }
    }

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
        if (strlen($password) < 8) {
            $passwordErr = "Password must be at least 8 characters!";
        }
    }

    // Confirm password validation
    if (empty($_POST["confirm_password"])) {
        $confirmPasswordErr = "Please confirm your password!";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if ($password !== $confirm_password) {
            $confirmPasswordErr = "Passwords do not match!";
        }
    }
    // Security questions validation
if (empty($_POST["security_question1"])) {
    $question1Err = "Security question 1 is required!";
} else {
    $security_question1 = trim($_POST["security_question1"]);
}

if (empty($_POST["security_answer1"])) {
    $answer1Err = "Answer for question 1 is required!";
} else {
    $security_answer1 = trim($_POST["security_answer1"]);
}

if (empty($_POST["security_question2"])) {
    $question2Err = "Security question 2 is required!";
} else {
    $security_question2 = trim($_POST["security_question2"]);
}

if (empty($_POST["security_answer2"])) {
    $answer2Err = "Answer for question 2 is required!";
} else {
    $security_answer2 = trim($_POST["security_answer2"]);
}

    // Data privacy checkbox validation
    if (empty($_POST["dataCheck"])) {
        $dataErr = "You must agree to the Data Privacy Act";
    }

    // If no errors, proceed with registration
    if (
        empty($nameErr) && empty($emailErr) && empty($passwordErr) &&
        empty($confirmPasswordErr) && empty($departmentErr) && empty($dataErr)
    ) {

        // Check if email already exists
        $check_query = "SELECT email FROM users_tbl WHERE email = ?";
        $check_stmt = mysqli_prepare($connections, $check_query);
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $signupErr = "Email already registered!";
        } else {
            // Insert new student with department - using plain password (not hashed)
            $insert_query = "INSERT INTO users_tbl (full_name, email, password, role, department_id, security_question1, security_answer1, security_question2, security_answer2) VALUES (?, ?, ?, 'student', ?, ?, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($connections, $insert_query);
            
            if ($insert_stmt) {
                mysqli_stmt_bind_param(
                    $insert_stmt, 
                    "sssissss", 
                    $full_name, 
                    $email, 
                    $password,
                    $department_id,
                    $security_question1, 
                    $security_answer1, 
                    $security_question2, 
                    $security_answer2
                );
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    $_SESSION['signup_success'] = true;
                    header("Location: login.php?role=student");
                    exit();
                } else {
                    $signupErr = "Registration failed. Please try again. Error: " . mysqli_error($connections);
                }
                mysqli_stmt_close($insert_stmt);
            }
        }
        mysqli_stmt_close($check_stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Sign Up | CvSU Silang</title>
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

        /* Signup Button Styling */
        .signup-submit-btn {
            background-color: #3b5736 !important;
            border-color: #3b5736 !important;
            color: white !important;
            transition: all 0.3s ease;
        }

        .signup-submit-btn:hover {
            background-color: #3b5736 !important;
            border-color: #3b5736 !important;
            transform: translateY(-2px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        }

        .signup-submit-btn:active,
        .signup-submit-btn:focus {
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

        .form-label {
            font-size: 0.8125rem;
            margin-bottom: 0.25rem;
            text-align: left;
            display: block;
            font-weight: 500;
            color: #333;
            height: 1rem;
        }

        .form-control, .form-select {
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

        .row {
            margin-left: -0.40;
            margin-right: -0.40;
            display: flex;
            align-items: flex-start;
        }

        .col-md-6 {
            padding: 0.5rem;
        }

        .position-relative {
            margin-bottom: 0;
        }

        .form-select {
            text-overflow: ellipsis;
            overflow: hidden;
            white-space: nowrap;
            padding-right: 2rem !important;
        }

        .form-select option {
            text-overflow: ellipsis;
            overflow: hidden;
            white-space: nowrap;
            padding-right: 1rem;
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
                        <span class="kabsu-font" h1>WELCOME KABSUHENYOS!</span>
                        <p>Producing professional, skilled and morally upright individuals for global competitiveness.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 d-flex align-items-center justify-content-center">
                <div class="right-container">
                    <h2 class="mb-4 signup-text">Sign Up</h2>

                    <?php if (!empty($signupErr)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($signupErr); ?></div>
                    <?php endif; ?>

                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control <?php echo !empty($nameErr) ? 'is-invalid' : ''; ?>"
                                        id="full_name" name="full_name" required value="<?php echo htmlspecialchars($full_name); ?>">
                                    <?php if (!empty($nameErr)): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($nameErr); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="department" class="form-label">Department</label>
                                    <select class="form-select <?php echo !empty($departmentErr) ? 'is-invalid' : ''; ?>"
                                        id="department" name="department" required>
                                        <option value="" disabled selected>Select your department</option>
                                        <?php
                                        // Fetch departments from database
                                        $dept_query = "SELECT department_id, department_name FROM departments_tbl";
                                        $dept_result = mysqli_query($connections, $dept_query);
                                        while ($row = mysqli_fetch_assoc($dept_result)) {
                                            $selected = ($department == $row['department_id']) ? 'selected' : '';
                                            echo "<option value='{$row['department_id']}' $selected>{$row['department_name']}</option>";
                                        }
                                        ?>
                                    </select>
                                    <?php if (!empty($departmentErr)): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($departmentErr); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">CvSU Email</label>
                                    <input type="email" class="form-control <?php echo !empty($emailErr) ? 'is-invalid' : ''; ?>"
                                        id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
                                    <?php if (!empty($emailErr)): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($emailErr); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="password-field-wrapper">
                                        <input type="password" class="form-control <?php echo !empty($passwordErr) ? 'is-invalid' : ''; ?>"
                                            id="password" name="password" required>
                                        <i class="bi bi-eye-slash password-toggle" id="togglePassword"></i>
                                        <?php if (!empty($passwordErr)): ?>
                                            <div class="invalid-feedback">
                                                <?php echo htmlspecialchars($passwordErr); ?>
                                            </div>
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
                                            <div class="invalid-feedback">
                                                <?php echo htmlspecialchars($confirmPasswordErr); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="security_question1" class="form-label">Security Question 1</label>
                                    <select class="form-select" id="security_question1" name="security_question1" required>
                                        <option value="" disabled selected>Select a question</option>
                                        <option value="What was your first pet's name?">What was your first pet's name?</option>
                                        <option value="What city were you born in?">What city were you born in?</option>
                                        <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="security_answer1" class="form-label">Answer</label>
                                    <input type="text" class="form-control" id="security_answer1" name="security_answer1" required>
                                </div>

                                <div class="mb-3">
                                    <label for="security_question2" class="form-label">Security Question 2</label>
                                    <select class="form-select" id="security_question2" name="security_question2" required>
                                        <option value="" disabled selected>Select a question</option>
                                        <option value="What was the name of your first school?">What was the name of your first school?</option>
                                        <option value="What was your childhood nickname?">What was your childhood nickname?</option>
                                        <option value="What is your favorite book?">What is your favorite book?</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="security_answer2" class="form-label">Answer</label>
                                    <input type="text" class="form-control" id="security_answer2" name="security_answer2" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input <?php echo (!empty($dataErr)) ? 'is-invalid' : ''; ?>"
                                id="dataCheck" name="dataCheck" required>
                            <label class="form-check-label small" for="dataCheck">
                                I agree to the <a href="datapriv.php?role=student" target="_blank" class="text-decoration-none">Data Privacy Act</a>
                            </label>
                            <?php if (!empty($dataErr)): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($dataErr); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary signup-submit-btn">Sign Up</button>
                            <a href="login.php?role=student" class="btn btn-secondary login-link-btn">Already have an account? Log In</a>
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
</body>

</html>