<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userType = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
$userName = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - Wachemo University DSS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="mobile-responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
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
                    <li><a href="login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="about.php" class="nav-link active"><i class="fas fa-info-circle"></i> About</a></li>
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

    
    <!-- Mobile Navigation -->
    <div class="mobile-nav" id="mobileNav">
        <button class="mobile-menu-close" id="mobileMenuClose" aria-label="Close navigation menu">
            <i class="fas fa-times"></i>
        </button>
        <ul>
            <li><a href="index.html" class="mobile-nav-link"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="login.html" class="mobile-nav-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
            <li><a href="about.html" class="mobile-nav-link active"><i class="fas fa-info-circle"></i> About</a></li>
            <li><a href="contact.html" class="mobile-nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
            <li><a href="student-portal.html" class="mobile-nav-link"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
            <li><a href="admin-portal.html" class="mobile-nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
        </ul>
    </div>

    <!-- About Hero -->
    <section class="about-hero">
        <div class="container">
            <h1>About the Department Selection System</h1>
            <p>Automated, Fair, and Transparent System for First-Year Student Placement</p>
        </div>
    </section>

    <!-- System Background -->
    <section class="section background-section">
        <div class="container">
            <h2 class="section-title">Background of the Study</h2>
            <div class="background-content">
                <div class="background-text">
                    <p>Wachemo University is one of the public universities in Ethiopia with two campuses: <strong>Main Campus</strong> and <strong>Durame Campus</strong>. Every year, a large number of first-year (freshman) students are admitted to different
                        colleges.
                    </p>
                    <p>After completing common freshman courses, students must be assigned to academic departments. Traditionally, department selection has been handled using manual or semi-manual methods, which are:</p>
                    <ul class="problem-list">
                        <li><i class="fas fa-times-circle"></i> Time-consuming</li>
                        <li><i class="fas fa-times-circle"></i> Error-prone</li>
                        <li><i class="fas fa-times-circle"></i> Sometimes unfair</li>
                    </ul>
                    <p>To solve these problems, the automated <strong>Department Selection System (DSS)</strong> was developed.</p>
                </div>
                <div class="background-image">
                    <img src="https://via.placeholder.com/400x300/4CAF50/FFFFFF?text=University+Process" alt="University Process">
                </div>
            </div>
        </div>
    </section>

    <!-- Objectives -->
    <section class="section objectives-section">
        <div class="container">
            <h2 class="section-title">System Objectives</h2>

            <div class="objectives-grid">
                <div class="objective-card">
                    <div class="objective-icon">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h3>General Objective</h3>
                    <p>To design and develop a computerized Department Selection System for first-year students of Wachemo University.</p>
                </div>

                <div class="objective-card">
                    <div class="objective-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <h3>Automation</h3>
                    <p>To automate department selection process for both Main Campus and Durame Campus.</p>
                </div>

                <div class="objective-card">
                    <div class="objective-icon">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <h3>Score Calculation</h3>
                    <p>To calculate student placement using GPA, entrance results, and COC results.</p>
                </div>

                <div class="objective-card">
                    <div class="objective-icon">
                        <i class="fas fa-balance-scale"></i>
                    </div>
                    <h3>Fairness</h3>
                    <p>To support affirmative action rules and ensure fair allocation for all students.</p>
                </div>

                <div class="objective-card">
                    <div class="objective-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Efficiency</h3>
                    <p>To reduce human error and time consumption in the department selection process.</p>
                </div>

                <div class="objective-card">
                    <div class="objective-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3>Transparency</h3>
                    <p>To improve fairness and transparency in department allocation decisions.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Score Calculation -->
    <section class="section calculation-section">
        <div class="container">
            <h2 class="section-title">Score Calculation System</h2>

            <div class="calculation-details">
                <div class="formula-box">
                    <h3>Total Score Formula</h3>
                    <div class="formula">
                        <p><strong>Total Score = (GPA × 50%) + (Entrance Exam × 20%) + (COC × 30%)</strong></p>
                    </div>
                    <div class="formula-breakdown">
                        <div class="breakdown-item">
                            <h4>GPA Contribution</h4>
                            <p>50% of total score</p>
                        </div>
                        <div class="breakdown-item">
                            <h4>Entrance Exam</h4>
                            <p>20% of total score (out of 600)</p>
                        </div>
                        <div class="breakdown-item">
                            <h4>COC Exam</h4>
                            <p>30% of total score (out of 30)</p>
                        </div>
                    </div>
                </div>

                <div class="bonus-box">
                    <h3>Bonus Rules (Affirmative Action)</h3>
                    <div class="bonus-items">
                        <div class="bonus-item">
                            <div class="bonus-icon">
                                <i class="fas fa-female"></i>
                            </div>
                            <div class="bonus-text">
                                <h4>Female Students</h4>
                                <p>+5% bonus added to total score</p>
                            </div>
                        </div>
                        <div class="bonus-item">
                            <div class="bonus-icon">
                                <i class="fas fa-wheelchair"></i>
                            </div>
                            <div class="bonus-text">
                                <h4>Disabled Students</h4>
                                <p>+5% bonus added to total score</p>
                            </div>
                        </div>
                    </div>
                    <div class="example-box">
                        <h4>Example Calculation</h4>
                        <p>A female student with GPA 3.8/4.0, Entrance Exam 550/600, and COC 25/30:</p>
                        <p>Base Score: (3.8/4.0×50) + (550/600×20) + (25/30×30) = 47.5 + 18.33 + 25 = <strong>90.83%</strong></p>
                        <p>With female bonus: 90.83 + 5 = <strong>95.83%</strong></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- System Scope -->
    <section class="section scope-section">
        <div class="container">
            <h2 class="section-title">System Scope</h2>
            <div class="scope-content">
                <div class="scope-included">
                    <h3><i class="fas fa-check-circle"></i> Included in System</h3>
                    <ul>
                        <li>First-year (freshman) students only</li>
                        <li>Main Campus and Durame Campus</li>
                        <li>Department placement allocation</li>
                        <li>Score calculation based on academic performance</li>
                        <li>Affirmative action implementation</li>
                    </ul>
                </div>
                <div class="scope-excluded">
                    <h3><i class="fas fa-times-circle"></i> Not Included in System</h3>
                    <ul>
                        <li>Course registration</li>
                        <li>Fee payment processing</li>
                        <li>Upper-year student placement</li>
                        <li>Academic advising</li>
                        <li>Grade recording</li>
                    </ul>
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
                    <p><strong>Version:</strong> 1.0.0</p>
                    <p><strong>For:</strong> First-Year Students</p>
                    <p><strong>Campuses:</strong> Main & Durame</p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; 2023 Wachemo University - Department Selection System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>

</html>