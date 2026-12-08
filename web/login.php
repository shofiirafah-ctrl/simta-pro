<?php
require_once __DIR__ . '/includes/init.php';

if (currentUser()) {
    redirect('index.php');
}

$pdo = getPDO();

// Hitung apakah masih ada password placeholder dari skrip seed awal
$hasPlaceholder = (int)$pdo->query("SELECT COUNT(*) FROM pengguna WHERE password LIKE '\$2y\$10\$simtaprohash%'")->fetchColumn() > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? 'login';

    if ($action === 'init_demo') {
        $hash = password_hash('123456', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE pengguna SET password = ? WHERE password LIKE '\$2y\$10\$simtaprohash%'");
        $stmt->execute([$hash]);
        setFlash('success', 'Password semua akun demo berhasil diaktifkan menjadi: 123456');
        redirect('login.php');
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id_pengguna, username, password, role FROM pengguna WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password'])) {
        $displayName = $row['username'];
        $nim = null;
        $nidn = null;

        if ($row['role'] === 'mahasiswa') {
            $m = $pdo->prepare('SELECT nim, nama FROM mahasiswa WHERE id_pengguna = ? LIMIT 1');
            $m->execute([$row['id_pengguna']]);
            if ($mRow = $m->fetch()) {
                $nim = $mRow['nim'];
                $displayName = $mRow['nama'];
            }
        } elseif ($row['role'] === 'dosen') {
            $d = $pdo->prepare('SELECT nidn, nama FROM dosen WHERE id_pengguna = ? LIMIT 1');
            $d->execute([$row['id_pengguna']]);
            if ($dRow = $d->fetch()) {
                $nidn = $dRow['nidn'];
                $displayName = $dRow['nama'];
            }
        }

        $_SESSION['user'] = [
            'id_pengguna'  => (int)$row['id_pengguna'],
            'username'     => $row['username'],
            'role'         => $row['role'],
            'display_name' => $displayName,
            'nim'          => $nim,
            'nidn'         => $nidn,
        ];
        session_regenerate_id(true);
        redirect('index.php');
    }

    setFlash('danger', 'Username atau password salah.');
    redirect('login.php');
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center align-items-center" style="min-height: 85vh;">
  <div class="col-md-5 col-lg-4">
    <div class="card p-4">
      <div class="text-center mb-4">
        <i class="bi bi-mortarboard-fill text-primary fs-1"></i>
        <h4 class="fw-bold mt-2 mb-0">SIMTA-PRO</h4>
        <small class="text-muted">Sistem Informasi Manajemen Tugas Akhir &amp; Skripsi</small>
      </div>

      <?php if ($hasPlaceholder): ?>
      <div class="alert alert-info small">
        <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Setup Awal Akun Demo</div>
        <p class="mb-2">Password hasil import SQL masih berupa placeholder. Klik tombol di bawah untuk mengaktifkan password demo (<code>123456</code>) dengan enkripsi <code>bcrypt</code>.</p>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="action" value="init_demo">
          <button type="submit" class="btn btn-sm btn-primary w-100">Aktifkan Password Akun Demo (123456)</button>
        </form>
      </div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="login">
        <div class="mb-3">
          <label class="form-label fw-semibold">Username</label>
          <input type="text" name="username" class="form-control" placeholder="Contoh: mhs_2501225" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
        </button>
      </form>

      <hr class="my-3">
      <div class="small text-muted">
        <div class="fw-semibold mb-1">Akun Demo (Password: <code>123456</code>):</div>
        <ul class="mb-0 ps-3">
          <li>Admin: <code>admin_prodi1</code></li>
          <li>Kaprodi: <code>kaprodi_pilkom</code></li>
          <li>Dosen: <code>dosen_8001</code></li>
          <li>Mahasiswa (Proses): <code>mhs_2401024</code></li>
          <li>Mahasiswa (Ajukan Judul): <code>mhs_2501225</code></li>
        </ul>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
