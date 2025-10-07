<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// helper
function e($str) { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }

// pastikan ada ID
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  header("Location: index.php");
  exit;
}

try {
  // Ambil data tugas
  $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = :id");
  $stmt->execute([':id' => $id]);
  $task = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$task) {
    $_SESSION['flash'] = "⚠️ Tugas tidak ditemukan.";
    header("Location: index.php");
    exit;
  }

  // Jika form disubmit
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    $nama = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $prioritas = $_POST['prioritas'] ?? 'Normal';
    $tanggal_jatuh_tempo = $_POST['tanggal_jatuh_tempo'] ?? null;

    if ($nama !== '') {
      $stmt = $pdo->prepare("
        UPDATE tasks
        SET nama = :nama, deskripsi = :deskripsi, prioritas = :prioritas, tanggal_jatuh_tempo = :tanggal_jatuh_tempo
        WHERE id = :id
      ");
      $stmt->execute([
        ':nama' => $nama,
        ':deskripsi' => $deskripsi,
        ':prioritas' => $prioritas,
        ':tanggal_jatuh_tempo' => $tanggal_jatuh_tempo,
        ':id' => $id
      ]);

      $_SESSION['flash'] = " Tugas berhasil diedit!";
      header("Location: index.php");
      exit;
    }
  }

} catch (Throwable $e) {
  $_SESSION['flash'] = "Terjadi kesalahan: " . $e->getMessage();
  header("Location: index.php");
  exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Tugas</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#f8f9fa;">

<div class="container py-5">
  <div class="col-lg-8 mx-auto">
    <div class="card shadow-sm">
      <div class="card-header bg-warning text-dark fw-semibold"> Edit Tugas</div>
      <div class="card-body">
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Nama Tugas</label>
            <input type="text" name="nama" class="form-control" value="<?= e($task['nama']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= e($task['deskripsi']) ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">Prioritas</label>
            <select name="prioritas" class="form-select">
              <option value="Rendah" <?= $task['prioritas']=='Rendah'?'selected':'' ?>>Rendah</option>
              <option value="Normal" <?= $task['prioritas']=='Normal'?'selected':'' ?>>Normal</option>
              <option value="Tinggi" <?= $task['prioritas']=='Tinggi'?'selected':'' ?>>Tinggi</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Tanggal Jatuh Tempo</label>
            <input type="date" name="tanggal_jatuh_tempo" class="form-control" value="<?= e($task['tanggal_jatuh_tempo']) ?>">
          </div>

          <div class="d-flex justify-content-between">
            <a href="index.php" class="btn btn-secondary">Kembali</a>
            <button type="submit" name="update_task" class="btn btn-warning fw-semibold text-dark">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

</body>
</html>
