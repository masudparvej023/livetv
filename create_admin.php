<?php include 'config.php'; ?>
<?php
// create_admin.php
if($connect->connect_errno) die("DB connect error");

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    if($username == '' || $password == ''){
        $msg = "Please provide username and password.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $connect->prepare("INSERT INTO admin_users (username, password_hash) VALUES (?, ?)");
        $stmt->bind_param("ss", $username, $hash);
        if($stmt->execute()){
            $msg = "Admin created successfully. You can now delete this file for security.";
        } else {
            $msg = "Error or username exists.";
        }
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Create Admin</title></head>
<body style="font-family:Arial;padding:20px;">
<h2>Create Admin User</h2>
<?php if(isset($msg)) echo "<p><b>$msg</b></p>"; ?>
<form method="post">
  <label>Username: <input type="text" name="username" required></label><br><br>
  <label>Password: <input type="password" name="password" required></label><br><br>
  <button type="submit">Create Admin</button>
</form>
<p><small>After creating admin delete this file (create_admin.php) for security.</small></p>
</body>
</html>
