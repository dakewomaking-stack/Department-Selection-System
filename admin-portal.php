<?php
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'wachemo_dss';
$dbusername = 'root';
$dbpassword = '';

$adminId = $_SESSION['user_id'];
$adminData = $_SESSION['admin_data'] ?? [];
$stats = [];
$students = [];
$departments = [];
$colleges = [];
$error = '';
$success = '';
$editStudentData = null;
$editDeptData = null;

// Set default admin data if not set
if (empty($adminData)) {
    $adminData = [
        'full_name' => 'System Administrator',
        'role' => 'Admin'
    ];
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbusername, $dbpassword);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if tables exist, create them if not
    initializeDatabase($pdo);
    
    // Get dashboard statistics
    $stats['totalStudents'] = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $stats['totalDepartments'] = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
    $stats['preferencesSubmitted'] = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM student_preferences")->fetchColumn();
    $stats['allocatedStudents'] = $pdo->query("SELECT COUNT(*) FROM allocation_results WHERE status IN ('Allocated', 'Confirmed')")->fetchColumn();
    $stats['naturalStudents'] = $pdo->query("SELECT COUNT(*) FROM students WHERE stream = 'Natural'")->fetchColumn();
    $stats['socialStudents'] = $pdo->query("SELECT COUNT(*) FROM students WHERE stream = 'Social'")->fetchColumn();
    
    // Get students with pagination and search
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $searchCondition = "";
    $searchParams = [];
    
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $searchTerm = "%" . $_GET['search'] . "%";
        $searchCondition = " WHERE (s.student_id LIKE ? OR s.full_name LIKE ? OR d.dept_name LIKE ? OR s.stream LIKE ?) ";
        $searchParams = array_fill(0, 4, $searchTerm);
    }
    
    if (isset($_GET['campus']) && !empty($_GET['campus'])) {
        if ($searchCondition === "") {
            $searchCondition = " WHERE s.campus = ? ";
            $searchParams = [$_GET['campus']];
        } else {
            $searchCondition .= " AND s.campus = ? ";
            $searchParams[] = $_GET['campus'];
        }
    }
    
    if (isset($_GET['stream']) && !empty($_GET['stream'])) {
        if ($searchCondition === "") {
            $searchCondition = " WHERE s.stream = ? ";
            $searchParams = [$_GET['stream']];
        } else {
            $searchCondition .= " AND s.stream = ? ";
            $searchParams[] = $_GET['stream'];
        }
    }
    
    $studentsQuery = "SELECT s.*, ar.dept_id, d.dept_name, ar.allocated_campus 
                      FROM students s 
                      LEFT JOIN allocation_results ar ON s.student_id = ar.student_id AND ar.status IN ('Allocated', 'Confirmed')
                      LEFT JOIN departments d ON ar.dept_id = d.dept_id 
                      $searchCondition
                      ORDER BY s.student_id 
                      LIMIT $limit OFFSET $offset";
    
    $stmt = $pdo->prepare($studentsQuery);
    $stmt->execute($searchParams);
    $students = $stmt->fetchAll();
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) FROM students s $searchCondition";
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($searchParams);
    $totalStudentsCount = $countStmt->fetchColumn();
    $totalPages = ceil($totalStudentsCount / $limit);
    
    // Get departments with stream information
    $departments = $pdo->query("SELECT * FROM departments ORDER BY campus, stream, college, dept_name")->fetchAll();
    
    // Get unique colleges
    $colleges = $pdo->query("SELECT DISTINCT college, campus, stream FROM departments ORDER BY campus, college")->fetchAll();
    
    // Handle student addition
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
        $studentId = $_POST['student_id'] ?? '';
        $fullName = $_POST['full_name'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $stream = $_POST['stream'] ?? '';
        $disabilityStatus = $_POST['disability_status'] ?? 'None';
        $campus = $_POST['campus'] ?? 'Main';
        $admissionYear = $_POST['admission_year'] ?? date('Y');
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $dateOfBirth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        
        // Check if student already exists
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_id = ?");
        $checkStmt->execute([$studentId]);
        
        if ($checkStmt->fetchColumn() > 0) {
            $error = "Student with ID $studentId already exists!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO students (student_id, full_name, gender, stream, disability_status, campus, admission_year, email, phone, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$studentId, $fullName, $gender, $stream, $disabilityStatus, $campus, $admissionYear, $email, $phone, $dateOfBirth]);
            
            // Set initial password (student ID)
            $hashedPassword = password_hash($studentId, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE students SET password_hash = ? WHERE student_id = ?")->execute([$hashedPassword, $studentId]);
            
            $success = "Student added successfully! Initial password set to student ID.";
            
            // Refresh students list
            $stmt = $pdo->prepare($studentsQuery);
            $stmt->execute($searchParams);
            $students = $stmt->fetchAll();
            $stats['totalStudents'] = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
        }
    }
    
    // Handle student editing - Fetch data for editing
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit_student'])) {
        $studentId = $_GET['edit_student'];
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);
        $editStudentData = $stmt->fetch();
    }
    
    // Handle student update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
        $studentId = $_POST['student_id'] ?? '';
        $fullName = $_POST['full_name'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $stream = $_POST['stream'] ?? '';
        $disabilityStatus = $_POST['disability_status'] ?? 'None';
        $campus = $_POST['campus'] ?? 'Main';
        $admissionYear = $_POST['admission_year'] ?? date('Y');
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $dateOfBirth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
        $gpa = !empty($_POST['gpa']) ? $_POST['gpa'] : null;
        $entranceScore = !empty($_POST['entrance_score']) ? $_POST['entrance_score'] : null;
        $cocScore = !empty($_POST['coc_score']) ? $_POST['coc_score'] : null;
        
        $stmt = $pdo->prepare("UPDATE students SET full_name = ?, gender = ?, stream = ?, disability_status = ?, campus = ?, admission_year = ?, email = ?, phone = ?, date_of_birth = ?, gpa = ?, entrance_score = ?, coc_score = ? WHERE student_id = ?");
        $stmt->execute([$fullName, $gender, $stream, $disabilityStatus, $campus, $admissionYear, $email, $phone, $dateOfBirth, $gpa, $entranceScore, $cocScore, $studentId]);
        
        // Recalculate total score
        $updateScoreStmt = $pdo->prepare("
            UPDATE students 
            SET total_score = ROUND(
                COALESCE((gpa / 4.0) * 50, 0) +
                COALESCE((entrance_score / 600) * 20, 0) +
                COALESCE((coc_score / 30) * 30, 0) +
                CASE WHEN gender = 'Female' THEN 5 ELSE 0 END +
                CASE WHEN disability_status != 'None' THEN 5 ELSE 0 END,
            2)
            WHERE student_id = ?
        ");
        $updateScoreStmt->execute([$studentId]);
        
        $success = "Student updated successfully! Score recalculated.";
        $editStudentData = null;
        
        // Refresh students list
        $stmt = $pdo->prepare($studentsQuery);
        $stmt->execute($searchParams);
        $students = $stmt->fetchAll();
    }
    
    // Handle student deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
        $studentId = $_POST['student_id'] ?? '';
        
        $pdo->beginTransaction();
        
        try {
            // Delete from related tables first
            $pdo->prepare("DELETE FROM student_college_preferences WHERE student_id = ?")->execute([$studentId]);
            $pdo->prepare("DELETE FROM student_preferences WHERE student_id = ?")->execute([$studentId]);
            $pdo->prepare("DELETE FROM allocation_results WHERE student_id = ?")->execute([$studentId]);
            
            // Delete student
            $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
            $stmt->execute([$studentId]);
            
            $pdo->commit();
            $success = "Student deleted successfully!";
            
            // Refresh students list
            $stmt = $pdo->prepare($studentsQuery);
            $stmt->execute($searchParams);
            $students = $stmt->fetchAll();
            $stats['totalStudents'] = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to delete student: " . $e->getMessage();
        }
    }
    
    // Handle department addition
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_department'])) {
        $deptName = $_POST['dept_name'] ?? '';
        $college = $_POST['dept_college'] ?? '';
        $campus = $_POST['dept_campus'] ?? 'Main';
        $stream = $_POST['dept_stream'] ?? '';
        $capacity = intval($_POST['dept_capacity'] ?? 100);
        $requiresCoc = isset($_POST['requires_coc']) ? 1 : 0;
        $description = $_POST['dept_description'] ?? '';
        
        // Validate stream for Medicine/Health/Law departments
        if ($requiresCoc == 1 && $stream != 'Natural') {
            $error = "Medicine, Health Sciences, and Law departments must be in Natural stream!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO departments (dept_name, college, campus, stream, capacity, requires_coc, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$deptName, $college, $campus, $stream, $capacity, $requiresCoc, $description]);
            
            $success = "Department added successfully!";
            $departments = $pdo->query("SELECT * FROM departments ORDER BY campus, stream, college, dept_name")->fetchAll();
            $stats['totalDepartments'] = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
        }
    }
    
    // Handle department editing - Fetch data for editing
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit_department'])) {
        $deptId = $_GET['edit_department'];
        $stmt = $pdo->prepare("SELECT * FROM departments WHERE dept_id = ?");
        $stmt->execute([$deptId]);
        $editDeptData = $stmt->fetch();
    }
    
    // Handle department update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_department'])) {
        $deptId = $_POST['dept_id'] ?? '';
        $deptName = $_POST['dept_name'] ?? '';
        $college = $_POST['dept_college'] ?? '';
        $campus = $_POST['dept_campus'] ?? 'Main';
        $stream = $_POST['dept_stream'] ?? '';
        $capacity = intval($_POST['dept_capacity'] ?? 100);
        $requiresCoc = isset($_POST['requires_coc']) ? 1 : 0;
        $description = $_POST['dept_description'] ?? '';
        
        // Validate stream for Medicine/Health/Law departments
        if ($requiresCoc == 1 && $stream != 'Natural') {
            $error = "Medicine, Health Sciences, and Law departments must be in Natural stream!";
        } else {
            $stmt = $pdo->prepare("UPDATE departments SET dept_name = ?, college = ?, campus = ?, stream = ?, capacity = ?, requires_coc = ?, description = ? WHERE dept_id = ?");
            $stmt->execute([$deptName, $college, $campus, $stream, $capacity, $requiresCoc, $description, $deptId]);
            
            $success = "Department updated successfully!";
            $editDeptData = null;
            
            // Refresh departments list
            $departments = $pdo->query("SELECT * FROM departments ORDER BY campus, stream, college, dept_name")->fetchAll();
        }
    }
    
    // Handle department deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_department'])) {
        $deptId = $_POST['dept_id'] ?? '';
        
        // Check if department has allocated students
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM allocation_results WHERE dept_id = ?");
        $checkStmt->execute([$deptId]);
        
        if ($checkStmt->fetchColumn() > 0) {
            $error = "Cannot delete department with allocated students!";
        } else {
            // Check if department is in student preferences
            $checkPrefStmt = $pdo->prepare("SELECT COUNT(*) FROM student_preferences WHERE dept_id = ?");
            $checkPrefStmt->execute([$deptId]);
            
            if ($checkPrefStmt->fetchColumn() > 0) {
                $error = "Cannot delete department that is in student preferences! Remove from preferences first.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM departments WHERE dept_id = ?");
                $stmt->execute([$deptId]);
                
                $success = "Department deleted successfully!";
                $departments = $pdo->query("SELECT * FROM departments ORDER BY campus, stream, college, dept_name")->fetchAll();
                $stats['totalDepartments'] = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
            }
        }
    }
    
    // Handle manual department allocation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['allocate_department'])) {
        $studentId = $_POST['student_id'] ?? '';
        $deptId = $_POST['dept_id'] ?? '';
        
        // Get student and department info
        $studentStmt = $pdo->prepare("SELECT stream, campus FROM students WHERE student_id = ?");
        $studentStmt->execute([$studentId]);
        $student = $studentStmt->fetch();
        
        $deptStmt = $pdo->prepare("SELECT stream, campus, capacity, current_filled FROM departments WHERE dept_id = ?");
        $deptStmt->execute([$deptId]);
        $department = $deptStmt->fetch();
        
        if (!$student || !$department) {
            $error = "Student or department not found!";
        } elseif ($student['stream'] != $department['stream']) {
            $error = "Cannot allocate! Student stream (" . $student['stream'] . ") doesn't match department stream (" . $department['stream'] . ")";
        } elseif ($department['current_filled'] >= $department['capacity']) {
            $error = "Department capacity full! Available seats: " . ($department['capacity'] - $department['current_filled']);
        } else {
            // Check if student already has an allocation
            $checkStmt = $pdo->prepare("SELECT * FROM allocation_results WHERE student_id = ?");
            $checkStmt->execute([$studentId]);
            
            if ($checkStmt->fetch()) {
                // Update existing allocation
                $stmt = $pdo->prepare("UPDATE allocation_results SET dept_id = ?, allocated_campus = ? WHERE student_id = ?");
                $stmt->execute([$deptId, $department['campus'], $studentId]);
            } else {
                // Create new allocation
                $stmt = $pdo->prepare("INSERT INTO allocation_results (student_id, dept_id, allocated_campus, status) VALUES (?, ?, ?, 'Allocated')");
                $stmt->execute([$studentId, $deptId, $department['campus']]);
            }
            
            // Update department filled count
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM allocation_results WHERE dept_id = ?");
            $countStmt->execute([$deptId]);
            $filledCount = $countStmt->fetchColumn();
            
            $updateStmt = $pdo->prepare("UPDATE departments SET current_filled = ? WHERE dept_id = ?");
            $updateStmt->execute([$filledCount, $deptId]);
            
            $success = "Department allocated successfully!";
            
            // Refresh data
            $stmt = $pdo->prepare($studentsQuery);
            $stmt->execute($searchParams);
            $students = $stmt->fetchAll();
        }
    }
    
    // Handle CSV upload
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] != 4) {
        $uploadType = $_POST['upload_type'] ?? '';
        $file = $_FILES['csv_file'];
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            $tmpName = $file['tmp_name'];
            $handle = fopen($tmpName, 'r');
            
            if ($handle !== false) {
                // Skip header
                fgetcsv($handle);
                
                $pdo->beginTransaction();
                $successCount = 0;
                $errorCount = 0;
                $errors = [];
                
                while (($data = fgetcsv($handle)) !== false) {
                    if (count($data) >= 2) {
                        $studentId = trim($data[0]);
                        $value = trim($data[1]);
                        
                        // Check if student exists
                        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_id = ?");
                        $checkStmt->execute([$studentId]);
                        
                        if ($checkStmt->fetchColumn() == 0) {
                            $errorCount++;
                            $errors[] = "Student $studentId not found";
                            continue;
                        }
                        
                        if ($uploadType === 'gpa' && $value !== '') {
                            $gpa = floatval($value);
                            if ($gpa >= 0 && $gpa <= 4.0) {
                                $stmt = $pdo->prepare("UPDATE students SET gpa = ? WHERE student_id = ?");
                                $stmt->execute([$gpa, $studentId]);
                                $successCount++;
                            } else {
                                $errorCount++;
                                $errors[] = "Invalid GPA for $studentId: $value";
                            }
                        } elseif ($uploadType === 'entrance' && $value !== '') {
                            $score = intval($value);
                            if ($score >= 0 && $score <= 600) {
                                $stmt = $pdo->prepare("UPDATE students SET entrance_score = ? WHERE student_id = ?");
                                $stmt->execute([$score, $studentId]);
                                $successCount++;
                            } else {
                                $errorCount++;
                                $errors[] = "Invalid entrance score for $studentId: $value";
                            }
                        } elseif ($uploadType === 'coc' && $value !== '') {
                            $score = intval($value);
                            if ($score >= 0 && $score <= 30) {
                                $stmt = $pdo->prepare("UPDATE students SET coc_score = ? WHERE student_id = ?");
                                $stmt->execute([$score, $studentId]);
                                $successCount++;
                            } else {
                                $errorCount++;
                                $errors[] = "Invalid COC score for $studentId: $value";
                            }
                        }
                    }
                }
                
                // Recalculate all scores
                $updateStmt = $pdo->prepare("
                    UPDATE students 
                    SET total_score = ROUND(
                        COALESCE((gpa / 4.0) * 50, 0) +
                        COALESCE((entrance_score / 600) * 20, 0) +
                        COALESCE((coc_score / 30) * 30, 0) +
                        CASE WHEN gender = 'Female' THEN 5 ELSE 0 END +
                        CASE WHEN disability_status != 'None' THEN 5 ELSE 0 END,
                    2)
                ");
                $updateStmt->execute();
                
                $pdo->commit();
                fclose($handle);
                
                if ($errorCount > 0) {
                    $error = "Upload completed with $errorCount errors. " . implode(', ', array_slice($errors, 0, 5));
                    if (count($errors) > 5) {
                        $error .= "... and " . (count($errors) - 5) . " more errors";
                    }
                    if ($successCount > 0) {
                        $error .= ". $successCount records updated successfully.";
                    }
                } else {
                    $success = "Upload successful! $successCount records updated.";
                }
                
                // Refresh students list
                $stmt = $pdo->prepare($studentsQuery);
                $stmt->execute($searchParams);
                $students = $stmt->fetchAll();
            } else {
                $error = "Failed to read CSV file";
            }
        } else {
            $error = "File upload failed with error code: " . $file['error'];
        }
    }
    
    // Handle allocation process
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_allocation'])) {
        // Use the stored procedure for allocation
        try {
            $pdo->exec("CALL RunAllocationWithStream()");
            $success = "Allocation completed successfully using stream-based algorithm!";
            
            // Refresh data
            $stats['allocatedStudents'] = $pdo->query("SELECT COUNT(*) FROM allocation_results WHERE status IN ('Allocated', 'Confirmed')")->fetchColumn();
            $stmt = $pdo->prepare($studentsQuery);
            $stmt->execute($searchParams);
            $students = $stmt->fetchAll();
            $departments = $pdo->query("SELECT * FROM departments ORDER BY campus, stream, college, dept_name")->fetchAll();
        } catch (Exception $e) {
            $error = "Allocation failed: " . $e->getMessage();
        }
    }
    
    // Handle recalculate all scores
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recalculate_scores'])) {
        try {
            $pdo->exec("CALL CalculateStudentScores()");
            $success = "All student scores recalculated successfully!";
            
            // Refresh students list
            $stmt = $pdo->prepare($studentsQuery);
            $stmt->execute($searchParams);
            $students = $stmt->fetchAll();
        } catch (Exception $e) {
            $error = "Score recalculation failed: " . $e->getMessage();
        }
    }
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

