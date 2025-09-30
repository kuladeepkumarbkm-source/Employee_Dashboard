<?php
require 'config.php';
if (is_logged_in()) header('Location: dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['role'] === 'user' && !$user['is_approved']) {
            $error = "Your account needs to give admin approval.";
        } else {
            unset($user['password']);
            $_SESSION['user'] = $user;
            header("Location: dashboard.php");
            exit;
        }
    } else {
        $error = "Invalid login credentials.Please enter with correct credentials";
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card p-4">
        <h4 class="mb-3">Login</h4>
        <?php if($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif;?>
        <form method="post" novalidate>
          <input class="form-control mb-2" name="email" type="email" placeholder="Email" required>
          <input class="form-control mb-2" name="password" type="password" placeholder="Password" required>
          <button class="btn btn-primary w-100">Login</button>
        </form>
        <hr>
        <div class="d-flex justify-content-between">
          <a href="register.php">Register</a>
         
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
