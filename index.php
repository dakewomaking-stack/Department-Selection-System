<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userType = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
$userName = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';

// Database connection
$host = 'localhost';
$dbname = 'wachemo_dss';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get stats for dashboard
    $totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $totalDepartments = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
    $preferencesSubmitted = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM student_preferences")->fetchColumn();
    $naturalStudents = $pdo->query("SELECT COUNT(*) FROM students WHERE stream = 'Natural'")->fetchColumn();
    $socialStudents = $pdo->query("SELECT COUNT(*) FROM students WHERE stream = 'Social'")->fetchColumn();
    
} catch(PDOException $e) {
    $totalStudents = 0;
    $totalDepartments = 0;
    $preferencesSubmitted = 0;
    $naturalStudents = 0;
    $socialStudents = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Wachemo University DSS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="mobile-responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    
    <style>
        .stream-highlight {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #6c757d;
        }
        
        .stream-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stream-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stream-card.natural {
            border-top: 4px solid #1565c0;
        }
        
        .stream-card.social {
            border-top: 4px solid #7b1fa2;
        }
        
        .stream-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .stream-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }
        
        .stream-icon.natural {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .stream-icon.social {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .stream-content ul {
            padding-left: 20px;
            margin-bottom: 15px;
        }
        
        .stream-content li {
            margin-bottom: 5px;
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
                    <li><a href="index.php" class="nav-link active"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="about.php" class="nav-link"><i class="fas fa-info-circle"></i> About</a></li>
                    <li><a href="contact.php" class="nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
                    
                    <?php if($isLoggedIn): ?>
                        <?php if($userType == 'student'): ?>
                            <li><a href="student-portal.php" class="nav-link"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
                        <?php elseif($userType == 'admin'): ?>
                            <li><a href="admin-portal.php" class="nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
                        <?php endif; ?>
                        <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars($userName); ?>)</a></li>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h2>Automated Department Selection System</h2>
                <p>For First-Year Students of Wachemo University</p>
                <p class="hero-subtitle">Main Campus & Durame Campus | Natural & Social Streams</p>
                <div class="hero-buttons">
                    <?php if($isLoggedIn && $userType == 'student'): ?>
                        <a href="student-portal.php" class="btn btn-primary">Go to Student Portal</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">Student Login</a>
                    <?php endif; ?>
                    
                    <?php if($isLoggedIn && $userType == 'admin'): ?>
                        <a href="admin-portal.php" class="btn btn-secondary">Go to Admin Portal</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-secondary">Admin Login</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="hero-image">
                <img src="wculogo.png" alt="University Campus">
            </div>
        </div>
    </section>

    <!-- Stream System Overview -->
    <section class="section">
        <div class="container">
            <div class="stream-highlight">
                <h2 class="section-title">Two-Stream Academic System</h2>
                <p class="section-subtitle">Students are placed in streams based on their academic background and preferences</p>
                
                <div class="stream-cards">
                    <div class="stream-card natural">
                        <div class="stream-header">
                            <div class="stream-icon natural">
                                <i class="fas fa-flask"></i>
                            </div>
                            <h3>Natural Stream</h3>
                        </div>
                        <div class="stream-content">
                            <p><strong>Focus:</strong> Sciences, Engineering, Medicine, Agriculture</p>
                            <ul>
                                <li>College of Engineering and Technology</li>
                                <li>College of Medicine and Health Sciences</li>
                                <li>College of Natural and Computational Sciences</li>
                                <li>College of Agricultural Sciences</li>
                            </ul>
                            <p><strong>COC Requirement:</strong> Required for Health/Medicine programs</p>
                            <p><strong>Students:</strong> <?php echo $naturalStudents; ?> enrolled</p>
                        </div>
                    </div>
                    
                    <div class="stream-card social">
                        <div class="stream-header">
                            <div class="stream-icon social">
                                <i class="fas fa-book"></i>
                            </div>
                            <h3>Social Stream</h3>
                        </div>
                        <div class="stream-content">
                            <p><strong>Focus:</strong> Humanities, Social Sciences, Business, Languages</p>
                            <ul>
                                <li>College of Business and Economics</li>
                                <li>College of Social Sciences and Humanities</li>
                                <li>Languages and Literature Departments</li>
                            </ul>
                            <p><strong>COC Requirement:</strong> Not required</p>
                            <p><strong>Students:</strong> <?php echo $socialStudents; ?> enrolled</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Stats -->
    <section class="section stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3><?php echo $totalStudents; ?>+</h3>
                    <p>First-Year Students</p>
                    <div class="stream-breakdown">
                        <span style="color: #1565c0;"><?php echo $naturalStudents; ?> Natural</span> | 
                        <span style="color: #7b1fa2;"><?php echo $socialStudents; ?> Social</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-university"></i>
                    </div>
                    <h3>2</h3>
                    <p>Campuses</p>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3><?php echo $totalDepartments; ?>+</h3>
                    <p>Departments</p>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3><?php echo $preferencesSubmitted; ?></h3>
                    <p>Preferences Submitted</p>
                </div>
            </div>
        </div>
    </section>

    <!-- System Process with Streams -->
    <section class="section process-section">
        <div class="container">
            <h2 class="section-title">How It Works</h2>
            <div class="process-steps">
                <div class="process-step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3>Stream Assignment</h3>
                        <p>Students are assigned to Natural or Social stream based on academic background</p>
                    </div>
                </div>
                <div class="process-step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3>College Selection (1st Sem)</h3>
                        <p>Students select colleges within their assigned stream</p>
                    </div>
                </div>
                <div class="process-step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3>Department Selection (2nd Sem)</h3>
                        <p>Students choose departments from their selected colleges</p>
                    </div>
                </div>
                <div class="process-step">
                    <div class="step-number">4</div>
                    <div class="step-content">
                        <h3>Stream-based Allocation</h3>
                        <p>Students are allocated to departments matching their stream</p>
                    </div>
                </div>
                <div class="process-step">
                    <div class="step-number">5</div>
                    <div class="step-content">
                        <h3>View Results</h3>
                        <p>Students can view their assigned department and campus online</p>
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
                    <p><strong>Streams:</strong> Natural & Social</p>
                    <p><strong>Campuses:</strong> Main & Durame</p>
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