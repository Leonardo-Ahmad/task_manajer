<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

function e($str) { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }
function redirect_home() {
  header("Location: index.php");
  exit;
}

$tasks = [];
$search = trim((string)($_GET['search'] ?? ''));

try {
  if (!isset($pdo) || !($pdo instanceof PDO)) {
    throw new Exception('Koneksi database tidak tersedia.');
  }

  // Hapus tugas
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int) $_POST['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $_SESSION['flash'] = "Tugas berhasil dihapus!";
    redirect_home();
  }

  // Ubah status
  if (($_GET['action'] ?? '') === 'toggle' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $pdo->prepare("SELECT status FROM tasks WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $task = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($task) {
      $newStatus = ($task['status'] == 1) ? 0 : 1;
      $stmt = $pdo->prepare("UPDATE tasks SET status = :status WHERE id = :id");
      $stmt->execute([':status' => $newStatus, ':id' => $id]);
    }
    redirect_home();
  }

  // Tampilkan daftar tugas (dengan pencarian)
  if ($search !== '') {
    $sql = "
      SELECT id, nama, deskripsi, prioritas, status, tanggal_jatuh_tempo, created_at
      FROM tasks
      WHERE nama LIKE ? OR deskripsi LIKE ?
      ORDER BY id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $like = "%{$search}%";
    $stmt->execute([$like, $like]);
  } else {
    $stmt = $pdo->prepare("
      SELECT id, nama, deskripsi, prioritas, status, tanggal_jatuh_tempo, created_at
      FROM tasks
      ORDER BY id DESC
    ");
    $stmt->execute();
  }

  $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
  $_SESSION['flash'] = "Terjadi kesalahan: " . $e->getMessage();
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ToDo List - Modern</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f4f6f9;
      font-family: 'Segoe UI', sans-serif;
    }

    .navbar {
      background: linear-gradient(90deg, #007bff, #0056b3);
    }

    .profile-img {
      width: 45px;
      height: 45px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid #fff;
      box-shadow: 0 0 5px rgba(0,0,0,0.3);
    }

    .card {
      border-radius: 1rem;
      overflow: hidden;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .main-container {
      max-width: 1000px;
      margin: 3rem auto;
      padding: 0 1rem;
    }

    .table th, .table td {
      vertical-align: middle;
    }

    .btn-sm {
      font-size: 0.85rem;
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
  <div class="container-fluid px-4">
    <a class="navbar-brand fw-bold" href="#">📝 Tugas Ujikom</a>
    <div class="d-flex align-items-center">
      <img src="FiveM2.jpg" alt="Foto Profil" class="profile-img me-3" onerror="this.style.display='none'">
      <a href="logout.php" 
   class="btn btn-light btn-sm fw-semibold" 
   onclick="return confirm('Apakah Anda yakin ingin logout?');">
   Logout
</a>

    </div>
  </div>
</nav>

<div class="main-container">
  <div class="card">
    <div class="card-header bg-primary text-white fw-semibold d-flex justify-content-between align-items-center">
      <span>📋 Daftar Tugas</span>
      <a href="tambah.php" class="btn btn-light btn-sm fw-semibold">+ Tambah Tugas</a>
    </div>
    <div class="card-body">

      <?php if (!empty($_SESSION['flash'])): ?>
        <div class="alert alert-info text-center">
          <?= e($_SESSION['flash']); unset($_SESSION['flash']); ?>
        </div>
      <?php endif; ?>

      <!-- Form Pencarian -->
      <form class="mb-3 d-flex" method="get" action="<?= e($_SERVER['PHP_SELF']) ?>">
        <input type="text" name="search" class="form-control me-2" placeholder="Cari tugas berdasarkan nama atau deskripsi..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($search !== ''): ?>
          <a href="index.php" class="btn btn-outline-secondary ms-2">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-responsive">
  <table class="table table-bordered align-middle table-hover">
    <thead class="table-primary text-center">
      <tr>
        <th>Nama</th>
        <th>Deskripsi</th>
        <th>Prioritas</th>
        <th>Status</th>
        <th>Jatuh Tempo</th>
        <th>Dibuat</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($tasks)): ?>
      <?php if ($search !== ''): ?>
        <tr><td colspan="7" class="text-center text-muted">Tidak ditemukan tugas yang cocok dengan pencarian: <strong><?= e($search) ?></strong></td></tr>
      <?php else: ?>
        <tr><td colspan="7" class="text-center text-muted">Belum ada tugas</td></tr>
      <?php endif; ?>
    <?php else: ?>
      <?php foreach ($tasks as $t): ?>
        <?php
          $rowClass = '';
          if (!empty($t['tanggal_jatuh_tempo']) && !$t['status']) {
            try {
              $due = new DateTime($t['tanggal_jatuh_tempo']);
              $now = new DateTime();
              $diff = (int)$now->diff($due)->days;
              $isPast = $due < $now;
              if ($isPast) {
                $rowClass = 'table-danger';
              } elseif ($diff <= 2) {
                $rowClass = 'table-warning';
              }
            } catch (Exception $ex) {}
          }
        ?>
        <tr class="<?= $rowClass ?>">
          <td class="<?= $t['status'] ? 'text-decoration-line-through text-muted' : '' ?>"><?= e($t['nama']) ?></td>
          <td><?= e($t['deskripsi']) ?></td>
          <td>
            <?php $badge = ['Rendah'=>'success','Normal'=>'secondary','Tinggi'=>'danger'][$t['prioritas']] ?? 'secondary'; ?>
            <span class="badge bg-<?= $badge ?>"><?= e($t['prioritas']) ?></span>
          </td>
          <td class="text-center">
            <?= $t['status'] ? '<span class="badge bg-success">Selesai</span>' : '<span class="badge bg-secondary">Belum</span>' ?>
          </td>
          <td><?= e($t['tanggal_jatuh_tempo'] ?: '-') ?></td>
          <td><?= e(date('d/m/Y H:i', strtotime($t['created_at']))) ?></td>
          <td class="text-center">
            <a href="?action=toggle&id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary">
              <?= $t['status'] ? 'Batal' : 'Selesai' ?>
            </a>
            <a href="edit.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Yakin ingin hapus tugas ini?');">
              <input type="hidden" name="delete_id" value="<?= (int)$t['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
  </table>
</div>


    </div>
  </div>
</div>

</body>
</html>
