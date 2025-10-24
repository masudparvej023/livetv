<?php include 'config.php'; ?>
<?php
session_start();
$msg = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $u = $_POST['username'];
    $p = $_POST['password'];
    $stmt = $connect->prepare("SELECT id, password_hash FROM admin_users WHERE username = ?");
    $stmt->bind_param("s",$u);
    $stmt->execute();
    $res = $stmt->get_result();
    if($row = $res->fetch_assoc()){
        if(password_verify($p, $row['password_hash'])){
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $row['id'];
            header("Location: admin.php");
            exit;
        }
    }
    $msg = "Invalid username or password.";
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Admin Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-white">
<div class="container" style="max-width:420px;margin-top:80px;">
  <div class="card bg-secondary">
    <div class="card-body">
      <h4 class="card-title">Admin Login</h4>
      <?php if($msg) echo "<div class='alert alert-danger'>$msg</div>"; ?>
      <form method="post">
        <div class="mb-2"><input class="form-control" name="username" placeholder="Username" required></div>
        <div class="mb-2"><input class="form-control" type="password" name="password" placeholder="Password" required></div>
        <button class="btn btn-warning w-100">Login</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
