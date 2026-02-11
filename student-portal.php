<?php
session_start();

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'wachemo_dss';
$dbusername = 'root';
$dbpassword = '';

$studentId = $_SESSION['user_id'];
$studentData = $_SESSION['student_data'] ?? [];
$departments = [];
$preferences = [];
$allocation = null;
$error = '';
$success = '';
$active_panel = 'profile'; // Default active panel

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbusername, $dbpassword);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get fresh student data
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->execute([$studentId]);
    $studentData = $stmt->fetch();
    
    // Check if student data exists
    if (!$studentData) {
        $error = "Student data not found. Please contact administrator.";
        // Redirect to login
        header("Location: login.php");
        exit();
    }
    
    // Ensure stream field exists (fallback for old database)
    if (!isset($studentData['stream']) || empty($studentData['stream'])) {
        // If stream field doesn't exist or is empty, show all departments
        $studentData['stream'] = null;
    }
    
    // Calculate total score if not set
    if (empty($studentData['total_score']) && isset($studentData['gpa']) && isset($studentData['entrance_score'])) {
        $bonus = 0;
        if ($studentData['gender'] === 'Female') $bonus += 5;
        if ($studentData['disability_status'] !== 'None') $bonus += 5;
        
        $gpa_score = ($studentData['gpa'] / 4.0) * 50;
        $entrance_score = ($studentData['entrance_score'] / 600) * 20;
        $coc_score = isset($studentData['coc_score']) ? ($studentData['coc_score'] / 30) * 30 : 0;
        
        $total = $gpa_score + $entrance_score + $coc_score + $bonus;
        
        // Update total score in database
        $updateStmt = $pdo->prepare("UPDATE students SET total_score = ? WHERE student_id = ?");
        $updateStmt->execute([$total, $studentId]);
        $studentData['total_score'] = $total;
    }
    
    // Get departments
    $departments = $pdo->query("SELECT * FROM departments ORDER BY campus, dept_name")->fetchAll();
    
    // Get student preferences
    $stmt = $pdo->prepare("
        SELECT sp.*, d.dept_name, d.college, d.campus, d.stream
        FROM student_preferences sp 
        JOIN departments d ON sp.dept_id = d.dept_id 
        WHERE sp.student_id = ? 
        ORDER BY sp.preference_order
    ");
    $stmt->execute([$studentId]);
    $preferences = $stmt->fetchAll();
    
    // Get allocation result
    $stmt = $pdo->prepare("
        SELECT ar.*, d.dept_name, d.college 
        FROM allocation_results ar 
        JOIN departments d ON ar.dept_id = d.dept_id 
        WHERE ar.student_id = ? AND ar.status IN ('Allocated', 'Confirmed')
    ");
    $stmt->execute([$studentId]);
    $allocation = $stmt->fetch();
    
    // Handle AJAX request for panel switching
    if (isset($_GET['ajax']) && $_GET['ajax'] == 1 && isset($_GET['panel'])) {
        $active_panel = $_GET['panel'];
        // Return just the panel content for AJAX requests
    }
    
    // Handle profile update - MODIFIED TO ALLOW MORE FIELDS
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        // Get form data with defaults to existing values
        $full_name = $_POST['full_name'] ?? $studentData['full_name'];
        $gender = $_POST['gender'] ?? $studentData['gender'];
        $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : $studentData['date_of_birth'];
        $admission_year = $_POST['admission_year'] ?? $studentData['admission_year'];
        $disability_status = $_POST['disability_status'] ?? $studentData['disability_status'];
        $email = $_POST['email'] ?? $studentData['email'];
        $phone = $_POST['phone'] ?? $studentData['phone'];
        
        // Validate required fields
        $errors = [];
        if (empty($full_name)) $errors[] = "Full name is required";
        if (empty($gender)) $errors[] = "Gender is required";
        if (empty($email)) $errors[] = "Email is required";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
        
        if (empty($errors)) {
            try {
                // Update student profile - ALLOWED fields: full_name, gender, date_of_birth, admission_year, disability_status, email, phone
                // NOT ALLOWED: student_id, campus, stream
                $updateStmt = $pdo->prepare("
                    UPDATE students SET 
                        full_name = ?,
                        gender = ?,
                        date_of_birth = ?,
                        admission_year = ?,
                        disability_status = ?,
                        email = ?,
                        phone = ?
                    WHERE student_id = ?
                ");
                $updateStmt->execute([
                    $full_name,
                    $gender,
                    $date_of_birth,
                    $admission_year,
                    $disability_status,
                    $email,
                    $phone,
                    $studentId
                ]);
                
                $success = "Profile updated successfully!";
                
                // Refresh student data
                $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
                $stmt->execute([$studentId]);
                $studentData = $stmt->fetch();
                
                // Update session data
                $_SESSION['student_data'] = $studentData;
                $_SESSION['user_name'] = $studentData['full_name'];
                
            } catch (PDOException $e) {
                $error = "Error updating profile: " . $e->getMessage();
            }
        } else {
            $error = implode("<br>", $errors);
        }
    }
    
    // Handle preference submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_preferences'])) {
        // Validate that at least one preference is selected
        $has_preference = false;
        $preference_fields = ['mainPref1', 'mainPref2', 'mainPref3', 'duramePref1', 'duramePref2', 'duramePref3'];
        
        foreach ($preference_fields as $field) {
            if (!empty($_POST[$field])) {
                $has_preference = true;
                break;
            }
        }
        
        if ($has_preference) {
            // Delete existing preferences
            $deleteStmt = $pdo->prepare("DELETE FROM student_preferences WHERE student_id = ?");
            $deleteStmt->execute([$studentId]);
            
            // Prepare insert statement
            $insertStmt = $pdo->prepare("INSERT INTO student_preferences (student_id, dept_id, preference_order) VALUES (?, ?, ?)");
            
            $order = 1;
            // Main Campus preferences
            if (!empty($_POST['mainPref1'])) {
                $insertStmt->execute([$studentId, $_POST['mainPref1'], $order++]);
            }
            if (!empty($_POST['mainPref2'])) {
                $insertStmt->execute([$studentId, $_POST['mainPref2'], $order++]);
            }
            if (!empty($_POST['mainPref3'])) {
                $insertStmt->execute([$studentId, $_POST['mainPref3'], $order++]);
            }
            
            // Durame Campus preferences
            if (!empty($_POST['duramePref1'])) {
                $insertStmt->execute([$studentId, $_POST['duramePref1'], $order++]);
            }
            if (!empty($_POST['duramePref2'])) {
                $insertStmt->execute([$studentId, $_POST['duramePref2'], $order++]);
            }
            if (!empty($_POST['duramePref3'])) {
                $insertStmt->execute([$studentId, $_POST['duramePref3'], $order++]);
            }
            
            $success = "Preferences saved successfully!";
            
            // Refresh preferences
            $stmt = $pdo->prepare("
                SELECT sp.*, d.dept_name, d.college, d.campus, d.stream
                FROM student_preferences sp 
                JOIN departments d ON sp.dept_id = d.dept_id 
                WHERE sp.student_id = ? 
                ORDER BY sp.preference_order
            ");
            $stmt->execute([$studentId]);
            $preferences = $stmt->fetchAll();
        } else {
            $error = "Please select at least one department preference.";
        }
    }
    
    // Handle allocation confirmation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_allocation'])) {
        $updateStmt = $pdo->prepare("UPDATE allocation_results SET status = 'Confirmed' WHERE allocation_id = ? AND student_id = ?");
        $updateStmt->execute([$allocation['allocation_id'], $studentId]);
        
        $success = "Allocation confirmed successfully!";
        
        // Refresh allocation data
        $stmt = $pdo->prepare("
            SELECT ar.*, d.dept_name, d.college 
            FROM allocation_results ar 
            JOIN departments d ON ar.dept_id = d.dept_id 
            WHERE ar.student_id = ? AND ar.status IN ('Allocated', 'Confirmed')
        ");
        $stmt->execute([$studentId]);
        $allocation = $stmt->fetch();
    }
    
    // Handle allocation rejection
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_allocation'])) {
        $updateStmt = $pdo->prepare("UPDATE allocation_results SET status = 'Rejected' WHERE allocation_id = ? AND student_id = ?");
        $updateStmt->execute([$allocation['allocation_id'], $studentId]);
        
        $success = "Allocation rejected. Please contact the registrar office for assistance.";
        
        // Refresh allocation data
        $stmt = $pdo->prepare("
            SELECT ar.*, d.dept_name, d.college 
            FROM allocation_results ar 
            JOIN departments d ON ar.dept_id = d.dept_id 
            WHERE ar.student_id = ? AND ar.status IN ('Allocated', 'Confirmed')
        ");
        $stmt->execute([$studentId]);
        $allocation = $stmt->fetch();
    }
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Calculate bonus
$bonus = 0;
if ($studentData['gender'] === 'Female') $bonus += 5;
if ($studentData['disability_status'] !== 'None') $bonus += 5;

// Set active panel from GET parameter if provided
if (isset($_GET['panel'])) {
    $active_panel = $_GET['panel'];
}

// For AJAX requests, return only the panel content
if (isset($_GET['ajax']) && $_GET['ajax'] == 1 && isset($_GET['panel'])) {
    header('Content-Type: application/json');
    $panel_content = getPanelContent($active_panel, $studentData, $departments, $preferences, $allocation, $bonus, $error, $success);
    echo json_encode(['content' => $panel_content, 'panel' => $active_panel]);
    exit();
}

function getPanelContent($panel, $studentData, $departments, $preferences, $allocation, $bonus, $error, $success) {
    ob_start();
    
    switch($panel) {
        case 'profile':
            ?>
            <div class="panel-header">
                <h3><i class="fas fa-user"></i> Student Profile Information</h3>
                <button class="btn btn-small" onclick="toggleEditProfile()"><i class="fas fa-edit"></i> Edit Profile</button>
            </div>
            
            <!-- Profile View Mode -->
            <div class="profile-details" id="profile-view">
                <div class="detail-row">
                    <div class="detail-item">
                        <label>Full Name</label>
                        <p><?php echo htmlspecialchars($studentData['full_name']); ?></p>
                    </div>
                    <div class="detail-item">
                        <label>Gender</label>
                        <p><?php echo htmlspecialchars($studentData['gender']); ?></p>
                    </div>
                    <div class="detail-item">
                        <label>Date of Birth</label>
                        <p><?php echo !empty($studentData['date_of_birth']) ? date('F j, Y', strtotime($studentData['date_of_birth'])) : 'Not specified'; ?></p>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-item">
                        <label>Student ID</label>
                        <p class="readonly-field"><?php echo htmlspecialchars($studentData['student_id']); ?> <span class="not-allowed-badge"><i class="fas fa-lock"></i> Cannot be changed</span></p>
                    </div>
                    <div class="detail-item">
                        <label>Admission Year</label>
                        <p><?php echo htmlspecialchars($studentData['admission_year']); ?></p>
                    </div>
                    <div class="detail-item">
                        <label>Disability Status</label>
                        <p><?php echo htmlspecialchars($studentData['disability_status']); ?></p>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-item">
                        <label>Email</label>
                        <p><?php echo htmlspecialchars($studentData['email']); ?></p>
                    </div>
                    <div class="detail-item">
                        <label>Phone</label>
                        <p><?php echo !empty($studentData['phone']) ? htmlspecialchars($studentData['phone']) : 'Not specified'; ?></p>
                    </div>
                    <div class="detail-item">
                        <label>Current Campus</label>
                        <p class="readonly-field"><?php echo htmlspecialchars($studentData['campus']); ?> Campus <span class="not-allowed-badge"><i class="fas fa-lock"></i> Cannot be changed</span></p>
                    </div>
                    <div class="detail-item">
                        <label>Stream</label>
                        <p class="readonly-field"><?php echo $studentData['stream'] ? htmlspecialchars($studentData['stream']) . ' Stream' : 'Not Set'; ?> <span class="not-allowed-badge"><i class="fas fa-lock"></i> Cannot be changed</span></p>
                    </div>
                </div>
            </div>
            
            <!-- Edit Profile Form (Hidden by default) -->
            <div class="profile-edit" id="profile-edit" style="display: none;">
                <form method="POST" action="" id="profile-edit-form">
                    <div class="form-section">
                        <h4><i class="fas fa-user-edit"></i> Edit Your Profile Information</h4>
                        <p class="form-note"><i class="fas fa-info-circle"></i> Fields marked with <span class="not-allowed-badge"><i class="fas fa-lock"></i> Cannot be changed</span> are read-only</p>
                        
                        <div class="detail-row">
                            <!-- Full Name - EDITABLE -->
                            <div class="detail-item">
                                <label for="edit-fullname">Full Name <span class="required">*</span></label>
                                <input type="text" id="edit-fullname" name="full_name" 
                                       value="<?php echo htmlspecialchars($studentData['full_name']); ?>" 
                                       class="form-control" required>
                            </div>
                            
                            <!-- Gender - EDITABLE -->
                            <div class="detail-item">
                                <label for="edit-gender">Gender <span class="required">*</span></label>
                                <select id="edit-gender" name="gender" class="form-control" required>
                                    <option value="Male" <?php echo $studentData['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo $studentData['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                            
                            <!-- Date of Birth - EDITABLE -->
                            <div class="detail-item">
                                <label for="edit-dob">Date of Birth</label>
                                <input type="date" id="edit-dob" name="date_of_birth" 
                                       value="<?php echo !empty($studentData['date_of_birth']) ? $studentData['date_of_birth'] : ''; ?>" 
                                       class="form-control">
                            </div>
                        </div>
                        
                        <div class="detail-row">
                            <!-- Student ID - NOT EDITABLE (LOCKED) -->
                            <div class="detail-item">
                                <label>Student ID</label>
                                <p class="readonly-field readonly-locked">
                                    <?php echo htmlspecialchars($studentData['student_id']); ?>
                                    <span class="not-allowed-badge"><i class="fas fa-lock"></i> Cannot be changed</span>
                                </p>
                            </div>
                            
                            <!-- Admission Year - EDITABLE -->
                            <div class="detail-item">
                                <label for="edit-admission-year">Admission Year</label>
                                <select id="edit-admission-year" name="admission_year" class="form-control">
                                    <option value="">Select Year</option>
                                    <?php for($year = 2020; $year <= 2030; $year++): ?>
                                        <option value="<?php echo $year; ?>" <?php echo ($studentData['admission_year'] == $year) ? 'selected' : ''; ?>>
                                            <?php echo $year; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <!-- Disability Status - EDITABLE -->
                            <div class="detail-item">
                                <label for="edit-disability">Disability Status</label>
                                <select id="edit-disability" name="disability_status" class="form-control">
                                    <option value="None" <?php echo $studentData['disability_status'] == 'None' ? 'selected' : ''; ?>>None</option>
                                    <option value="Visual" <?php echo $studentData['disability_status'] == 'Visual' ? 'selected' : ''; ?>>Visual Impairment</option>
                                    <option value="Hearing" <?php echo $studentData['disability_status'] == 'Hearing' ? 'selected' : ''; ?>>Hearing Impairment</option>
                                    <option value="Physical" <?php echo $studentData['disability_status'] == 'Physical' ? 'selected' : ''; ?>>Physical Disability</option>
                                    <option value="Other" <?php echo $studentData['disability_status'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="detail-row">
                            <!-- Email - EDITABLE -->
                            <div class="detail-item">
                                <label for="edit-email">Email <span class="required">*</span></label>
                                <input type="email" id="edit-email" name="email" 
                                       value="<?php echo htmlspecialchars($studentData['email']); ?>" 
                                       class="form-control" required>
                            </div>
                            
                            <!-- Phone - EDITABLE -->
                            <div class="detail-item">
                                <label for="edit-phone">Phone</label>
                                <input type="text" id="edit-phone" name="phone" 
                                       value="<?php echo htmlspecialchars($studentData['phone'] ?? ''); ?>" 
                                       class="form-control" placeholder="+251-XXX-XXXXXXX">
                            </div>
                            
                            <!-- Current Campus - NOT EDITABLE (LOCKED) -->
                            <div class="detail-item">
                                <label>Current Campus</label>
                                <p class="readonly-field readonly-locked">
                                    <?php echo htmlspecialchars($studentData['campus']); ?> Campus
                                    <span class="not-allowed-badge"><i class="fas fa-lock"></i> Cannot be changed</span>
                                </p>
                            </div>
                        </div>
                        
                        <div class="detail-row">
                            <!-- Stream - NOT EDITABLE (LOCKED) -->
                            <div class="detail-item">
                                <label>Stream</label>
                                <p class="readonly-field readonly-locked">
                                    <?php echo $studentData['stream'] ? htmlspecialchars($studentData['stream']) . ' Stream' : 'Not Set'; ?>
                                    <span class="not-allowed-badge"><i class="fas fa-lock"></i> Cannot be changed</span>
                                </p>
                            </div>
                            
                            <!-- Empty placeholder for alignment -->
                            <div class="detail-item"></div>
                            <div class="detail-item"></div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save All Changes
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="toggleEditProfile()">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Profile Update Success Message -->
            <?php if(isset($success) && strpos($success, 'Profile updated') !== false): ?>
            <div class="alert alert-success" style="margin-top: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            <?php endif; ?>
            <?php
            break;
            
        case 'preferences':
            ?>
            <div class="panel-header">
                <h3><i class="fas fa-list-ol"></i> Department Preferences Selection</h3>
                <div class="panel-subtitle">
                    <p><i class="fas fa-info-circle"></i> Rank your department preferences from 1 (highest) to 6 (lowest)</p>
                    <p><i class="fas fa-info-circle"></i> You can select the same department in both campuses</p>
                </div>
            </div>

            <div class="preference-form">
                <form method="POST" action="">
                    <div class="form-section">
                        <h4><i class="fas fa-university"></i> Main Campus Preferences</h4>
                        <div class="preference-row">
                            <div class="form-group">
                                <label for="mainPref1">1st Preference</label>
                                <select id="mainPref1" name="mainPref1" class="form-control">
                                    <option value="">Select department</option>
                                    <?php foreach($departments as $dept): ?>
                                        <?php if($dept['campus'] == 'Main' && ($studentData['stream'] === null || !isset($dept['stream']) || $dept['stream'] == $studentData['stream'])): ?>
                                            <option value="<?php echo $dept['dept_id']; ?>" 
                                                <?php 
                                                    foreach($preferences as $pref) {
                                                        if($pref['dept_id'] == $dept['dept_id'] && $pref['preference_order'] == 1) {
                                                            echo 'selected';
                                                        }
                                                    }
                                                ?>>
                                                <?php echo htmlspecialchars($dept['dept_name']); ?> (<?php echo htmlspecialchars($dept['college']); ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="mainPref2">2nd Preference</label>
                                <select id="mainPref2" name="mainPref2" class="form-control">
                                    <option value="">Select department</option>
                                    <?php foreach($departments as $dept): ?>
                                        <?php if($dept['campus'] == 'Main' && ($studentData['stream'] === null || !isset($dept['stream']) || $dept['stream'] == $studentData['stream'])): ?>
                                            <option value="<?php echo $dept['dept_id']; ?>"
                                                <?php 
                                                    foreach($preferences as $pref) {
                                                        if($pref['dept_id'] == $dept['dept_id'] && $pref['preference_order'] == 2) {
                                                            echo 'selected';
                                                        }
                                                    }
                                                ?>>
                                                <?php echo htmlspecialchars($dept['dept_name']); ?> (<?php echo htmlspecialchars($dept['college']); ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="mainPref3">3rd Preference</label>
                                <select id="mainPref3" name="mainPref3" class="form-control">
                                    <option value="">Select department</option>
                                    <?php foreach($departments as $dept): ?>
                                        <?php if($dept['campus'] == 'Main' && ($studentData['stream'] === null || !isset($dept['stream']) || $dept['stream'] == $studentData['stream'])): ?>
                                            <option value="<?php echo $dept['dept_id']; ?>"
                                                <?php 
                                                    foreach($preferences as $pref) {
                                                        if($pref['dept_id'] == $dept['dept_id'] && $pref['preference_order'] == 3) {
                                                            echo 'selected';
                                                        }
                                                    }
                                                ?>>
                                                <?php echo htmlspecialchars($dept['dept_name']); ?> (<?php echo htmlspecialchars($dept['college']); ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4><i class="fas fa-university"></i> Durame Campus Preferences</h4>
                        <div class="preference-row">
                            <div class="form-group">
                                <label for="duramePref1">1st Preference</label>
                                <select id="duramePref1" name="duramePref1" class="form-control">
                                    <option value="">Select department</option>
                                    <?php foreach($departments as $dept): ?>
                                        <?php if($dept['campus'] == 'Durame' && ($studentData['stream'] === null || !isset($dept['stream']) || $dept['stream'] == $studentData['stream'])): ?>
                                            <option value="<?php echo $dept['dept_id']; ?>"
                                                <?php 
                                                    foreach($preferences as $pref) {
                                                        if($pref['dept_id'] == $dept['dept_id'] && $pref['preference_order'] == 4) {
                                                            echo 'selected';
                                                        }
                                                    }
                                                ?>>
                                                <?php echo htmlspecialchars($dept['dept_name']); ?> (<?php echo htmlspecialchars($dept['college']); ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="duramePref2">2nd Preference</label>
                                <select id="duramePref2" name="duramePref2" class="form-control">
                                    <option value="">Select department</option>
                                    <?php foreach($departments as $dept): ?>
                                        <?php if($dept['campus'] == 'Durame' && ($studentData['stream'] === null || !isset($dept['stream']) || $dept['stream'] == $studentData['stream'])): ?>
                                            <option value="<?php echo $dept['dept_id']; ?>"
                                                <?php 
                                                    foreach($preferences as $pref) {
                                                        if($pref['dept_id'] == $dept['dept_id'] && $pref['preference_order'] == 5) {
                                                            echo 'selected';
                                                        }
                                                    }
                                                ?>>
                                                <?php echo htmlspecialchars($dept['dept_name']); ?> (<?php echo htmlspecialchars($dept['college']); ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="duramePref3">3rd Preference</label>
                                <select id="duramePref3" name="duramePref3" class="form-control">
                                    <option value="">Select department</option>
                                    <?php foreach($departments as $dept): ?>
                                        <?php if($dept['campus'] == 'Durame' && ($studentData['stream'] === null || !isset($dept['stream']) || $dept['stream'] == $studentData['stream'])): ?>
                                            <option value="<?php echo $dept['dept_id']; ?>"
                                                <?php 
                                                    foreach($preferences as $pref) {
                                                        if($pref['dept_id'] == $dept['dept_id'] && $pref['preference_order'] == 6) {
                                                            echo 'selected';
                                                        }
                                                    }
                                                ?>>
                                                <?php echo htmlspecialchars($dept['dept_name']); ?> (<?php echo htmlspecialchars($dept['college']); ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="save_preferences" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Preferences
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>

            <?php if(!empty($preferences)): ?>
            <div class="current-preferences">
                <h4>Current Preferences</h4>
                <div class="preferences-list">
                    <?php foreach($preferences as $pref): ?>
                    <div class="preference-item">
                        <span class="pref-rank"><?php echo $pref['preference_order']; ?></span>
                        <span class="pref-dept"><?php echo htmlspecialchars($pref['dept_name']); ?></span>
                        <span class="pref-campus"><?php echo htmlspecialchars($pref['campus']); ?> Campus</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php
            break;
            
        case 'scores':
            ?>
            <div class="panel-header">
                <h3><i class="fas fa-chart-line"></i> Academic Performance Scores</h3>
            </div>

            <div class="scores-overview">
                <div class="total-score-card">
                    <div class="score-header">
                        <h4>Total Calculated Score</h4>
                        <div class="score-value"><?php echo number_format($studentData['total_score'] ?? 0, 1); ?>%</div>
                    </div>
                    <div class="score-breakdown">
                        <div class="breakdown-item">
                            <span class="breakdown-label">GPA (50%)</span>
                            <span class="breakdown-value">
                                <?php echo number_format($studentData['gpa'], 2); ?>/4.0 = 
                                <?php echo number_format(($studentData['gpa'] / 4.0) * 50, 2); ?>%
                            </span>
                        </div>
                        <div class="breakdown-item">
                            <span class="breakdown-label">Entrance Exam (20%)</span>
                            <span class="breakdown-value">
                                <?php echo $studentData['entrance_score']; ?>/600 = 
                                <?php echo number_format(($studentData['entrance_score'] / 600) * 20, 2); ?>%
                            </span>
                        </div>
                        <div class="breakdown-item">
                            <span class="breakdown-label">COC Exam (30%)</span>
                            <span class="breakdown-value">
                                <?php echo $studentData['coc_score'] ?? 0; ?>/30 = 
                                <?php echo isset($studentData['coc_score']) ? number_format(($studentData['coc_score'] / 30) * 30, 2) : '0.00'; ?>%
                            </span>
                        </div>
                        <div class="breakdown-item bonus">
                            <span class="breakdown-label">Bonus (Female/Disabled)</span>
                            <span class="breakdown-value">+<?php echo $bonus; ?>%</span>
                        </div>
                    </div>
                </div>

                <div class="score-details">
                    <div class="detail-card">
                        <div class="detail-header">
                            <i class="fas fa-graduation-cap"></i>
                            <h4>GPA Score</h4>
                        </div>
                        <div class="detail-body">
                            <div class="score-display">
                                <div class="score-circle">
                                    <span><?php echo number_format($studentData['gpa'], 2); ?></span>
                                    <small>/4.0</small>
                                </div>
                                <div class="score-text">
                                    <p>Converted to: <strong><?php echo number_format(($studentData['gpa'] / 4.0) * 50, 2); ?>%</strong></p>
                                    <p>Weight: 50% of total score</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-header">
                            <i class="fas fa-file-alt"></i>
                            <h4>Entrance Exam</h4>
                        </div>
                        <div class="detail-body">
                            <div class="score-display">
                                <div class="score-circle">
                                    <span><?php echo $studentData['entrance_score']; ?></span>
                                    <small>/600</small>
                                </div>
                                <div class="score-text">
                                    <p>Converted to: <strong><?php echo number_format(($studentData['entrance_score'] / 600) * 20, 2); ?>%</strong></p>
                                    <p>Weight: 20% of total score</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-header">
                            <i class="fas fa-stethoscope"></i>
                            <h4>COC Exam</h4>
                        </div>
                        <div class="detail-body">
                            <div class="score-display">
                                <div class="score-circle">
                                    <span><?php echo $studentData['coc_score'] ?? 0; ?></span>
                                    <small>/30</small>
                                </div>
                                <div class="score-text">
                                    <p>Converted to: <strong><?php echo isset($studentData['coc_score']) ? number_format(($studentData['coc_score'] / 30) * 30, 2) : '0.00'; ?>%</strong></p>
                                    <p>Weight: 30% of total score</p>
                                    <?php if(isset($studentData['coc_score']) && $studentData['coc_score'] > 0): ?>
                                        <p class="coc-note"><i class="fas fa-info-circle"></i> Required for Health College & Law</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            break;
            
        case 'results':
            ?>
            <div class="panel-header">
                <h3><i class="fas fa-award"></i> Department Allocation Results</h3>
                <div class="results-status">
                    <?php if($allocation): ?>
                        <span class="status-badge active">Allocated</span>
                    <?php else: ?>
                        <span class="status-badge pending">Results Pending</span>
                        <p>Allocation results will be available on: <strong>February 20, 2024</strong></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if($allocation): ?>
            <div class="allocation-result-card">
                <div class="result-header">
                    <h4>Congratulations!</h4>
                    <p>You have been allocated to:</p>
                </div>
                <div class="result-details">
                    <div class="result-item">
                        <i class="fas fa-university"></i>
                        <div>
                            <h5>Department</h5>
                            <p><?php echo htmlspecialchars($allocation['dept_name']); ?></p>
                        </div>
                    </div>
                    <div class="result-item">
                        <i class="fas fa-building"></i>
                        <div>
                            <h5>College</h5>
                            <p><?php echo htmlspecialchars($allocation['college']); ?></p>
                        </div>
                    </div>
                    <div class="result-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h5>Campus</h5>
                            <p><?php echo htmlspecialchars($allocation['allocated_campus']); ?> Campus</p>
                        </div>
                    </div>
                    <div class="result-item">
                        <i class="fas fa-calendar-alt"></i>
                        <div>
                            <h5>Allocation Date</h5>
                            <p><?php echo date('F j, Y', strtotime($allocation['allocation_date'])); ?></p>
                        </div>
                    </div>
                    <div class="result-item">
                        <i class="fas fa-tag"></i>
                        <div>
                            <h5>Status</h5>
                            <p><?php echo htmlspecialchars($allocation['status']); ?></p>
                        </div>
                    </div>
                </div>
                
                <?php if($allocation['status'] == 'Allocated'): ?>
                <div class="result-actions">
                    <form method="POST" action="" style="display: inline;">
                        <button type="submit" name="confirm_allocation" class="btn btn-success" onclick="return confirm('Are you sure you want to confirm this allocation?');">
                            <i class="fas fa-check-circle"></i> Confirm Allocation
                        </button>
                    </form>
                    <form method="POST" action="" style="display: inline;">
                        <button type="submit" name="reject_allocation" class="btn btn-danger" onclick="return confirm('Are you sure you want to reject this allocation? Please contact registrar office for assistance.');">
                            <i class="fas fa-times-circle"></i> Reject Allocation
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="results-placeholder">
                <div class="placeholder-content">
                    <i class="fas fa-clock"></i>
                    <h4>Allocation Results Coming Soon</h4>
                    <p>Your department allocation results are being processed. Please check back after the allocation date.</p>
                    <p>Allocation is based on your total score and department preferences.</p>
                </div>

                <div class="allocation-process">
                    <h4>Allocation Process</h4>
                    <ol>
                        <li>Students are sorted by final score (highest first)</li>
                        <li>Preferences are checked in ranked order (1st, 2nd, 3rd)</li>
                        <li>Department capacity is considered</li>
                        <li>Final assignment is made based on score and preference</li>
                        <li>Results are published on student portal</li>
                    </ol>
                </div>
            </div>
            <?php endif; ?>
            <?php
            break;
            
        case 'help':
            ?>
            <div class="panel-header">
                <h3><i class="fas fa-question-circle"></i> Student Portal Help</h3>
            </div>

            <div class="help-content">
                <div class="help-section">
                    <h4><i class="fas fa-list-ol"></i> How to Select Preferences</h4>
                    <ol>
                        <li>Go to "Department Preferences" tab</li>
                        <li>Select your preferred departments for Main Campus (1st, 2nd, 3rd choice)</li>
                        <li>Select your preferred departments for Durame Campus (1st, 2nd, 3rd choice)</li>
                        <li>You can select the same department in both campuses</li>
                        <li>Click "Save Preferences" to submit</li>
                    </ol>
                </div>

                <div class="help-section">
                    <h4><i class="fas fa-calculator"></i> Understanding Your Score</h4>
                    <ul>
                        <li><strong>GPA (50%):</strong> Your freshman year GPA converted to percentage</li>
                        <li><strong>Entrance Exam (20%):</strong> University entrance exam score out of 600</li>
                        <li><strong>COC (30%):</strong> Competency exam score out of 30 (required for Health/Law)</li>
                        <li><strong>Bonus (5%):</strong> Added for female or disabled students</li>
                    </ul>
                </div>

                <div class="help-section">
                    <h4><i class="fas fa-calendar-alt"></i> Important Dates</h4>
                    <div class="date-list">
                        <div class="date-item">
                            <span class="date">Feb 1-15, 2024</span>
                            <span class="event">Department Selection Period</span>
                        </div>
                        <div class="date-item">
                            <span class="date">Feb 16-19, 2024</span>
                            <span class="event">Allocation Processing</span>
                        </div>
                        <div class="date-item">
                            <span class="date">Feb 20, 2024</span>
                            <span class="event">Results Published</span>
                        </div>
                        <div class="date-item">
                            <span class="date">Feb 21-25, 2024</span>
                            <span class="event">Appeal Period</span>
                        </div>
                    </div>
                </div>

                <div class="help-section">
                    <h4><i class="fas fa-headset"></i> Need More Help?</h4>
                    <div class="contact-options">
                        <div class="contact-option">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <h5>Email Support</h5>
                                <p>dss-support@wachemo.edu.et</p>
                            </div>
                        </div>
                        <div class="contact-option">
                            <i class="fas fa-phone"></i>
                            <div>
                                <h5>Phone Support</h5>
                                <p>+251-46-XXX-XXXX (Ext. 123)</p>
                            </div>
                        </div>
                        <div class="contact-option">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <h5>Visit Office</h5>
                                <p>Registrar Office, Main Admin Building</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            break;
    }
    
    return ob_get_clean();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal - Wachemo University DSS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="mobile-responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    
    <style>
        .notification {
            position: fixed;
            top: 80px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 5px;
            color: white;
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }
        .notification.success { background: #4CAF50; }
        .notification.error { background: #f44336; }
        .notification.info { background: #2196F3; }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .btn-success {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-success:hover {
            background-color: #218838;
        }
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        
        .readonly-field {
            background-color: #f8f9fa;
            padding: 12px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
            color: #495057;
            margin-top: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .readonly-locked {
            background-color: #f1f3f5;
            border-left: 4px solid #6c757d;
        }
        
        .not-allowed-badge {
            font-size: 12px;
            color: #6c757d;
            background-color: #e9ecef;
            padding: 4px 8px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        
        .form-control:focus {
            border-color: #0066cc;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,102,204,0.1);
        }
        
        .required {
            color: #dc3545;
            margin-left: 2px;
        }
        
        .form-note {
            background-color: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            color: #0056b3;
            font-size: 14px;
            border-left: 4px solid #0066cc;
        }
        
        .form-section {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-section h4 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #28a745;
        }
        
        .student-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
        }
        
        .student-nav-btn {
            padding: 12px 24px;
            background: none;
            border: none;
            border-radius: 5px;
            color: #666;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .student-nav-btn i {
            font-size: 18px;
        }
        
        .student-nav-btn:hover {
            background-color: #f0f0f0;
            color: #0066cc;
        }
        
        .student-nav-btn.active {
            background-color: #0066cc;
            color: white;
        }
        
        .dashboard-panel {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .dashboard-panel.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .result-actions {
            margin-top: 20px;
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .status-badge.active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-badge.pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .student-nav {
                flex-direction: column;
            }
            
            .student-nav-btn {
                width: 100%;
                justify-content: center;
            }
            
            .result-actions {
                flex-direction: column;
            }
            
            .result-actions form {
                width: 100%;
            }
            
            .result-actions button {
                width: 100%;
            }
            
            .readonly-field {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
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
                    <p>Student Portal - DSS</p>
                </div>
            </div>

            <!-- Desktop Navigation -->
            <nav class="main-nav">
                <ul>
                    <li><a href="index.php" class="nav-link"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="about.php" class="nav-link"><i class="fas fa-info-circle"></i> About</a></li>
                    <li><a href="contact.php" class="nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
                    <li><a href="student-portal.php" class="nav-link active"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
                    <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin'): ?>
                        <li><a href="admin-portal.php" class="nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a></li>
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
            <li><a href="login.php" class="mobile-nav-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
            <li><a href="about.php" class="mobile-nav-link"><i class="fas fa-info-circle"></i> About</a></li>
            <li><a href="contact.php" class="mobile-nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
            <li><a href="student-portal.php" class="mobile-nav-link active"><i class="fas fa-user-graduate"></i> Student Portal</a></li>
            <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin'): ?>
                <li><a href="admin-portal.php" class="mobile-nav-link"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
            <?php endif; ?>
            <li><a href="logout.php" class="mobile-nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Student Dashboard -->
    <section class="student-dashboard">
        <div class="container">
            <?php if($error): ?>
                <div class="notification error" id="notification"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="notification success" id="notification"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="dashboard-header">
                <div class="student-profile">
                    <div class="profile-image">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="profile-info">
                        <h2>Welcome, <span id="studentName"><?php echo htmlspecialchars($studentData['full_name']); ?></span></h2>
                        <p>Student ID: <span id="studentId"><?php echo htmlspecialchars($studentData['student_id']); ?></span></p>
                        <p>College: <span id="studentCollege"><?php echo 'Freshman Program'; ?></span></p>
                    </div>
                </div>
                <div class="dashboard-status">
                    <div class="status-item">
                        <span class="status-label">Department Selection Status:</span>
                        <span class="status-value active">Open</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">Allocation Result:</span>
                        <span class="status-value <?php echo $allocation ? 'active' : 'pending'; ?>">
                            <?php echo $allocation ? 'Allocated' : 'Pending'; ?>
                        </span>
                    </div>
                    <div class="status-item">
                        <span class="status-label">Deadline:</span>
                        <span class="status-value">Feb 15, 2024</span>
                    </div>
                </div>
            </div>

            <!-- Student Navigation -->
            <div class="student-nav">
                <button class="student-nav-btn <?php echo $active_panel == 'profile' ? 'active' : ''; ?>" onclick="switchPanel('profile')">
                    <i class="fas fa-user"></i> My Profile
                </button>
                <button class="student-nav-btn <?php echo $active_panel == 'preferences' ? 'active' : ''; ?>" onclick="switchPanel('preferences')">
                    <i class="fas fa-list-ol"></i> Department Preferences
                </button>
                <button class="student-nav-btn <?php echo $active_panel == 'scores' ? 'active' : ''; ?>" onclick="switchPanel('scores')">
                    <i class="fas fa-chart-line"></i> My Scores
                </button>
                <button class="student-nav-btn <?php echo $active_panel == 'results' ? 'active' : ''; ?>" onclick="switchPanel('results')">
                    <i class="fas fa-award"></i> Allocation Results
                </button>
                <button class="student-nav-btn <?php echo $active_panel == 'help' ? 'active' : ''; ?>" onclick="switchPanel('help')">
                    <i class="fas fa-question-circle"></i> Help
                </button>
            </div>

            <!-- Dashboard Panels -->
            <div class="dashboard-panels">
                <!-- Profile Panel -->
                <div class="dashboard-panel <?php echo $active_panel == 'profile' ? 'active' : ''; ?>" id="profile-panel">
                    <?php echo getPanelContent('profile', $studentData, $departments, $preferences, $allocation, $bonus, $error, $success); ?>
                </div>

                <!-- Preferences Panel -->
                <div class="dashboard-panel <?php echo $active_panel == 'preferences' ? 'active' : ''; ?>" id="preferences-panel">
                    <?php echo getPanelContent('preferences', $studentData, $departments, $preferences, $allocation, $bonus, $error, $success); ?>
                </div>

                <!-- Scores Panel -->
                <div class="dashboard-panel <?php echo $active_panel == 'scores' ? 'active' : ''; ?>" id="scores-panel">
                    <?php echo getPanelContent('scores', $studentData, $departments, $preferences, $allocation, $bonus, $error, $success); ?>
                </div>

                <!-- Results Panel -->
                <div class="dashboard-panel <?php echo $active_panel == 'results' ? 'active' : ''; ?>" id="results-panel">
                    <?php echo getPanelContent('results', $studentData, $departments, $preferences, $allocation, $bonus, $error, $success); ?>
                </div>

                <!-- Help Panel -->
                <div class="dashboard-panel <?php echo $active_panel == 'help' ? 'active' : ''; ?>" id="help-panel">
                    <?php echo getPanelContent('help', $studentData, $departments, $preferences, $allocation, $bonus, $error, $success); ?>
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
                        <p>Student Portal - DSS</p>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Student Links</h4>
                    <ul>
                        <li><a href="javascript:void(0)" onclick="switchPanel('profile')">My Profile</a></li>
                        <li><a href="javascript:void(0)" onclick="switchPanel('preferences')">Preferences</a></li>
                        <li><a href="javascript:void(0)" onclick="switchPanel('scores')">My Scores</a></li>
                        <li><a href="javascript:void(0)" onclick="switchPanel('results')">Allocation Results</a></li>
                    </ul>
                </div>

                <div class="footer-info">
                    <h4>Portal Info</h4>
                    <p><strong>Student ID:</strong> <?php echo htmlspecialchars($studentData['student_id']); ?></p>
                    <p><strong>Status:</strong> Active</p>
                    <p><strong>Last Login:</strong> <?php echo date('F j, Y, g:i A'); ?></p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Wachemo University - Department Selection System. Student Portal.</p>
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
    
    <script>
        // Auto-hide notification after 5 seconds
        setTimeout(function() {
            var notification = document.getElementById('notification');
            if (notification) {
                notification.style.display = 'none';
            }
        }, 5000);
        
        // Function to switch panels
        function switchPanel(panelId) {
            // Update URL without page reload
            var url = new URL(window.location.href);
            url.searchParams.set('panel', panelId);
            window.history.pushState({}, '', url);
            
            // Update active button states
            var navBtns = document.querySelectorAll('.student-nav-btn');
            navBtns.forEach(function(btn) {
                btn.classList.remove('active');
            });
            
            // Find and activate the clicked button
            navBtns.forEach(function(btn) {
                if (btn.innerHTML.includes(panelId.replace('panel', '')) || 
                    (panelId === 'profile' && btn.innerHTML.includes('My Profile')) ||
                    (panelId === 'preferences' && btn.innerHTML.includes('Department Preferences')) ||
                    (panelId === 'scores' && btn.innerHTML.includes('My Scores')) ||
                    (panelId === 'results' && btn.innerHTML.includes('Allocation Results')) ||
                    (panelId === 'help' && btn.innerHTML.includes('Help'))) {
                    btn.classList.add('active');
                }
            });
            
            // Hide all panels
            var panels = document.querySelectorAll('.dashboard-panel');
            panels.forEach(function(panel) {
                panel.classList.remove('active');
            });
            
            // Show selected panel
            var activePanel = document.getElementById(panelId + '-panel');
            if (activePanel) {
                activePanel.classList.add('active');
            } else {
                // If panel not found, try loading via AJAX
                loadPanelViaAJAX(panelId);
            }
        }
        
        // Function to load panel content via AJAX
        function loadPanelViaAJAX(panelId) {
            var xhr = new XMLHttpRequest();
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);
                    var panelElement = document.getElementById(panelId + '-panel');
                    if (panelElement) {
                        panelElement.innerHTML = response.content;
                        panelElement.classList.add('active');
                    }
                }
            };
            xhr.open('GET', 'student-portal.php?ajax=1&panel=' + panelId, true);
            xhr.send();
        }
        
        // Initialize panels on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Get current panel from URL
            var urlParams = new URLSearchParams(window.location.search);
            var currentPanel = urlParams.get('panel') || 'profile';
            
            // Switch to the panel specified in URL
            switchPanel(currentPanel);
            
            // Add click event listeners to all student-nav buttons
            var navBtns = document.querySelectorAll('.student-nav-btn');
            navBtns.forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    var panelId = '';
                    var btnText = this.innerText;
                    
                    if (btnText.includes('My Profile')) panelId = 'profile';
                    else if (btnText.includes('Department Preferences')) panelId = 'preferences';
                    else if (btnText.includes('My Scores')) panelId = 'scores';
                    else if (btnText.includes('Allocation Results')) panelId = 'results';
                    else if (btnText.includes('Help')) panelId = 'help';
                    
                    switchPanel(panelId);
                });
            });
            
            // Add click event listeners to footer links
            var footerLinks = document.querySelectorAll('.footer-links a');
            footerLinks.forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    var href = this.getAttribute('href');
                    var panelId = '';
                    
                    if (href.includes('profile')) panelId = 'profile';
                    else if (href.includes('preferences')) panelId = 'preferences';
                    else if (href.includes('scores')) panelId = 'scores';
                    else if (href.includes('results')) panelId = 'results';
                    
                    switchPanel(panelId);
                });
            });
        });
        
        // Handle browser back/forward buttons
        window.addEventListener('popstate', function() {
            var urlParams = new URLSearchParams(window.location.search);
            var panel = urlParams.get('panel') || 'profile';
            switchPanel(panel);
        });
        
        // Toggle edit profile form
        function toggleEditProfile() {
            var viewDiv = document.getElementById('profile-view');
            var editDiv = document.getElementById('profile-edit');
            
            if (viewDiv && editDiv) {
                if (viewDiv.style.display === 'none' || viewDiv.style.display === '') {
                    viewDiv.style.display = 'block';
                    editDiv.style.display = 'none';
                } else {
                    viewDiv.style.display = 'none';
                    editDiv.style.display = 'block';
                }
            }
        }
        
        // Validate preferences form before submission
        document.addEventListener('submit', function(e) {
            if (e.target && e.target.querySelector('button[name="save_preferences"]')) {
                var hasSelection = false;
                var selects = e.target.querySelectorAll('select');
                
                selects.forEach(function(select) {
                    if (select.value !== '') {
                        hasSelection = true;
                    }
                });
                
                if (!hasSelection) {
                    e.preventDefault();
                    alert('Please select at least one department preference.');
                }
            }
            
            // Validate profile edit form
            if (e.target && e.target.id === 'profile-edit-form') {
                var email = document.getElementById('edit-email');
                if (email && email.value && !email.value.includes('@')) {
                    e.preventDefault();
                    alert('Please enter a valid email address.');
                }
            }
        });
    </script>
</body>
</html>