<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username']);
  $password = $_POST['password'];
  $confirm  = $_POST['confirm'];
  $image    = $_FILES['photo'] ?? null;

  if ($password !== $confirm) {
    $message = 'Konfirmasi password tidak cocok!';
  } elseif (strlen($password) < 4) {
    $message = 'Password minimal 4 karakter!';
  } else {
    // Cek apakah username sudah ada
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
      $message = 'Username sudah digunakan.';
    } else {
      // Upload gambar (opsional)
      $filename = null;
      if ($image && $image['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif'])) {
          $filename = uniqid('user_') . '.' . $ext;
          move_uploaded_file($image['tmp_name'], __DIR__ . "/uploads/$filename");
        }
      }

      // Simpan user baru
      $hash = password_hash($password, PASSWORD_BCRYPT);
      $stmt = $pdo->prepare("INSERT INTO users (username, password, photo) VALUES (?, ?, ?)");
      $stmt->execute([$username, $hash, $filename]);
      $_SESSION['flash'] = 'Registrasi berhasil, silakan login!';
      header("Location: login.php");
      exit;
    }
  }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Register</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="col-md-5 mx-auto">
    <div class="card shadow">
      <div class="card-header bg-primary text-white fw-semibold">Registrasi Akun</div>
      <div class="card-body">
        <?php if ($message): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <div class="mb-3">
            <label>Username</label>
            <input type="text" name="username" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Konfirmasi Password</label>
            <input type="password" name="confirm" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Foto Profil (opsional)</label>
            <input type="file" name="photo" class="form-control" accept="image/*">
          </div>
          <button type="submit" class="btn btn-primary w-100">Daftar</button>
        </form>
        <p class="mt-3 text-center">Sudah punya akun? <a href="login.php">Login</a></p>
      </div>
    </div>
  </div>
</div>
</body>
</html>
