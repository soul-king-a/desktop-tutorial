<?php 

$host = "localhost";

$dbname ="tutora";
$user = "root";
$pass = "vikinganson";

try{
    $pdo = new PDO("mysql:host=$host;dbname=$dbname",$user,$pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    if ($stmt->rowCount() == 0) {

        $default_password = password_hash('admin123', PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role)
                                VALUES (?,?,?,?)");
        $stmt->execute(['Admin_User','admin@soul.com',$default_password,'admin']);
    }

    // Check Student
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'student' LIMIT 1");
    if ($stmt->rowCount() == 0) {

        $default_stud_pass = password_hash('stud123', PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role)
                                VALUES (?,?,?,?)");
        $stmt->execute(['Soul King','stud@soul.com',$default_stud_pass,'student']);
    }

    // Check Tutor
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'tutor' LIMIT 1");
    if ($stmt->rowCount() == 0) {

        $default_tutor_pass = password_hash('tutor123', PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role)
                                VALUES (?,?,?,?)");
        $stmt->execute(['Soul Teacher','tutor@soul.com',$default_tutor_pass,'tutor']);
    }

}
catch(PDOException $e){
    echo "Connection Failed",$e->getMessage();
}

// Mail config - UPDATE THESE
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USERNAME', 'your-app@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_FROM', 'noreply@tutora.com');
define('MAIL_FROM_NAME', 'EduConnect');