function initializeDatabase($pdo) {
    // Check if students table has stream column
    $checkStmt = $pdo->query("SHOW COLUMNS FROM students LIKE 'stream'");
    if (!$checkStmt->fetch()) {
        // Add stream column if not exists
        $pdo->exec("ALTER TABLE students ADD COLUMN stream ENUM('Natural', 'Social') NOT NULL AFTER campus");
    }
    
    // Check if departments table has stream column
    $checkStmt = $pdo->query("SHOW COLUMNS FROM departments LIKE 'stream'");
    if (!$checkStmt->fetch()) {
        // Add stream column if not exists
        $pdo->exec("ALTER TABLE departments ADD COLUMN stream ENUM('Natural', 'Social') NOT NULL AFTER campus");
    }
    
    // Create student_college_preferences table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS student_college_preferences (
            pref_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(20),
            college VARCHAR(100),
            campus VARCHAR(50),
            preference_order INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
            UNIQUE KEY unique_student_preference (student_id, preference_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    // Create audit_log table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_log (
            log_id INT AUTO_INCREMENT PRIMARY KEY,
            table_name VARCHAR(50),
            record_id VARCHAR(50),
            action VARCHAR(20),
            old_data JSON,
            new_data JSON,
            changed_by VARCHAR(50),
            changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - Wachemo University DSS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="mobile-responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    
    <style>
        /* Additional styles for admin portal */
        .dashboard-panel {
            display: none;
            animation: fadeIn 0.5s ease;
        }
        
        .dashboard-panel.active {
            display: block;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: var(--radius-large);
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px var(--shadow-dark);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--secondary-yellow);
        }
        
        .modal-header h3 {
            color: var(--primary-green);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--accent-red);
            cursor: pointer;
            transition: var(--transition-medium);
        }
        
        .modal-close:hover {
            transform: rotate(90deg);
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }
        
        .notification {
            position: fixed;
            top: 80px;
            right: 20px;
            padding: 15px 25px;
            border-radius: var(--radius-medium);
            color: white;
            z-index: 1000;
            animation: slideIn 0.3s ease;
            box-shadow: 0 5px 15px var(--shadow-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .notification.success { 
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
        }
        
        .notification.error { 
            background: linear-gradient(135deg, var(--accent-red), #c0392b);
        }
        
        .notification.info { 
            background: linear-gradient(135deg, var(--primary-green), #2980b9);
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        .delete-confirm {
            text-align: center;
            padding: 20px;
        }
        
        .delete-confirm i {
            font-size: 48px;
            color: var(--accent-red);
            margin-bottom: 15px;
        }
        
        .delete-confirm h3 {
            color: var(--dark-green);
            margin-bottom: 10px;
        }
        
        .text-danger {
            color: var(--accent-red);
            margin: 10px 0;
        }
        
        .delete-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 25px;
        }
        
        .overview-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }
        
        @media (max-width: 991px) {
            .overview-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .overview-card {
            background: var(--light-text);
            border-radius: var(--radius-large);
            overflow: hidden;
            box-shadow: 0 5px 15px var(--shadow-light);
            transition: all var(--transition-medium);
        }
        
        .overview-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
        }
        
        .card-header {
            background: var(--gradient-primary);
            color: white;
            padding: 20px;
        }
        
        .card-header h4 {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            color: white;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--secondary-yellow);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        
        .timeline-item:last-child {
            margin-bottom: 0;
        }
        
        .timeline-status {
            position: absolute;
            left: -30px;
            top: 0;
            width: 20px;
            height: 20px;
            border-radius: var(--radius-circle);
            border: 3px solid white;
            z-index: 2;
        }
        
        .timeline-status.active {
            background: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(114, 167, 204, 0.3);
        }
        
        .timeline-status.upcoming {
            background: var(--gray-dark);
            box-shadow: 0 0 0 3px rgba(108, 117, 125, 0.3);
        }
        
        .timeline-content h5 {
            color: var(--dark-green);
            margin-bottom: 5px;
        }
        
        .status-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            margin-top: 5px;
        }
        
        .status-badge.active {
            background: #d5f4e6;
            color: var(--primary-green);
        }
        
        .status-badge.upcoming {
            background: var(--gray-light);
            color: var(--gray-dark);
        }
        
        .distribution-chart {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .chart-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .chart-label {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .chart-color {
            width: 15px;
            height: 15px;
            border-radius: 3px;
        }
        
        .chart-bar {
            background: var(--gray-light);
            border-radius: 10px;
            overflow: hidden;
            position: relative;
            height: 25px;
        }
        
        .bar-fill {
            height: 100%;
            transition: width 0.5s ease;
        }
        
        .bar-value {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--dark-green);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .alerts-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .alert-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 15px;
            border-radius: var(--radius-medium);
        }
        
        .alert-item.warning {
            background: #fff4e6;
            border-left: 4px solid var(--secondary-yellow);
        }
        
        .alert-item.info {
            background: var(--light-green);
            border-left: 4px solid var(--primary-green);
        }
        
        .alert-item.success {
            background: #e8f6ef;
            border-left: 4px solid #27ae60;
        }
        
        .alert-item i {
            font-size: 1.2rem;
            margin-top: 3px;
        }
        
        .alert-item.warning i {
            color: var(--secondary-yellow);
        }
        
        .alert-item.info i {
            color: var(--primary-green);
        }
        
        .alert-item.success i {
            color: #27ae60;
        }
        
        .alert-content h5 {
            margin-bottom: 5px;
            color: var(--dark-green);
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        @media (max-width: 575px) {
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
        
        .quick-action-btn {
            background: var(--light-green);
            border: 2px dashed var(--border-color);
            border-radius: var(--radius-medium);
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-medium);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }
        
        .quick-action-btn:hover {
            background: var(--light-text);
            border-color: var(--primary-green);
            transform: translateY(-3px);
        }
        
        .quick-action-btn i {
            font-size: 1.5rem;
            color: var(--primary-green);
        }
        
        .quick-action-btn span {
            color: var(--dark-green);
            font-weight: 500;
        }
        
        .departments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .department-card {
            background: var(--light-text);
            border-radius: var(--radius-large);
            overflow: hidden;
            box-shadow: 0 5px 15px var(--shadow-light);
            border: 2px solid var(--border-color);
            transition: all var(--transition-medium);
        }
        
        .department-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
            border-color: var(--secondary-yellow);
        }
        
        .dept-header {
            background: var(--gradient-primary);
            color: white;
            padding: 20px;
        }
        
        .dept-header h4 {
            margin-bottom: 10px;
            font-size: 1.2rem;
            color: white;
        }
        
        .campus-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            background: rgba(255,255,255,0.2);
        }
        
        .dept-body {
            padding: 20px;
        }
        
        .dept-info p {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .dept-info i {
            color: var(--primary-green);
            width: 20px;
        }
        
        .dept-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .upload-sections {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .upload-card {
            background: var(--light-text);
            border-radius: var(--radius-large);
            overflow: hidden;
            border: 2px dashed var(--border-color);
            transition: all var(--transition-medium);
        }
        
        .upload-card:hover {
            border-color: var(--primary-green);
        }
        
        .upload-header {
            background: var(--light-green);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .upload-header i {
            font-size: 1.5rem;
            color: var(--primary-green);
        }
        
        .upload-header h4 {
            color: var(--dark-green);
            margin: 0;
        }
        
        .upload-body {
            padding: 20px;
        }
        
        .file-upload {
            margin: 15px 0;
        }
        
        .file-upload input[type="file"] {
            display: none;
        }
        
        .upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 25px;
            background: var(--gradient-primary);
            color: white;
            border-radius: var(--radius-medium);
            cursor: pointer;
            transition: all var(--transition-medium);
        }
        
        .upload-btn:hover {
            background: linear-gradient(135deg, #72A7CC, var(--primary-green));
        }
        
        .upload-template {
            margin-top: 10px;
        }
        
        .template-link {
            color: var(--primary-green);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .template-link:hover {
            text-decoration: underline;
        }
        
        .upload-actions {
            text-align: center;
            margin: 30px 0;
        }
        
        .upload-instructions {
            background: var(--light-green);
            padding: 25px;
            border-radius: var(--radius-large);
            border-left: 4px solid var(--secondary-yellow);
        }
        
        .upload-instructions h4 {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--primary-green);
            margin-bottom: 15px;
        }
        
        .upload-instructions ol {
            padding-left: 20px;
            margin-bottom: 20px;
        }
        
        .upload-instructions li {
            margin-bottom: 10px;
            line-height: 1.5;
        }
        
        .warning-box {
            display: flex;
            gap: 15px;
            padding: 15px;
            background: #fff4e6;
            border-radius: var(--radius-medium);
            border-left: 4px solid var(--secondary-yellow);
        }
        
        .warning-box i {
            color: var(--secondary-yellow);
            font-size: 1.2rem;
            margin-top: 3px;
        }
        
        .warning-box p {
            margin: 0;
            line-height: 1.5;
        }
        
        .allocation-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .step-card {
            background: var(--light-text);
            border-radius: var(--radius-large);
            overflow: hidden;
            box-shadow: 0 5px 15px var(--shadow-light);
            border: 2px solid var(--border-color);
            transition: all var(--transition-medium);
        }
        
        .step-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px var(--shadow-medium);
        }
        
        .step-header {
            background: var(--light-green);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            border-radius: var(--radius-circle);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .step-header h4 {
            color: var(--dark-green);
            margin: 0;
            font-size: 1.1rem;
        }
        
        .step-body {
            padding: 20px;
        }
        
        .step-body p {
            margin-bottom: 15px;
            color: var(--gray-dark);
            line-height: 1.5;
        }
        
        .step-status {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            padding: 10px;
            border-radius: var(--radius-medium);
            background: var(--light-green);
        }
        
        .step-status.verified {
            background: #d5f4e6;
            color: var(--primary-green);
        }
        
        .step-status.pending {
            background: #fff4e6;
            color: var(--secondary-yellow);
        }
        
        .step-status i {
            font-size: 1.2rem;
        }
        
        .step-status span {
            font-weight: 500;
        }
        
        .allocation-controls {
            text-align: center;
            margin: 30px 0;
            padding: 30px;
            background: var(--light-green);
            border-radius: var(--radius-large);
            border: 2px dashed var(--border-color);
        }
        
        .control-note {
            margin-top: 15px;
            color: var(--gray-dark);
            font-size: 0.9rem;
        }
        
        .allocate-btn {
            background: var(--gradient-secondary);
            color: var(--primary-green);
        }
        
        .allocate-btn:hover {
            background: linear-gradient(135deg, #FDD810, var(--secondary-yellow));
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark-green);
            font-weight: 500;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-medium);
            font-size: 1rem;
            font-family: var(--font-body);
            transition: border-color var(--transition-medium);
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--secondary-yellow);
            box-shadow: 0 0 0 3px rgba(253, 216, 16, 0.2);
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        small {
            display: block;
            margin-top: 5px;
            color: var(--gray-dark);
            font-size: 0.85rem;
        }
        
        /* Stream-specific styles */
        .stream-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-left: 5px;
        }
        
        .stream-badge.natural {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        .stream-badge.social {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }
        
        .stream-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stream-stat-card {
            background: white;
            padding: 15px;
            border-radius: var(--radius-medium);
            text-align: center;
            border: 2px solid var(--border-color);
        }
        
        .stream-stat-card.natural {
            border-color: #1565c0;
        }
        
        .stream-stat-card.social {
            border-color: #7b1fa2;
        }
        
        .stream-stat-card h4 {
            margin-bottom: 10px;
            font-size: 1.1rem;
        }
        
        .stream-stat-card .count {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stream-stat-card.natural .count {
            color: #1565c0;
        }
        
        .stream-stat-card.social .count {
            color: #7b1fa2;
        }
        
        .panel-tools {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-dark);
        }
        
        .search-box input {
            padding-left: 40px;
        }
        
        .filter-options {
            display: flex;
            gap: 10px;
        }
        
        .filter-select {
            min-width: 150px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .data-table th {
            background: var(--light-green);
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark-green);
            border-bottom: 2px solid var(--border-color);
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }
        
        .data-table tr:hover {
            background: var(--light-green);
        }
        
        .action-btn {
            padding: 5px 10px;
            border: none;
            border-radius: var(--radius-small);
            cursor: pointer;
            transition: all var(--transition-fast);
            font-size: 0.9rem;
            margin: 0 2px;
        }
        
        .view-btn {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .edit-btn {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .delete-btn {
            background: #ffebee;
            color: #c62828;
        }
        
        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-top: 1px solid var(--border-color);
        }
        
        .pagination {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .pagination-btn {
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-small);
            background: white;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .pagination-btn:hover:not(.disabled) {
            background: var(--light-green);
            border-color: var(--primary-green);
        }
        
        .pagination-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .page-number {
            font-weight: 500;
            color: var(--dark-green);
        }
        
        .table-info {
            color: var(--gray-dark);
            font-size: 0.9rem;
        }
        
        .recalculate-btn {
            margin-left: 10px;
            background: var(--secondary-yellow);
            color: var(--dark-green);
            border: none;
            padding: 8px 15px;
            border-radius: var(--radius-medium);
            cursor: pointer;
            transition: all var(--transition-medium);
        }
        
        .recalculate-btn:hover {
            background: #FDD810;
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
                    <p>Admin Portal - DSS</p>
                </div>
            </div>

            <!-- Desktop Navigation -->
            <nav class="main-nav">
                <ul>
                    <li><a href="index.php" class="nav-link"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="admin-portal.php" class="nav-link active"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
                    <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars($adminData['full_name']); ?>)</a></li>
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
            <li><a href="admin-portal.php" class="mobile-nav-link active"><i class="fas fa-user-shield"></i> Admin Portal</a></li>
            <li><a href="logout.php" class="mobile-nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Admin Dashboard -->
    <section class="admin-dashboard">
        <div class="container">
            <?php if($error): ?>
                <div class="notification error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="notification success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="dashboard-header">
                <div class="admin-profile">
                    <div class="profile-image">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="profile-info">
                        <h2>Administrator Dashboard</h2>
                        <p>Welcome, <span id="adminName"><?php echo htmlspecialchars($adminData['full_name']); ?></span></p>
                        <p>Role: <span id="adminRole"><?php echo htmlspecialchars($adminData['role']); ?></span></p>
                    </div>
                </div>
                <div class="dashboard-stats">
                    <div class="stat-card-small">
                        <div class="stat-icon-small">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['totalStudents']; ?></h3>
                            <p>Total Students</p>
                        </div>
                    </div>
                    <div class="stat-card-small">
                        <div class="stat-icon-small">
                            <i class="fas fa-university"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['totalDepartments']; ?></h3>
                            <p>Departments</p>
                        </div>
                    </div>
                    <div class="stat-card-small">
                        <div class="stat-icon-small">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['preferencesSubmitted']; ?></h3>
                            <p>Preferences Submitted</p>
                        </div>
                    </div>
                    <div class="stat-card-small">
                        <div class="stat-icon-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['allocatedStudents']; ?></h3>
                            <p>Allocated Students</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin Navigation -->
            <div class="admin-nav">
                <button class="admin-nav-btn active" data-panel="overview"><i class="fas fa-chart-bar"></i> Overview</button>
                <button class="admin-nav-btn" data-panel="students"><i class="fas fa-users"></i> Student Management</button>
                <button class="admin-nav-btn" data-panel="departments"><i class="fas fa-university"></i> Department Management</button>
                <button class="admin-nav-btn" data-panel="upload"><i class="fas fa-upload"></i> Data Upload</button>
                <button class="admin-nav-btn" data-panel="allocation"><i class="fas fa-cogs"></i> Allocation Process</button>
            </div>

            <!-- Dashboard Panels -->
            <div class="dashboard-panels">
                <!-- Overview Panel -->
                <div class="dashboard-panel active" id="overview-panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-chart-bar"></i> System Overview</h3>
                        <div class="panel-actions">
                            <a href="admin-portal.php" class="btn btn-small btn-primary"><i class="fas fa-sync-alt"></i> Refresh</a>
                            <form method="POST" action="" style="display: inline;">
                                <button type="submit" name="recalculate_scores" class="btn btn-small recalculate-btn" onclick="return confirm('Recalculate all student scores?')">
                                    <i class="fas fa-calculator"></i> Recalculate Scores
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="overview-grid">
                        <div class="overview-card">
                            <div class="card-header">
                                <h4><i class="fas fa-calendar-alt"></i> Academic Timeline</h4>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-status active"></div>
                                        <div class="timeline-content">
                                            <h5>College Selection Period (1st Semester)</h5>
                                            <p>Sep 1 - Sep 30, 2024</p>
                                            <span class="status-badge active">In Progress</span>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-status upcoming"></div>
                                        <div class="timeline-content">
                                            <h5>Department Selection Period (2nd Semester)</h5>
                                            <p>Feb 1 - Feb 15, 2025</p>
                                            <span class="status-badge upcoming">Upcoming</span>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-status upcoming"></div>
                                        <div class="timeline-content">
                                            <h5>Allocation Processing</h5>
                                            <p>Feb 16 - Feb 19, 2025</p>
                                            <span class="status-badge upcoming">Upcoming</span>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-status upcoming"></div>
                                        <div class="timeline-content">
                                            <h5>Results Publication</h5>
                                            <p>Feb 20, 2025</p>
                                            <span class="status-badge upcoming">Upcoming</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overview-card">
                            <div class="card-header">
                                <h4><i class="fas fa-chart-pie"></i> Stream Distribution</h4>
                            </div>
                            <div class="card-body">
                                <div class="stream-stats">
                                    <div class="stream-stat-card natural">
                                        <h4>Natural Stream</h4>
                                        <div class="count"><?php echo $stats['naturalStudents']; ?></div>
                                        <p>Students</p>
                                    </div>
                                    <div class="stream-stat-card social">
                                        <h4>Social Stream</h4>
                                        <div class="count"><?php echo $stats['socialStudents']; ?></div>
                                        <p>Students</p>
                                    </div>
                                </div>
                                
                                <?php
                                $mainNatural = 0;
                                $mainSocial = 0;
                                $durameNatural = 0;
                                $durameSocial = 0;
                                
                                foreach ($students as $student) {
                                    if ($student['campus'] == 'Main') {
                                        if ($student['stream'] == 'Natural') $mainNatural++;
                                        else $mainSocial++;
                                    } else {
                                        if ($student['stream'] == 'Natural') $durameNatural++;
                                        else $durameSocial++;
                                    }
                                }
                                
                                $totalMain = $mainNatural + $mainSocial;
                                $totalDurame = $durameNatural + $durameSocial;
                                ?>
                                
                                <div class="distribution-chart">
                                    <div class="chart-item">
                                        <div class="chart-label">
                                            <span class="chart-color" style="background-color: #1565c0;"></span>
                                            <span>Main Campus - Natural</span>
                                        </div>
                                        <div class="chart-bar">
                                            <div class="bar-fill" style="width: <?php echo $totalMain > 0 ? round(($mainNatural / $totalMain) * 100) : 0; ?>%; background-color: #1565c0;"></div>
                                            <span class="bar-value"><?php echo $totalMain > 0 ? round(($mainNatural / $totalMain) * 100) : 0; ?>% (<?php echo $mainNatural; ?>)</span>
                                        </div>
                                    </div>
                                    <div class="chart-item">
                                        <div class="chart-label">
                                            <span class="chart-color" style="background-color: #7b1fa2;"></span>
                                            <span>Main Campus - Social</span>
                                        </div>
                                        <div class="chart-bar">
                                            <div class="bar-fill" style="width: <?php echo $totalMain > 0 ? round(($mainSocial / $totalMain) * 100) : 0; ?>%; background-color: #7b1fa2;"></div>
                                            <span class="bar-value"><?php echo $totalMain > 0 ? round(($mainSocial / $totalMain) * 100) : 0; ?>% (<?php echo $mainSocial; ?>)</span>
                                        </div>
                                    </div>
                                    <div class="chart-item">
                                        <div class="chart-label">
                                            <span class="chart-color" style="background-color: #42a5f5;"></span>
                                            <span>Durame Campus - Natural</span>
                                        </div>
                                        <div class="chart-bar">
                                            <div class="bar-fill" style="width: <?php echo $totalDurame > 0 ? round(($durameNatural / $totalDurame) * 100) : 0; ?>%; background-color: #42a5f5;"></div>
                                            <span class="bar-value"><?php echo $totalDurame > 0 ? round(($durameNatural / $totalDurame) * 100) : 0; ?>% (<?php echo $durameNatural; ?>)</span>
                                        </div>
                                    </div>
                                    <div class="chart-item">
                                        <div class="chart-label">
                                            <span class="chart-color" style="background-color: #ba68c8;"></span>
                                            <span>Durame Campus - Social</span>
                                        </div>
                                        <div class="chart-bar">
                                            <div class="bar-fill" style="width: <?php echo $totalDurame > 0 ? round(($durameSocial / $totalDurame) * 100) : 0; ?>%; background-color: #ba68c8;"></div>
                                            <span class="bar-value"><?php echo $totalDurame > 0 ? round(($durameSocial / $totalDurame) * 100) : 0; ?>% (<?php echo $durameSocial; ?>)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overview-card">
                            <div class="card-header">
                                <h4><i class="fas fa-exclamation-circle"></i> System Alerts</h4>
                            </div>
                            <div class="card-body">
                                <div class="alerts-list">
                                    <?php
                                    // Check for pending COC scores for Natural stream students
                                    $cocPending = $pdo->query("SELECT COUNT(*) FROM students WHERE stream = 'Natural' AND (coc_score IS NULL OR coc_score = 0)")->fetchColumn();
                                    if ($cocPending > 0): ?>
                                    <div class="alert-item warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <div class="alert-content">
                                            <h5>COC Scores Required</h5>
                                            <p><?php echo $cocPending; ?> Natural stream students need COC scores for Medicine/Health programs</p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php
                                    // Check for stream mismatch in allocations
                                    $streamMismatch = $pdo->query("
                                        SELECT COUNT(*) 
                                        FROM allocation_results ar
                                        JOIN students s ON ar.student_id = s.student_id
                                        JOIN departments d ON ar.dept_id = d.dept_id
                                        WHERE s.stream != d.stream
                                    ")->fetchColumn();
                                    if ($streamMismatch > 0): ?>
                                    <div class="alert-item warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <div class="alert-content">
                                            <h5>Stream Mismatch Detected</h5>
                                            <p><?php echo $streamMismatch; ?> allocations have stream mismatches</p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="alert-item info">
                                        <i class="fas fa-info-circle"></i>
                                        <div class="alert-content">
                                            <h5>Preferences Submission</h5>
                                            <p><?php echo $stats['preferencesSubmitted']; ?> of <?php echo $stats['totalStudents']; ?> students have submitted preferences (<?php echo round(($stats['preferencesSubmitted'] / max(1, $stats['totalStudents'])) * 100); ?>%)</p>
                                        </div>
                                    </div>
                                    
                                    <div class="alert-item success">
                                        <i class="fas fa-check-circle"></i>
                                        <div class="alert-content">
                                            <h5>System Health</h5>
                                            <p>All systems operational</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="overview-card">
                            <div class="card-header">
                                <h4><i class="fas fa-bolt"></i> Quick Actions</h4>
                            </div>
                            <div class="card-body">
                                <div class="quick-actions">
                                    <button class="quick-action-btn" onclick="showAddStudentModal()">
                                        <i class="fas fa-user-plus"></i>
                                        <span>Add Student</span>
                                    </button>
                                    <button class="quick-action-btn" onclick="runAllocation()">
                                        <i class="fas fa-cogs"></i>
                                        <span>Run Allocation</span>
                                    </button>
                                    <button class="quick-action-btn" onclick="showAddDeptModal()">
                                        <i class="fas fa-plus"></i>
                                        <span>Add Department</span>
                                    </button>
                                    <button class="quick-action-btn" onclick="showPanel('students')">
                                        <i class="fas fa-users"></i>
                                        <span>View Students</span>
                                    </button>
                                    <button class="quick-action-btn" onclick="recalculateScores()">
                                        <i class="fas fa-calculator"></i>
                                        <span>Recalculate Scores</span>
                                    </button>
                                    <button class="quick-action-btn" onclick="showPanel('upload')">
                                        <i class="fas fa-upload"></i>
                                        <span>Upload Data</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Student Management Panel -->
                <div class="dashboard-panel" id="students-panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-users"></i> Student Management</h3>
                        <div class="panel-actions">
                            <button class="btn btn-small btn-primary" onclick="showAddStudentModal()"><i class="fas fa-plus"></i> Add Student</button>
                            <form method="POST" action="" style="display: inline;">
                                <button type="submit" name="recalculate_scores" class="btn btn-small recalculate-btn" onclick="return confirm('Recalculate all student scores?')">
                                    <i class="fas fa-calculator"></i> Recalculate Scores
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="panel-tools">
                        <form method="GET" action="" class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" placeholder="Search students by name, ID, department, or stream..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <input type="hidden" name="page" value="1">
                        </form>
                        <div class="filter-options">
                            <select class="filter-select" onchange="this.form.submit()" name="campus">
                                <option value="">All Campuses</option>
                                <option value="Main" <?php echo (isset($_GET['campus']) && $_GET['campus'] == 'Main') ? 'selected' : ''; ?>>Main Campus</option>
                                <option value="Durame" <?php echo (isset($_GET['campus']) && $_GET['campus'] == 'Durame') ? 'selected' : ''; ?>>Durame Campus</option>
                            </select>
                            <select class="filter-select" onchange="this.form.submit()" name="stream">
                                <option value="">All Streams</option>
                                <option value="Natural" <?php echo (isset($_GET['stream']) && $_GET['stream'] == 'Natural') ? 'selected' : ''; ?>>Natural Stream</option>
                                <option value="Social" <?php echo (isset($_GET['stream']) && $_GET['stream'] == 'Social') ? 'selected' : ''; ?>>Social Stream</option>
                            </select>
                        </div>
                    </div>

                    <div class="students-table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Full Name</th>
                                    <th>Stream</th>
                                    <th>Gender</th>
                                    <th>GPA</th>
                                    <th>Entrance</th>
                                    <th>COC</th>
                                    <th>Total Score</th>
                                    <th>Assigned Department</th>
                                    <th>Campus</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                    <td>
                                        <span class="stream-badge <?php echo strtolower($student['stream']); ?>">
                                            <?php echo htmlspecialchars($student['stream']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                    <td><?php echo $student['gpa'] ? number_format($student['gpa'], 2) : '-'; ?></td>
                                    <td><?php echo $student['entrance_score'] ?: '-'; ?></td>
                                    <td>
                                        <?php if ($student['stream'] == 'Natural'): ?>
                                            <?php echo $student['coc_score'] ?: 'Pending'; ?>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $student['total_score'] ? number_format($student['total_score'], 2) . '%' : '-'; ?></td>
                                    <td>
                                        <?php 
                                        if (!empty($student['dept_name'])) {
                                            echo htmlspecialchars($student['dept_name']);
                                        } else {
                                            echo '<span style="color: #999;">Not allocated</span>';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['campus']); ?></td>
                                    <td>
                                        <button class="action-btn view-btn" onclick="viewStudent('<?php echo $student['student_id']; ?>')" title="View Details"><i class="fas fa-eye"></i></button>
                                        <button class="action-btn edit-btn" onclick="editStudent('<?php echo $student['student_id']; ?>')" title="Edit"><i class="fas fa-edit"></i></button>
                                        <button class="action-btn allocate-btn" onclick="allocateDepartment('<?php echo $student['student_id']; ?>', '<?php echo htmlspecialchars($student['full_name']); ?>', '<?php echo $student['stream']; ?>')" title="Allocate Department"><i class="fas fa-tasks"></i></button>
                                        <button class="action-btn delete-btn" onclick="deleteStudent('<?php echo $student['student_id']; ?>', '<?php echo htmlspecialchars($student['full_name']); ?>')" title="Delete"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if(empty($students)): ?>
                                <tr>
                                    <td colspan="11" style="text-align: center; padding: 40px; color: #999;">
                                        No students found
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-footer">
                        <div class="pagination">
                            <?php if($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?><?php echo isset($_GET['campus']) ? '&campus=' . $_GET['campus'] : ''; ?><?php echo isset($_GET['stream']) ? '&stream=' . $_GET['stream'] : ''; ?>" class="pagination-btn"><i class="fas fa-chevron-left"></i></a>
                            <?php else: ?>
                                <span class="pagination-btn disabled"><i class="fas fa-chevron-left"></i></span>
                            <?php endif; ?>
                            
                            <span class="page-number">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
                            
                            <?php if($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?><?php echo isset($_GET['campus']) ? '&campus=' . $_GET['campus'] : ''; ?><?php echo isset($_GET['stream']) ? '&stream=' . $_GET['stream'] : ''; ?>" class="pagination-btn"><i class="fas fa-chevron-right"></i></a>
                            <?php else: ?>
                                <span class="pagination-btn disabled"><i class="fas fa-chevron-right"></i></span>
                            <?php endif; ?>
                        </div>
                        <div class="table-info">
                            Showing <?php echo min(($page-1)*$limit + 1, $totalStudentsCount); ?>-<?php echo min($page*$limit, $totalStudentsCount); ?> of <?php echo $totalStudentsCount; ?> students
                        </div>
                    </div>
                </div>

                <!-- Department Management Panel -->
                <div class="dashboard-panel" id="departments-panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-university"></i> Department Management</h3>
                        <div class="panel-actions">
                            <button class="btn btn-small btn-primary" onclick="showAddDeptModal()"><i class="fas fa-plus"></i> Add Department</button>
                        </div>
                    </div>

                    <div class="panel-tools">
                        <select class="filter-select" onchange="filterDepartments(this.value)">
                            <option value="">All Streams</option>
                            <option value="Natural">Natural Stream</option>
                            <option value="Social">Social Stream</option>
                        </select>
                        <select class="filter-select" onchange="filterDepartmentsByCampus(this.value)">
                            <option value="">All Campuses</option>
                            <option value="Main">Main Campus</option>
                            <option value="Durame">Durame Campus</option>
                        </select>
                    </div>

                    <div class="departments-grid">
                        <?php foreach($departments as $dept): ?>
                        <div class="department-card" data-stream="<?php echo $dept['stream']; ?>" data-campus="<?php echo $dept['campus']; ?>">
                            <div class="dept-header">
                                <h4><?php echo htmlspecialchars($dept['dept_name']); ?></h4>
                                <div>
                                    <span class="campus-badge"><?php echo htmlspecialchars($dept['campus']); ?> Campus</span>
                                    <span class="stream-badge <?php echo strtolower($dept['stream']); ?>"><?php echo htmlspecialchars($dept['stream']); ?> Stream</span>
                                </div>
                            </div>
                            <div class="dept-body">
                                <div class="dept-info">
                                    <p><i class="fas fa-building"></i> College: <?php echo htmlspecialchars($dept['college']); ?></p>
                                    <p><i class="fas fa-users"></i> Capacity: <?php echo $dept['capacity']; ?> students</p>
                                    <p><i class="fas fa-stethoscope"></i> COC Required: <?php echo $dept['requires_coc'] ? 'Yes' : 'No'; ?></p>
                                    <p><i class="fas fa-chart-line"></i> Filled: <?php echo round(($dept['current_filled'] / max(1, $dept['capacity'])) * 100); ?>% (<?php echo $dept['current_filled']; ?>/<?php echo $dept['capacity']; ?>)</p>
                                </div>
                                <div class="dept-actions">
                                    <button class="btn btn-small" onclick="editDepartment(<?php echo $dept['dept_id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                                    <button class="btn btn-small btn-danger" onclick="deleteDepartment(<?php echo $dept['dept_id']; ?>, '<?php echo htmlspecialchars($dept['dept_name']); ?>')"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Data Upload Panel -->
                <div class="dashboard-panel" id="upload-panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-upload"></i> Data Upload</h3>
                        <div class="panel-subtitle">
                            <p><i class="fas fa-info-circle"></i> Upload student academic data in CSV format</p>
                        </div>
                    </div>

                    <div class="upload-sections">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="upload-section">
                                <div class="upload-card">
                                    <div class="upload-header">
                                        <i class="fas fa-graduation-cap"></i>
                                        <h4>Upload GPA Results</h4>
                                    </div>
                                    <div class="upload-body">
                                        <p>Upload CSV file containing student GPA results (Format: StudentID,GPA)</p>
                                        <p><strong>Note:</strong> GPA should be between 0.0 and 4.0</p>
                                        <div class="file-upload">
                                            <input type="file" id="gpaFile" name="csv_file" accept=".csv" required>
                                            <input type="hidden" name="upload_type" value="gpa">
                                            <label for="gpaFile" class="upload-btn">
                                                <i class="fas fa-cloud-upload-alt"></i>
                                                <span>Choose GPA File</span>
                                            </label>
                                        </div>
                                        <div class="upload-template">
                                            <a href="#" class="template-link" onclick="downloadTemplate('gpa')">
                                                <i class="fas fa-download"></i> Download Template
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="upload-section">
                                <div class="upload-card">
                                    <div class="upload-header">
                                        <i class="fas fa-file-alt"></i>
                                        <h4>Upload Entrance Exam Results</h4>
                                    </div>
                                    <div class="upload-body">
                                        <p>Upload CSV file containing entrance exam scores (Format: StudentID,Score)</p>
                                        <p><strong>Note:</strong> Score should be between 0 and 600</p>
                                        <div class="file-upload">
                                            <input type="file" id="entranceFile" name="csv_file" accept=".csv" required>
                                            <input type="hidden" name="upload_type" value="entrance">
                                            <label for="entranceFile" class="upload-btn">
                                                <i class="fas fa-cloud-upload-alt"></i>
                                                <span>Choose Entrance File</span>
                                            </label>
                                        </div>
                                        <div class="upload-template">
                                            <a href="#" class="template-link" onclick="downloadTemplate('entrance')">
                                                <i class="fas fa-download"></i> Download Template
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="upload-section">
                                <div class="upload-card">
                                    <div class="upload-header">
                                        <i class="fas fa-stethoscope"></i>
                                        <h4>Upload COC Exam Results</h4>
                                    </div>
                                    <div class="upload-body">
                                        <p>Upload CSV file containing COC exam scores (Format: StudentID,Score)</p>
                                        <p><strong>Note:</strong> Score should be between 0 and 30 (Natural stream only)</p>
                                        <div class="file-upload">
                                            <input type="file" id="cocFile" name="csv_file" accept=".csv" required>
                                            <input type="hidden" name="upload_type" value="coc">
                                            <label for="cocFile" class="upload-btn">
                                                <i class="fas fa-cloud-upload-alt"></i>
                                                <span>Choose COC File</span>
                                            </label>
                                        </div>
                                        <div class="upload-template">
                                            <a href="#" class="template-link" onclick="downloadTemplate('coc')">
                                                <i class="fas fa-download"></i> Download Template
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="upload-actions">
                                <button type="submit" class="btn btn-primary btn-large">
                                    <i class="fas fa-upload"></i> Process Upload
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="upload-instructions">
                        <h4><i class="fas fa-info-circle"></i> Upload Instructions</h4>
                        <ol>
                            <li>Download the appropriate template for each data type</li>
                            <li>Fill in the data according to the template format (StudentID,Value)</li>
                            <li>Save the file as CSV (Comma Separated Values)</li>
                            <li>Upload each file using the corresponding upload section</li>
                            <li>Click "Process Upload" to validate and save data</li>
                            <li>Student scores will be automatically recalculated after upload</li>
                        </ol>
                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <p><strong>Important Notes:</strong></p>
                                <ul>
                                    <li>Ensure student IDs match existing student records</li>
                                    <li>COC scores are only required for Natural stream students</li>
                                    <li>GPA must be between 0.0 and 4.0</li>
                                    <li>Entrance scores must be between 0 and 600</li>
                                    <li>COC scores must be between 0 and 30</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Allocation Process Panel -->
                <div class="dashboard-panel" id="allocation-panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-cogs"></i> Allocation Process</h3>
                        <div class="panel-subtitle">
                            <p><i class="fas fa-info-circle"></i> Run the department allocation algorithm based on student scores, preferences, and stream matching</p>
                        </div>
                    </div>

                    <div class="allocation-steps">
                        <div class="step-card">
                            <div class="step-header">
                                <div class="step-number">1</div>
                                <h4>Data Verification</h4>
                            </div>
                            <div class="step-body">
                                <p>Verify all student data and preferences are complete</p>
                                <div class="step-status verified">
                                    <i class="fas fa-check-circle"></i>
                                    <span>Data Verified</span>
                                </div>
                                <p><strong>Stream Validation:</strong> Students can only be allocated to departments matching their stream</p>
                            </div>
                        </div>

                        <div class="step-card">
                            <div class="step-header">
                                <div class="step-number">2</div>
                                <h4>Score Calculation</h4>
                            </div>
                            <div class="step-body">
                                <p>Calculate total scores for all students with stream-specific rules</p>
                                <div class="step-status <?php echo $stats['totalStudents'] > 0 ? 'verified' : 'pending'; ?>">
                                    <i class="fas fa-<?php echo $stats['totalStudents'] > 0 ? 'check-circle' : 'clock'; ?>"></i>
                                    <span><?php echo $stats['totalStudents'] > 0 ? 'Calculated' : 'Pending'; ?></span>
                                </div>
                                <p><strong>Note:</strong> COC scores only required for Natural stream students</p>
                            </div>
                        </div>

                        <div class="step-card">
                            <div class="step-header">
                                <div class="step-number">3</div>
                                <h4>Run Allocation</h4>
                            </div>
                            <div class="step-body">
                                <p>Execute stream-based allocation algorithm</p>
                                <div class="step-status <?php echo $stats['allocatedStudents'] > 0 ? 'verified' : 'pending'; ?>">
                                    <i class="fas fa-<?php echo $stats['allocatedStudents'] > 0 ? 'check-circle' : 'clock'; ?>"></i>
                                    <span><?php echo $stats['allocatedStudents'] > 0 ? 'Completed' : 'Pending'; ?></span>
                                </div>
                                <p><strong>Algorithm:</strong> Stream matching + Score ranking + Preference order</p>
                                <form method="POST" action="" style="margin-top: 10px;">
                                    <button type="submit" name="run_allocation" class="btn btn-small btn-primary" onclick="return confirm('Run allocation process? This will assign departments based on scores, preferences, and stream matching.')">
                                        <i class="fas fa-play"></i> Run Allocation
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="step-card">
                            <div class="step-header">
                                <div class="step-number">4</div>
                                <h4>Review Results</h4>
                            </div>
                            <div class="step-body">
                                <p>Review and approve allocation results with stream validation</p>
                                <div class="step-status <?php echo $stats['allocatedStudents'] > 0 ? 'verified' : 'pending'; ?>">
                                    <i class="fas fa-<?php echo $stats['allocatedStudents'] > 0 ? 'check-circle' : 'clock'; ?>"></i>
                                    <span><?php echo $stats['allocatedStudents'] > 0 ? 'Ready' : 'Pending'; ?></span>
                                </div>
                                <?php if($stats['allocatedStudents'] > 0): ?>
                                <button class="btn btn-small" onclick="showPanel('students')">
                                    <i class="fas fa-eye"></i> Review Allocations
                                </button>
                                <?php else: ?>
                                <button class="btn btn-small" disabled><i class="fas fa-eye"></i> Review</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="allocation-controls">
                        <form method="POST" action="">
                            <button type="submit" name="run_allocation" class="btn btn-primary btn-large" onclick="return confirm('Run complete allocation process? This will execute stream-based allocation with all validation checks.')">
                                <i class="fas fa-rocket"></i> Run Complete Allocation Process
                            </button>
                        </form>
                        <p class="control-note">This will execute the stream-based allocation algorithm. Natural stream students can only get Natural departments, Social stream students can only get Social departments.</p>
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
                    <img src="wculogo.png" alt="Wachemo University Logo" style="width: 40px; height: 40px; border-radius: var(--radius-circle); border: 2px solid var(--secondary-yellow); padding: 3px; background: white; object-fit: contain;">
                    <div>
                        <h3>Wachemo University</h3>
                        <p>Admin Portal - DSS</p>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Admin Links</h4>
                    <ul>
                        <li><a href="#" onclick="showPanel('overview')">Dashboard</a></li>
                        <li><a href="#" onclick="showPanel('students')">Students</a></li>
                        <li><a href="#" onclick="showPanel('departments')">Departments</a></li>
                        <li><a href="#" onclick="showPanel('upload')">Upload</a></li>
                    </ul>
                </div>

                <div class="footer-info">
                    <h4>System Status</h4>
                    <p><strong>Version:</strong> 2.0.0 (Stream Update)</p>
                    <p><strong>Last Update:</strong> <?php echo date('F j, Y, g:i A'); ?></p>
                    <p><strong>Users Online:</strong> 1</p>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Wachemo University - Department Selection System. Admin Portal.</p>
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </footer>

    <!-- Add Student Modal -->
    <div class="modal" id="addStudentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Add New Student</h3>
                <button class="modal-close" onclick="closeAddStudentModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="addStudentForm" method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="studentId">Student ID *</label>
                            <input type="text" id="studentId" name="student_id" required placeholder="e.g., WCU240001">
                        </div>
                        <div class="form-group">
                            <label for="fullName">Full Name *</label>
                            <input type="text" id="fullName" name="full_name" required placeholder="e.g., Abebe Kebede">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" required>
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="stream">Academic Stream *</label>
                            <select id="stream" name="stream" required>
                                <option value="">Select Stream</option>
                                <option value="Natural">Natural Stream</option>
                                <option value="Social">Social Stream</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="campus">Campus *</label>
                            <select id="campus" name="campus" required>
                                <option value="">Select Campus</option>
                                <option value="Main">Main Campus</option>
                                <option value="Durame">Durame Campus</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="admission_year">Admission Year *</label>
                            <input type="number" id="admission_year" name="admission_year" min="2000" max="2030" value="2024" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="disabilityStatus">Disability Status</label>
                            <select id="disabilityStatus" name="disability_status">
                                <option value="None">None</option>
                                <option value="Physical">Physical</option>
                                <option value="Visual">Visual</option>
                                <option value="Hearing">Hearing</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="date_of_birth">Date of Birth</label>
                            <input type="date" id="date_of_birth" name="date_of_birth">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" placeholder="student@wachemo.edu.et">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="tel" id="phone" name="phone" placeholder="+251911112233">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeAddStudentModal()">Cancel</button>
                        <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <?php if($editStudentData): ?>
    <div class="modal active" id="editStudentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> Edit Student</h3>
                <button class="modal-close" onclick="closeEditStudentModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editStudentForm" method="POST" action="">
                    <input type="hidden" name="student_id" value="<?php echo $editStudentData['student_id']; ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editStudentId">Student ID</label>
                            <input type="text" id="editStudentId" value="<?php echo $editStudentData['student_id']; ?>" disabled>
                            <small>Student ID cannot be changed</small>
                        </div>
                        <div class="form-group">
                            <label for="editFullName">Full Name *</label>
                            <input type="text" id="editFullName" name="full_name" value="<?php echo $editStudentData['full_name']; ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editGender">Gender *</label>
                            <select id="editGender" name="gender" required>
                                <option value="Male" <?php echo $editStudentData['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $editStudentData['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="editStream">Academic Stream *</label>
                            <select id="editStream" name="stream" required>
                                <option value="Natural" <?php echo $editStudentData['stream'] == 'Natural' ? 'selected' : ''; ?>>Natural Stream</option>
                                <option value="Social" <?php echo $editStudentData['stream'] == 'Social' ? 'selected' : ''; ?>>Social Stream</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editCampus">Campus *</label>
                            <select id="editCampus" name="campus" required>
                                <option value="Main" <?php echo $editStudentData['campus'] == 'Main' ? 'selected' : ''; ?>>Main Campus</option>
                                <option value="Durame" <?php echo $editStudentData['campus'] == 'Durame' ? 'selected' : ''; ?>>Durame Campus</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="editAdmissionYear">Admission Year *</label>
                            <input type="number" id="editAdmissionYear" name="admission_year" min="2000" max="2030" value="<?php echo $editStudentData['admission_year']; ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editDisabilityStatus">Disability Status</label>
                            <select id="editDisabilityStatus" name="disability_status">
                                <option value="None" <?php echo $editStudentData['disability_status'] == 'None' ? 'selected' : ''; ?>>None</option>
                                <option value="Physical" <?php echo $editStudentData['disability_status'] == 'Physical' ? 'selected' : ''; ?>>Physical</option>
                                <option value="Visual" <?php echo $editStudentData['disability_status'] == 'Visual' ? 'selected' : ''; ?>>Visual</option>
                                <option value="Hearing" <?php echo $editStudentData['disability_status'] == 'Hearing' ? 'selected' : ''; ?>>Hearing</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="editDateOfBirth">Date of Birth</label>
                            <input type="date" id="editDateOfBirth" name="date_of_birth" value="<?php echo $editStudentData['date_of_birth']; ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editEmail">Email</label>
                            <input type="email" id="editEmail" name="email" value="<?php echo $editStudentData['email']; ?>">
                        </div>
                        <div class="form-group">
                            <label for="editPhone">Phone</label>
                            <input type="tel" id="editPhone" name="phone" value="<?php echo $editStudentData['phone']; ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editGpa">GPA</label>
                            <input type="number" id="editGpa" name="gpa" value="<?php echo $editStudentData['gpa']; ?>" min="0" max="4" step="0.01">
                        </div>
                        <div class="form-group">
                            <label for="editEntranceScore">Entrance Score</label>
                            <input type="number" id="editEntranceScore" name="entrance_score" value="<?php echo $editStudentData['entrance_score']; ?>" min="0" max="600">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editCocScore">COC Score</label>
                            <input type="number" id="editCocScore" name="coc_score" value="<?php echo $editStudentData['coc_score']; ?>" min="0" max="30">
                            <small>Required only for Natural stream students</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeEditStudentModal()">Cancel</button>
                        <button type="submit" name="update_student" class="btn btn-primary">Update Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Delete Student Confirmation Modal -->
    <div class="modal" id="deleteStudentModal">
        <div class="modal-content">
            <div class="modal-body delete-confirm">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Delete Student</h3>
                <p id="deleteStudentText">Are you sure you want to delete this student?</p>
                <p class="text-danger"><strong>Warning:</strong> This action cannot be undone! All preferences and allocations will also be deleted.</p>
                <form id="deleteStudentForm" method="POST" action="">
                    <input type="hidden" name="student_id" id="deleteStudentId">
                    <div class="delete-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeDeleteStudentModal()">Cancel</button>
                        <button type="submit" name="delete_student" class="btn btn-danger">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Department Modal -->
    <div class="modal" id="addDeptModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Add New Department</h3>
                <button class="modal-close" onclick="closeAddDeptModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="addDepartmentForm" method="POST" action="">
                    <div class="form-group">
                        <label for="deptName">Department Name *</label>
                        <input type="text" id="deptName" name="dept_name" required placeholder="e.g., Computer Science">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="deptCollege">College *</label>
                            <input type="text" id="deptCollege" name="dept_college" required placeholder="e.g., College of Engineering and Technology">
                        </div>
                        <div class="form-group">
                            <label for="deptCampus">Campus *</label>
                            <select id="deptCampus" name="dept_campus" required>
                                <option value="">Select Campus</option>
                                <option value="Main">Main Campus</option>
                                <option value="Durame">Durame Campus</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="deptStream">Academic Stream *</label>
                            <select id="deptStream" name="dept_stream" required onchange="toggleCOCRequirement()">
                                <option value="">Select Stream</option>
                                <option value="Natural">Natural Stream</option>
                                <option value="Social">Social Stream</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="deptCapacity">Capacity *</label>
                            <input type="number" id="deptCapacity" name="dept_capacity" min="1" max="500" value="100" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="requiresCOC">COC Required</label>
                            <select id="requiresCOC" name="requires_coc">
                                <option value="0">No</option>
                                <option value="1">Yes</option>
                            </select>
                            <small id="cocNote">Only for Natural stream (Medicine/Health/Law)</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="deptDescription">Description</label>
                        <textarea id="deptDescription" name="dept_description" rows="3" placeholder="Brief description of the department..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeAddDeptModal()">Cancel</button>
                        <button type="submit" name="add_department" class="btn btn-primary">Save Department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Department Modal -->
    <?php if($editDeptData): ?>
    <div class="modal active" id="editDeptModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Department</h3>
                <button class="modal-close" onclick="closeEditDeptModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editDepartmentForm" method="POST" action="">
                    <input type="hidden" name="dept_id" value="<?php echo $editDeptData['dept_id']; ?>">
                    <div class="form-group">
                        <label for="editDeptName">Department Name *</label>
                        <input type="text" id="editDeptName" name="dept_name" value="<?php echo $editDeptData['dept_name']; ?>" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editDeptCollege">College *</label>
                            <input type="text" id="editDeptCollege" name="dept_college" value="<?php echo $editDeptData['college']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="editDeptCampus">Campus *</label>
                            <select id="editDeptCampus" name="dept_campus" required>
                                <option value="Main" <?php echo $editDeptData['campus'] == 'Main' ? 'selected' : ''; ?>>Main Campus</option>
                                <option value="Durame" <?php echo $editDeptData['campus'] == 'Durame' ? 'selected' : ''; ?>>Durame Campus</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editDeptStream">Academic Stream *</label>
                            <select id="editDeptStream" name="dept_stream" required onchange="toggleCOCRequirementEdit()">
                                <option value="Natural" <?php echo $editDeptData['stream'] == 'Natural' ? 'selected' : ''; ?>>Natural Stream</option>
                                <option value="Social" <?php echo $editDeptData['stream'] == 'Social' ? 'selected' : ''; ?>>Social Stream</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="editDeptCapacity">Capacity *</label>
                            <input type="number" id="editDeptCapacity" name="dept_capacity" min="1" max="500" value="<?php echo $editDeptData['capacity']; ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="editRequiresCOC">COC Required</label>
                            <select id="editRequiresCOC" name="requires_coc">
                                <option value="0" <?php echo $editDeptData['requires_coc'] == 0 ? 'selected' : ''; ?>>No</option>
                                <option value="1" <?php echo $editDeptData['requires_coc'] == 1 ? 'selected' : ''; ?>>Yes</option>
                            </select>
                            <small id="editCocNote">Only for Natural stream (Medicine/Health/Law)</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="editDeptDescription">Description</label>
                        <textarea id="editDeptDescription" name="dept_description" rows="3"><?php echo $editDeptData['description']; ?></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeEditDeptModal()">Cancel</button>
                        <button type="submit" name="update_department" class="btn btn-primary">Update Department</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Delete Department Confirmation Modal -->
    <div class="modal" id="deleteDeptModal">
        <div class="modal-content">
            <div class="modal-body delete-confirm">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Delete Department</h3>
                <p id="deleteDeptText">Are you sure you want to delete this department?</p>
                <p class="text-danger"><strong>Warning:</strong> This action cannot be undone! Ensure no students are allocated to this department.</p>
                <form id="deleteDeptForm" method="POST" action="">
                    <input type="hidden" name="dept_id" id="deleteDeptId">
                    <div class="delete-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeDeleteDeptModal()">Cancel</button>
                        <button type="submit" name="delete_department" class="btn btn-danger">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Allocate Department Modal -->
    <div class="modal" id="allocateDeptModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-tasks"></i> Allocate Department</h3>
                <button class="modal-close" onclick="closeAllocateDeptModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="allocateDepartmentForm" method="POST" action="">
                    <input type="hidden" name="student_id" id="allocateStudentId">
                    
                    <div class="form-group">
                        <label for="allocateStudentInfo">Student Information</label>
                        <input type="text" id="allocateStudentInfo" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label for="allocateStreamInfo">Student Stream</label>
                        <input type="text" id="allocateStreamInfo" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label for="allocateDeptId">Select Department *</label>
                        <select id="allocateDeptId" name="dept_id" required>
                            <option value="">Select a department</option>
                            <?php foreach($departments as $dept): ?>
                            <option value="<?php echo $dept['dept_id']; ?>" data-stream="<?php echo $dept['stream']; ?>">
                                <?php echo htmlspecialchars($dept['dept_name']); ?> 
                                (<?php echo $dept['campus']; ?> - <?php echo $dept['stream']; ?>)
                                - <?php echo $dept['current_filled']; ?>/<?php echo $dept['capacity']; ?>
                                <?php if($dept['requires_coc']): ?> (COC Required)<?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Only departments matching the student's stream are recommended</small>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeAllocateDeptModal()">Cancel</button>
                        <button type="submit" name="allocate_department" class="btn btn-primary">Allocate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu functionality
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            document.getElementById('mobileNav').classList.add('active');
        });

        document.getElementById('mobileMenuClose').addEventListener('click', function() {
            document.getElementById('mobileNav').classList.remove('active');
        });

        // Dashboard navigation
        function showPanel(panelName) {
            // Hide all panels
            document.querySelectorAll('.dashboard-panel').forEach(panel => {
                panel.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.admin-nav-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected panel
            document.getElementById(panelName + '-panel').classList.add('active');
            
            // Set active button
            document.querySelector(`.admin-nav-btn[data-panel="${panelName}"]`).classList.add('active');
        }

        // Add click event listeners to navigation buttons
        document.querySelectorAll('.admin-nav-btn').forEach(button => {
            button.addEventListener('click', function() {
                const panelId = this.getAttribute('data-panel');
                showPanel(panelId);
            });
        });

        // Modal functions for students
        function showAddStudentModal() {
            document.getElementById('addStudentModal').style.display = 'flex';
        }
        
        function closeAddStudentModal() {
            document.getElementById('addStudentModal').style.display = 'none';
        }
        
        function closeEditStudentModal() {
            window.location.href = 'admin-portal.php';
        }
        
        function editStudent(studentId) {
            window.location.href = 'admin-portal.php?edit_student=' + studentId;
        }
        
        function deleteStudent(studentId, studentName) {
            document.getElementById('deleteStudentId').value = studentId;
            document.getElementById('deleteStudentText').innerHTML = 
                'Are you sure you want to delete student <strong>' + studentName + '</strong> (ID: ' + studentId + ')?';
            document.getElementById('deleteStudentModal').style.display = 'flex';
        }
        
        function closeDeleteStudentModal() {
            document.getElementById('deleteStudentModal').style.display = 'none';
        }
        
        // Modal functions for departments
        function showAddDeptModal() {
            document.getElementById('addDeptModal').style.display = 'flex';
        }
        
        function closeAddDeptModal() {
            document.getElementById('addDeptModal').style.display = 'none';
        }
        
        function editDepartment(deptId) {
            window.location.href = 'admin-portal.php?edit_department=' + deptId;
        }
        
        function closeEditDeptModal() {
            window.location.href = 'admin-portal.php';
        }
        
        function deleteDepartment(deptId, deptName) {
            document.getElementById('deleteDeptId').value = deptId;
            document.getElementById('deleteDeptText').innerHTML = 
                'Are you sure you want to delete department <strong>' + deptName + '</strong>?';
            document.getElementById('deleteDeptModal').style.display = 'flex';
        }
        
        function closeDeleteDeptModal() {
            document.getElementById('deleteDeptModal').style.display = 'none';
        }
        
        // Allocation functions
        function allocateDepartment(studentId, studentName, studentStream) {
            document.getElementById('allocateStudentId').value = studentId;
            document.getElementById('allocateStudentInfo').value = studentName + ' (ID: ' + studentId + ')';
            document.getElementById('allocateStreamInfo').value = studentStream + ' Stream';
            
            // Filter departments by student stream
            const deptSelect = document.getElementById('allocateDeptId');
            const options = deptSelect.options;
            
            for (let i = 0; i < options.length; i++) {
                const option = options[i];
                if (option.value) {
                    const deptStream = option.getAttribute('data-stream');
                    option.style.display = (deptStream === studentStream) ? '' : 'none';
                    if (i === 0) continue; // Skip first option (placeholder)
                    
                    if (deptStream !== studentStream) {
                        option.disabled = true;
                    }
                }
            }
            
            document.getElementById('allocateDeptModal').style.display = 'flex';
        }
        
        function closeAllocateDeptModal() {
            document.getElementById('allocateDeptModal').style.display = 'none';
            
            // Reset department select options
            const deptSelect = document.getElementById('allocateDeptId');
            const options = deptSelect.options;
            
            for (let i = 0; i < options.length; i++) {
                const option = options[i];
                option.style.display = '';
                option.disabled = false;
            }
        }
        
        // View student details
        function viewStudent(studentId) {
            alert('View student details for ID: ' + studentId + '\nThis feature would show detailed student information, preferences, and allocation history.');
        }
        
        function runAllocation() {
            if (confirm('Run allocation process? This will assign departments based on scores, preferences, and stream matching.')) {
                document.querySelector('[name="run_allocation"]').click();
            }
        }
        
        function recalculateScores() {
            if (confirm('Recalculate all student scores? This will update scores based on GPA, entrance, COC, and bonuses.')) {
                document.querySelector('[name="recalculate_scores"]').click();
            }
        }
        
        function downloadTemplate(type) {
            let content = '';
            if (type === 'gpa') {
                content = 'StudentID,GPA\nWCU240001,3.7\nWCU240002,3.9\nWCU240003,3.5';
            } else if (type === 'entrance') {
                content = 'StudentID,Score\nWCU240001,540\nWCU240002,560\nWCU240003,520';
            } else if (type === 'coc') {
                content = 'StudentID,Score\nWCU240001,28\nWCU240002,29\nWCU240003,27';
            }
            
            const blob = new Blob([content], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${type}_template.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }
        
        // Department filtering
        function filterDepartments(stream) {
            const departments = document.querySelectorAll('.department-card');
            departments.forEach(dept => {
                if (!stream || dept.getAttribute('data-stream') === stream) {
                    dept.style.display = 'block';
                } else {
                    dept.style.display = 'none';
                }
            });
        }
        
        function filterDepartmentsByCampus(campus) {
            const departments = document.querySelectorAll('.department-card');
            departments.forEach(dept => {
                if (!campus || dept.getAttribute('data-campus') === campus) {
                    dept.style.display = 'block';
                } else {
                    dept.style.display = 'none';
                }
            });
        }
        
        // COC requirement toggle
        function toggleCOCRequirement() {
            const stream = document.getElementById('deptStream').value;
            const cocSelect = document.getElementById('requiresCOC');
            const cocNote = document.getElementById('cocNote');
            
            if (stream === 'Natural') {
                cocSelect.disabled = false;
                cocNote.style.color = '#666';
            } else {
                cocSelect.value = '0';
                cocSelect.disabled = true;
                cocNote.style.color = '#999';
            }
        }
        
        function toggleCOCRequirementEdit() {
            const stream = document.getElementById('editDeptStream').value;
            const cocSelect = document.getElementById('editRequiresCOC');
            const cocNote = document.getElementById('editCocNote');
            
            if (stream === 'Natural') {
                cocSelect.disabled = false;
                cocNote.style.color = '#666';
            } else {
                cocSelect.value = '0';
                cocSelect.disabled = true;
                cocNote.style.color = '#999';
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = [
                'addStudentModal',
                'addDeptModal', 
                'deleteStudentModal',
                'deleteDeptModal',
                'allocateDeptModal'
            ];
            
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }

        // Auto-hide notifications after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.notification').forEach(notification => {
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            });
        }, 5000);

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // If there are modals open from PHP (edit modals), ensure they're displayed
            if (document.querySelector('.modal.active')) {
                document.querySelector('.modal.active').style.display = 'flex';
            }
            
            // Initialize COC requirement toggle for add department modal
            if (document.getElementById('deptStream')) {
                toggleCOCRequirement();
            }
            
            // Initialize COC requirement toggle for edit department modal
            if (document.getElementById('editDeptStream')) {
                toggleCOCRequirementEdit();
            }
        });
    </script>
</body>
</html>