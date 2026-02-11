<?php
session_start();

// Database connection
$host = 'localhost';
$dbname = 'wachemo_dss';
$username = 'root';
$password = '';

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if (isset($_POST['student_login'])) {
            // Student login
            $studentId = $_POST['student_id'] ?? '';
            $password = $_POST['password'] ?? '';
            
            $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
            $stmt->execute([$studentId]);
            $student = $stmt->fetch();
            
            if ($student) {
                if (empty($student['password_hash'])) {
                    // First time login - student ID is the password
                    if ($password === $student['student_id']) {
                        // Hash and save the password
                        $hashedPassword = password_hash($student['student_id'], PASSWORD_BCRYPT);
                        $updateStmt = $pdo->prepare("UPDATE students SET password_hash = ? WHERE student_id = ?");
                        $updateStmt->execute([$hashedPassword, $studentId]);
                        
                        // Set session
                        $_SESSION['user_id'] = $student['student_id'];
                        $_SESSION['user_type'] = 'student';
                        $_SESSION['user_name'] = $student['full_name'];
                        $_SESSION['student_data'] = $student;
                        
                        header("Location: student-portal.php");
                        exit();
                    } else {
                        $error = "Invalid student ID or password";
                    }
                } else {
                    // Regular login
                    if (password_verify($password, $student['password_hash'])) {
                        $_SESSION['user_id'] = $student['student_id'];
                        $_SESSION['user_type'] = 'student';
                        $_SESSION['user_name'] = $student['full_name'];
                        $_SESSION['student_data'] = $student;
                        
                        header("Location: student-portal.php");
                        exit();
                    } else {
                        $error = "Invalid student ID or password";
                    }
                }
            } else {
                $error = "Student not found";
            }
            
        } elseif (isset($_POST['admin_login'])) {
            // Admin login
            $adminUser = $_POST['admin_username'] ?? '';
            $adminPass = $_POST['admin_password'] ?? '';
            
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$adminUser]);
            $admin = $stmt->fetch();
            
            if ($admin) {
                if (password_verify($adminPass, $admin['password_hash'])) {
                    $_SESSION['user_id'] = $admin['admin_id'];
                    $_SESSION['user_type'] = 'admin';
                    $_SESSION['user_name'] = $admin['full_name'];
                    $_SESSION['admin_data'] = $admin;
                    
                    header("Location: admin-portal.php");
                    exit();
                } else {
                    $error = "Invalid admin credentials";
                }
            } else {
                $error = "Admin not found";
            }
        }
    } catch(PDOException $e) {
        $error = "Database connection failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Wachemo University DSS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="mobile-responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    
    <style>
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .login-info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .login-info-box h4 {
            color: #1565c0;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="logo-container">
                <img src="wculogo.png" alt="Wachemo University Logo" class="logo">
                <div class="logo-text">
                    <h1>Wachemo University</h1>
                    <p>Department Selection System</p>
                </div>
            </div>

            <!-- Desktop Navigation -->
            <nav class="main-nav">
                <ul>
                    <li><a href="index.php" class="nav-link"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="login.php" class="nav-link active"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="about.php" class="nav-link"><i class="fas fa-info-circle"></i> About</a></li>
                    <li><a href="contact.php" class="nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['user_type'] == 'student'): ?>
                            <li><a href="student-portal.php" class="nav-link"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
                        <?php elseif($_SESSION['user_type'] == 'admin'): ?>
                            <li><a href="admin-portal.php" class="nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="student-portal.php" class="nav-link"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
                        <li><a href="admin-portal.php" class="nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation menu">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Mobile Navigation -->
    <div class="mobile-nav" id="mobileNav">
        <button class="mobile-menu-close" id="mobileMenuClose" aria-label="Close navigation menu">
            <i class="fas fa-times"></i>
        </button>
        <ul>
            <li><a href="index.php" class="mobile-nav-link"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="login.php" class="mobile-nav-link active"><i class="fas fa-sign-in-alt"></i> Login</a></li>
            <li><a href="about.php" class="mobile-nav-link"><i class="fas fa-info-circle"></i> About</a></li>
            <li><a href="contact.php" class="mobile-nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <?php if($_SESSION['user_type'] == 'student'): ?>
                    <li><a href="student-portal.php" class="mobile-nav-link"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
                <?php elseif($_SESSION['user_type'] == 'admin'): ?>
                    <li><a href="admin-portal.php" class="mobile-nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
                <?php endif; ?>
            <?php else: ?>
                <li><a href="student-portal.php" class="mobile-nav-link"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
                <li><a href="admin-portal.php" class="mobile-nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Login Section -->
    <section class="section login-main-section">
        <div class="container">
            <h2 class="section-title">System Access</h2>
            <p class="section-subtitle">Login to your account</p>
            
            <?php if($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <div class="login-info-box">
                <h4><i class="fas fa-info-circle"></i> Test Credentials</h4>
                <p><strong>For Students:</strong> Use Student ID (e.g., WCU240001) with password: <strong>password</strong></p>
                <p><strong>For Admins:</strong> Use username (admin1, registrar, dssadmin) with password: <strong>password</strong></p>
                <p><strong>First-time Students:</strong> Use your Student ID as both username and password</p>
            </div>

            <div class="login-container">
                <!-- Student Login -->
                <div class="login-card">
                    <div class="login-card-header">
                        <i class="fas fa-user-graduate login-icon"></i>
                        <h3>Student Login</h3>
                    </div>
                    <div class="login-card-body">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="studentId">Student ID</label>
                                <input type="text" id="studentId" name="student_id" placeholder="Enter your student ID" required>
                            </div>
                            <div class="form-group">
                                <label for="studentPassword">Password</label>
                                <input type="password" id="studentPassword" name="password" placeholder="Enter your password" required>
                            </div>
                            <div class="form-group form-check">
                                <input type="checkbox" id="rememberMe">
                                <label for="rememberMe">Remember me</label>
                            </div>
                            <button type="submit" name="student_login" class="btn btn-primary btn-block">Login to Student Portal</button>
                        </form>
                        <div class="login-help">
                            <p><a href="#"><i class="fas fa-key"></i> Forgot password?</a></p>
                            <p><i class="fas fa-info-circle"></i> First time user? Use your student ID as password</p>
                        </div>
                    </div>
                </div>

                <!-- Admin Login -->
                <div class="login-card">
                    <div class="login-card-header">
                        <i class="fas fa-user-shield login-icon"></i>
                        <h3>Administrator Login</h3>
                    </div>
                    <div class="login-card-body">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="adminUsername">Username</label>
                                <input type="text" id="adminUsername" name="admin_username" placeholder="Enter admin username" required>
                            </div>
                            <div class="form-group">
                                <label for="adminPassword">Password</label>
                                <input type="password" id="adminPassword" name="admin_password" placeholder="Enter admin password" required>
                            </div>
                            <button type="submit" name="admin_login" class="btn btn-secondary btn-block">Login to Admin Portal</button>
                        </form>
                        <div class="login-help">
                            <p><i class="fas fa-shield-alt"></i> For registrar staff only</p>
                            <p><i class="fas fa-exclamation-triangle"></i> Unauthorized access is prohibited</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Login Information -->
            <div class="login-info">
                <h3>Login Information</h3>
                <div class="info-cards">
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <h4>Important Dates</h4>
                        <ul>
                            <li>College Selection: Sep 1-30, 2024 (First Semester)</li>
                            <li>Department Selection: Feb 1-15, 2025 (Second Semester)</li>
                            <li>Allocation Results: Feb 20, 2025</li>
                            <li>Appeal Period: Feb 21-25, 2025</li>
                        </ul>
                    </div>
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <h4>Need Help?</h4>
                        <ul>
                            <li>Contact Registrar Office</li>
                            <li>Email: dss-support@wachemo.edu.et</li>
                            <li>Phone: +251-46-XXX-XXXX</li>
                            <li>Office Hours: 8:30 AM - 5:00 PM</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <img src="wculogo.png" alt="Wachemo University Logo" style="width: 40px; height: 40px;">
                    <div>
                        <h3>Wachemo University</h3>
                        <p>Department Selection System</p>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="about.php">About System</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>

                <div class="footer-info">
                    <h4>System Info</h4>
                    <p><strong>Version:</strong> 2.0.0</p>
                    <p><strong>For:</strong> First-Year Students</p>
                    <p><strong>Campuses:</strong> Main & Durame</p>
                    <p><strong>Stream System:</strong> Natural & Social</p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Wachemo University - Department Selection System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>