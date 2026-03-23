<?php 
 require "../includes/config.php";

 if(isset($_POST['add_user'])){

    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $password = $_POST['pass'];

    $sql = "INSERT INTO users(name,email,role,password) VALUES(?,?,?,?)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([$name,$email,$role,$password]);

    echo "<div style='background: palegreen; color:white; padding: 4px;'> User Added Successfully </div>";
 }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add user</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    
    <div class="btn" ><button class="button" onclick="openModal()">Submit</button></div>

    <div id="usermodal" class="modal">
        <h2 class="top">Add User</h2>

        <form action="" method="post">
            <input type="text" name="name" required>

            <input type="email" name="email" required>

            <select name="role" id="">
                <option value="student">Student</option>
                <option value="tutor">Tutor</option>
                <option value="admin">Admin</option>
            </select>

            <input type="password" name="pass" required>

            <div class="modalbtn">
                <button type="button" class="btn-close" onclick="closeModal()">cancel</button>

                <button type="submit" lass="btn-save" name="add_user">Save</button>
            </div>

        </form>
    </div>


</body>
<script>
    function openModal(){
        document.getElementById("usermodal").classList.remove("hidden");
        document.getElementById("usermodal").style.display='flex';
    }

    function closeModal(){
        document.getElementById("usermodal").classList.add("hidden");
        document.getElementById("usermodal").style.display='none';

    }
</script>
</html>