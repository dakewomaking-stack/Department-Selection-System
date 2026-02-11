<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'wachemo_dss');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create connection function
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        return null;
    }
}

// Helper function for secure database operations
function executeQuery($sql, $params = []) {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    try {
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    } catch(PDOException $e) {
        error_log("Query execution failed: " . $e->getMessage());
        return false;
    }
}

// Helper function to fetch data
function fetchAll($sql, $params = []) {
    $pdo = getDBConnection();
    if (!$pdo) return [];
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Fetch failed: " . $e->getMessage());
        return [];
    }
}

// Helper function to fetch single row
function fetchOne($sql, $params = []) {
    $pdo = getDBConnection();
    if (!$pdo) return null;
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Fetch one failed: " . $e->getMessage());
        return null;
    }
}

// Initialize database tables
function initializeDatabase() {
    $pdo = getDBConnection();
    if (!$pdo) return false;
    
    // Check and create tables if they don't exist
    $tables = [
        "students" => "CREATE TABLE IF NOT EXISTS students (
            student_id VARCHAR(20) PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            gender ENUM('Male', 'Female') NOT NULL,
            disability_status VARCHAR(50) DEFAULT 'None',
            campus VARCHAR(50) DEFAULT 'Main',
            email VARCHAR(100),
            phone VARCHAR(20),
            date_of_birth DATE,
            admission_year YEAR DEFAULT 2024,
            gpa DECIMAL(3,2),
            entrance_score INT,
            coc_score INT,
            total_score DECIMAL(5,2),
            password_hash VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        
        "departments" => "CREATE TABLE IF NOT EXISTS departments (
            dept_id INT AUTO_INCREMENT PRIMARY KEY,
            dept_name VARCHAR(100) NOT NULL,
            college VARCHAR(100) NOT NULL,
            campus VARCHAR(50) DEFAULT 'Main',
            capacity INT DEFAULT 100,
            current_filled INT DEFAULT 0,
            requires_coc BOOLEAN DEFAULT FALSE,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "admins" => "CREATE TABLE IF NOT EXISTS admins (
            admin_id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password_hash VARCHAR(255),
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100),
            role VARCHAR(50) DEFAULT 'Admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "student_college_preferences" => "CREATE TABLE IF NOT EXISTS student_college_preferences (
            pref_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(20),
            college VARCHAR(100) NOT NULL,
            campus VARCHAR(50) NOT NULL,
            preference_order INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
            UNIQUE KEY unique_student_college_pref (student_id, preference_order)
        )",
        
        "student_preferences" => "CREATE TABLE IF NOT EXISTS student_preferences (
            preference_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(20),
            dept_id INT,
            preference_order INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
            FOREIGN KEY (dept_id) REFERENCES departments(dept_id) ON DELETE CASCADE,
            UNIQUE KEY unique_student_dept_pref (student_id, preference_order)
        )",
        
        "allocation_results" => "CREATE TABLE IF NOT EXISTS allocation_results (
            allocation_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(20),
            dept_id INT,
            allocated_campus VARCHAR(50),
            status ENUM('Allocated', 'Confirmed', 'Rejected') DEFAULT 'Allocated',
            allocation_date DATE,
            allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
            FOREIGN KEY (dept_id) REFERENCES departments(dept_id) ON DELETE CASCADE,
            UNIQUE KEY unique_student_allocation (student_id)
        )"
    ];
    
    try {
        foreach ($tables as $table => $sql) {
            $pdo->exec($sql);
        }
        return true;
    } catch(PDOException $e) {
        error_log("Database initialization failed: " . $e->getMessage());
        return false;
    }
}

// Test connection and initialize
if (isset($_GET['init']) && $_GET['init'] == 'db') {
    if (initializeDatabase()) {
        echo "Database initialized successfully!";
    } else {
        echo "Database initialization failed!";
    }
    exit;
}
?>