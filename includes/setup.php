<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "tutora";

try {

    // Connect to MySQL server
    $conn = new PDO("mysql:host=$host", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $sql = "CREATE DATABASE IF NOT EXISTS $db";
    $conn->exec($sql);

    // Select the database
    $conn->exec("USE $db");

    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','student','tutor') DEFAULT 'student',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);

    // Create courses table
    $sql = "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_code VARCHAR(20) UNIQUE NOT NULL,
        course_name VARCHAR(100) NOT NULL,
        lecturer VARCHAR(100) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);

    // Create student_courses table
    $sql = "CREATE TABLE IF NOT EXISTS student_courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        course_id INT NOT NULL,
        registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        UNIQUE KEY unique_registration (student_id, course_id)
    )";
    $conn->exec($sql);


    // ---------- DEFAULT USERS ----------

    // Check Admin
    $stmt = $conn->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    if ($stmt->rowCount() == 0) {

        $default_password = password_hash('admin123', PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role)
                                VALUES (?,?,?,?)");
        $stmt->execute(['Admin_User','admin@soul.com',$default_password,'admin']);
    }

    // Check Student
    $stmt = $conn->query("SELECT * FROM users WHERE role = 'student' LIMIT 1");
    if ($stmt->rowCount() == 0) {

        $default_stud_pass = password_hash('stud123', PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role)
                                VALUES (?,?,?,?)");
        $stmt->execute(['Soul King','stud@soul.com',$default_stud_pass,'student']);
    }

    // Check Tutor
    $stmt = $conn->query("SELECT * FROM users WHERE role = 'tutor' LIMIT 1");
    if ($stmt->rowCount() == 0) {

        $default_tutor_pass = password_hash('tutor123', PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role)
                                VALUES (?,?,?,?)");
        $stmt->execute(['Soul Teacher','tutor@soul.com',$default_tutor_pass,'tutor']);
    }

    echo "Database and tables created successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>