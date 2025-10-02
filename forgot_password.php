<?php
require 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = bin2hex(random_bytes(16));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $pdo->prepare("UPDATE users SET reset_token = :token, reset_expires = :expires WHERE id = :id");
        $stmt->execute([
            'token' => $token,
            'expires' => $expires,
            'id' => $user['id']
        ]);

        $resetLink = "http://localhost/reset_password.php?token=" . urlencode($token);
        $message = "Password reset link: <a href='$resetLink'>$resetLink</a>";
    } else {
        $message = "No account found with that email.";
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Forgot Password</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card p-4">
        <h4 class="mb-3">Forgot Password</h4>
        <?php if($message): ?>
          <div class="alert alert-info"><?= $message ?></div>
        <?php endif; ?>
        <form method="post" novalidate>
          <input class="form-control mb-2" name="email" type="email" placeholder="Enter your email" required>
          <button class="btn btn-primary w-100">Send Reset Link</button>
        </form>
        <hr>
        <a href="login.php">Back to Login</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
