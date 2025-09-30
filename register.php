<?php
require 'config.php';
if (is_logged_in()) header('Location: dashboard.php');

$err = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password_raw = $_POST['password'] ?? '';

    if (!$name || !$email || !$password_raw) $err = "All fields required.";
    else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=:email");
        $stmt->execute(['email'=>$email]);
        if ($stmt->fetch()) $err = "Email already registered.";
        else {
            $hash = password_hash($password_raw, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (full_name, role, email, password, is_approved) VALUES (:name, 'user', :email, :pass, 0)");
            $ins->execute(['name'=>$name,'email'=>$email,'pass'=>$hash]);
            $success = "You are Registered successfully. Please Wait for admin approval.";
        }
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Register</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light">
<div class="container py-5">
  <div class="col-md-6 mx-auto card p-4">
    <h4>Register (User)</h4>
    <?php if($err):?><div class="alert alert-danger"><?=$err?></div><?php endif;?>
    <?php if($success):?><div class="alert alert-success"><?=$success?></div><?php endif;?>
    <form method="post">
      <input class="form-control mb-2" name="full_name" placeholder="Full name" required>
      <input class="form-control mb-2" name="email" type="email" placeholder="Email" required>
      <input class="form-control mb-2" name="password" type="password" placeholder="Password" required>
      <button class="btn btn-success">Register</button>
    </form>
    <hr>
    <a href="login.php">Back to Login</a>
  </div>
</div>
</body>
</html>
