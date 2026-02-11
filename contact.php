<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userType = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
$userName = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['fullName'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // In a real application, you would save to database or send email
    // For now, just show success message
    $_SESSION['message'] = [
        'text' => 'Thank you for your message! We will respond as soon as possible.',
        'type' => 'success'
    ];
    header("Location: contact.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Wachemo University DSS</title>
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
                    <li><a href="about.php" class="nav-link"><i class="fas fa-info-circle"></i> About</a></li>
                    <li><a href="contact.php" class="nav-link active"><i class="fas fa-envelope"></i> Contact</a></li>
                    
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
            <li><a href="about.html" class="mobile-nav-link"><i class="fas fa-info-circle"></i> About</a></li>
            <li><a href="contact.html" class="mobile-nav-link active"><i class="fas fa-envelope"></i> Contact</a></li>
            <li><a href="student-portal.html" class="mobile-nav-link"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
            <li><a href="admin-portal.html" class="mobile-nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
        </ul>
    </div>

    <!-- Contact Hero -->
    <section class="contact-hero">
        <div class="container">
            <h1>Contact & Support</h1>
            <p>Get in touch with Wachemo University Registrar Office and Technical Support Team</p>
        </div>
    </section>

    <!-- Contact Information -->
    <section class="section contact-info-section">
        <div class="container">
            <div class="contact-grid">
                <!-- University Information -->
                <div class="contact-card">
                    <div class="contact-card-header">
                        <i class="fas fa-university"></i>
                        <h3>Wachemo University</h3>
                    </div>
                    <div class="contact-card-body">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Main Campus Address</h4>
                                <p>Wachemo University Main Campus</p>
                                <p>P.O. Box 667, Hosanna, Ethiopia</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Durame Campus Address</h4>
                                <p>Wachemo University Durame Campus</p>
                                <p>Durame, Kembata Tembaro Zone, Ethiopia</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Main Office Phone</h4>
                                <p>+251-46-XXX-XXXX</p>
                                <p>+251-46-XXX-XXXX (Registrar Office)</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Email Address</h4>
                                <p>info@wachemo.edu.et</p>
                                <p>registrar@wachemo.edu.et</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Department Selection System Support -->
                <div class="contact-card">
                    <div class="contact-card-header">
                        <i class="fas fa-headset"></i>
                        <h3>DSS Technical Support</h3>
                    </div>
                    <div class="contact-card-body">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-question-circle"></i>
                            </div>
                            <div class="contact-text">
                                <h4>System Support</h4>
                                <p>For technical issues with the Department Selection System</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Support Email</h4>
                                <p>dss-support@wachemo.edu.et</p>
                                <p>dss-help@wachemo.edu.et</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Support Phone</h4>
                                <p>+251-46-XXX-XXXX (Ext. 123)</p>
                                <p>Mon-Fri: 8:30 AM - 5:00 PM</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Support Hours</h4>
                                <p>Monday - Friday: 8:30 AM - 5:00 PM</p>
                                <p>Saturday: 9:00 AM - 12:00 PM</p>
                                <p>Sunday: Closed</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Emergency Contact -->
                <div class="contact-card">
                    <div class="contact-card-header">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Emergency Contact</h3>
                    </div>
                    <div class="contact-card-body">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Registrar Office Head</h4>
                                <p>Mr. Alemu Bekele</p>
                                <p>+251-9XX-XXX-XXX</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-laptop-code"></i>
                            </div>
                            <div class="contact-text">
                                <h4>IT Department Head</h4>
                                <p>Mrs. Selamawit Tekle</p>
                                <p>+251-9XX-XXX-XXX</p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-comments"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Student Affairs</h4>
                                <p>For allocation complaints and appeals</p>
                                <p>student-affairs@wachemo.edu.et</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Form Section -->
    <section class="section contact-form-section">
        <div class="container">
            <h2 class="section-title">Send Us a Message</h2>
            <p class="section-subtitle">We'll respond to your inquiry as soon as possible</p>

            <div class="contact-form-container">
                <form id="contactForm" class="contact-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="fullName">Full Name *</label>
                            <input type="text" id="fullName" name="fullName" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone">
                        </div>
                        <div class="form-group">
                            <label for="studentId">Student ID (if applicable)</label>
                            <input type="text" id="studentId" name="studentId">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="department">Department / Office</label>
                        <select id="department" name="department">
                            <option value="">Select department</option>
                            <option value="registrar">Registrar Office</option>
                            <option value="dss">Department Selection System Support</option>
                            <option value="it">IT Department</option>
                            <option value="student-affairs">Student Affairs</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" required>
                    </div>

                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" rows="6" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="attachment">Attachment (Optional)</label>
                        <input type="file" id="attachment" name="attachment">
                        <small class="file-note">Maximum file size: 5MB. Allowed formats: PDF, JPG, PNG</small>
                    </div>

                    <div class="form-group form-check">
                        <input type="checkbox" id="copyMe" name="copyMe">
                        <label for="copyMe">Send me a copy of this message</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-submit">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>

                <div class="contact-form-info">
                    <h3>Before You Contact Us</h3>
                    <div class="info-box">
                        <h4><i class="fas fa-lightbulb"></i> Quick Solutions</h4>
                        <ul>
                            <li>Forgot password? Use the "Forgot Password" link on login page</li>
                            <li>First time user? Use your admission number as password</li>
                            <li>Department selection period: Check the announcement page</li>
                            <li>Allocation results: Will be published on student portal</li>
                        </ul>
                    </div>

                    <div class="info-box">
                        <h4><i class="fas fa-clock"></i> Response Time</h4>
                        <p>We aim to respond to all inquiries within:</p>
                        <ul>
                            <li>24 hours for urgent matters</li>
                            <li>2-3 business days for general inquiries</li>
                            <li>5 business days for complex technical issues</li>
                        </ul>
                    </div>

                    <div class="info-box">
                        <h4><i class="fas fa-map-marker-alt"></i> Visit Us</h4>
                        <p><strong>Registrar Office Location:</strong></p>
                        <p>Main Administration Building, 2nd Floor</p>
                        <p>Room 205, Wachemo University Main Campus</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="section faq-section">
        <div class="container">
            <h2 class="section-title">Frequently Asked Questions</h2>

            <div class="faq-container">
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>When is the department selection period?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>The department selection period for first-year students is typically from February 1 to February 15 each academic year. Exact dates are announced on the university website and student portal.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <h3>How is my total score calculated?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Total score is calculated as: GPA (50%) + Entrance Exam (20%) + COC (30%). Female and disabled students receive an additional 5% bonus. For example, a female student with 80% base score gets 85% final score.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <h3>Can I change my department preferences after submission?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Yes, you can modify your preferences until the selection deadline. After the deadline, no changes are allowed. Log into the student portal to make changes before the deadline.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <h3>When will department allocation results be published?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Allocation results are typically published on February 20. You can view your assigned department and campus by logging into the student portal.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <h3>What should I do if I forget my login password?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Click the "Forgot Password" link on the login page. You will need to provide your student ID and registered email address. A password reset link will be sent to your email.</p>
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
                        <li><a href="index.html">Home</a></li>
                        <li><a href="login.html">Login</a></li>
                        <li><a href="about.html">About System</a></li>
                        <li><a href="contact.html">Contact</a></li>
                    </ul>
                </div>

                <div class="footer-info">
                    <h4>Contact Info</h4>
                    <p><i class="fas fa-phone"></i> +251-46-XXX-XXXX</p>
                    <p><i class="fas fa-envelope"></i> dss-support@wachemo.edu.et</p>
                    <p><i class="fas fa-map-marker-alt"></i> Main Campus, Hosanna</p>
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