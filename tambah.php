<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

function e($str) { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
  $nama = trim($_POST['nama'] ?? '');
  $deskripsi = trim($_POST['deskripsi'] ?? '');
  $prioritas = $_POST['prioritas'] ?? 'Normal';
  $status = $_POST['status'] ?? '0';
  $tanggal_jatuh_tempo = $_POST['tanggal_jatuh_tempo'] ?? null;

  $errors = [];
  if ($nama === '') $errors[] = "Nama tugas wajib diisi.";
  if (!in_array($prioritas, ['Rendah','Normal','Tinggi'])) $errors[] = "Prioritas tidak valid.";
  if (!in_array($status, ['0','1'])) $errors[] = "Status tidak valid.";

  if (empty($errors)) {
    $stmt = $pdo->prepare("
      INSERT INTO tasks (nama, deskripsi, prioritas, status, tanggal_jatuh_tempo, created_at)
      VALUES (:nama, :deskripsi, :prioritas, :status, :tanggal_jatuh_tempo, NOW())
    ");
    $stmt->execute([
      ':nama' => $nama,
      ':deskripsi' => $deskripsi,
      ':prioritas' => $prioritas,
      ':status' => $status,
      ':tanggal_jatuh_tempo' => $tanggal_jatuh_tempo
    ]);
    $_SESSION['flash'] = " Tugas baru berhasil ditambahkan!";
    header("Location: index.php");
    exit;
  } else {
    $_SESSION['flash'] = "❌ " . implode('<br>', $errors);
  }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah Tugas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#f8f9fa;">

<div class="container py-5">
  <div class="col-lg-6 mx-auto">
    <div class="card shadow-sm">
      <div class="card-header bg-success text-white fw-semibold"> Tambah Tugas Baru</div>
      <div class="card-body">

        <?php if (!empty($_SESSION['flash'])): ?>
          <div class="alert alert-warning text-center">
            <?= $_SESSION['flash']; unset($_SESSION['flash']); ?>
          </div>
        <?php endif; ?>

        <form method="post" onsubmit="return validateForm();">
          <div class="mb-3">
            <label class="form-label">Nama Tugas</label>
            <input type="text" name="nama" id="nama" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" id="deskripsi" class="form-control" rows="3"></textarea>
          </div>
          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label">Prioritas</label>
              <select name="prioritas" class="form-select">
                <option value="Rendah">Rendah</option>
                <option value="Normal" selected>Normal</option>
                <option value="Tinggi">Tinggi</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="0">Belum Selesai</option>
                <option value="1">Selesai</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Tanggal Jatuh Tempo</label>
            <input type="date" name="tanggal_jatuh_tempo" class="form-control">
          </div>
          <div class="d-flex justify-content-between">
            <a href="index.php" class="btn btn-secondary"> Kembali</a>
            <button type="submit" name="add_task" class="btn btn-success"> Simpan</button>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<script>
function validateForm() {
  const nama = document.getElementById('nama').value.trim();
  if (nama === '') {
    alert('Nama tugas wajib diisi!');
    return false;
  }
  return true;
}
</script>

</body>
</html>
