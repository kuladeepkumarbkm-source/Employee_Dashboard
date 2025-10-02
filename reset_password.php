<?php
require 'config.php';

$token = $_GET['token'] ?? '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($password !== $confirm) {
        $message = "Passwords do not match.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = :token AND reset_expires > NOW() LIMIT 1");
        $stmt->execute(['token' => $token]);
        $user = $stmt->fetch();

        if ($user) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE users 
                                   SET password = :password, reset_token = NULL, reset_expires = NULL 
                                   WHERE id = :id");
            $stmt->execute([
                'password' => $hashed,
                'id' => $user['id']
            ]);

            $message = "Password updated successfully. <a href='login.php'>Login here</a>";
        } else {
            $message = "Invalid or expired reset link.";
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Reset Password</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card p-4">
        <h4 class="mb-3">Reset Password</h4>
        <?php if($message): ?>
          <div class="alert alert-info"><?= $message ?></div>
        <?php endif; ?>
        <?php if($token && !$message): ?>
        <form method="post">
          <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
          <input class="form-control mb-2" name="password" type="password" placeholder="New Password" required>
          <input class="form-control mb-2" name="confirm" type="password" placeholder="Confirm Password" required>
          <button class="btn btn-success w-100">Update Password</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>
