<?php
require_once __DIR__ . '/includes/init.php';
$user = requireRole(['admin', 'kaprodi']);
$pdo = getPDO();

$tab = $_GET['tab'] ?? 'prodi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_prodi') {
            $stmt = $pdo->prepare('INSERT INTO program_studi (nama_prodi, jenjang, fakultas) VALUES (?, ?, ?)');
            $stmt->execute([trim($_POST['nama_prodi']), trim($_POST['jenjang']), trim($_POST['fakultas'])]);
            setFlash('success', 'Program studi ditambahkan.');
            redirect('master.php?tab=prodi');
        }
        if ($action === 'add_tahun') {
            $aktif = isset($_POST['status_aktif']) ? 1 : 0;
            if ($aktif === 1) {
                $pdo->exec('UPDATE tahun_akademik SET status_aktif = 0');
            }
            $stmt = $pdo->prepare('INSERT INTO tahun_akademik (semester, tahun_ajaran, status_aktif) VALUES (?, ?, ?)');
            $stmt->execute([$_POST['semester'], trim($_POST['tahun_ajaran']), $aktif]);
            setFlash('success', 'Tahun akademik ditambahkan.');
            redirect('master.php?tab=tahun');
        }
        if ($action === 'add_bidang') {
            $stmt = $pdo->prepare('INSERT INTO bidang_keahlian (nama_bidang) VALUES (?)');
            $stmt->execute([trim($_POST['nama_bidang'])]);
            setFlash('success', 'Bidang keahlian ditambahkan.');
            redirect('master.php?tab=bidang');
        }
        if ($action === 'add_ruangan') {
            $stmt = $pdo->prepare('INSERT INTO ruangan (nama_ruangan, kapasitas, lokasi) VALUES (?, ?, ?)');
            $stmt->execute([trim($_POST['nama_ruangan']), (int)$_POST['kapasitas'], trim($_POST['lokasi'])]);
            setFlash('success', 'Ruangan ditambahkan.');
            redirect('master.php?tab=ruangan');
        }
        if ($action === 'add_mahasiswa') {
            $pdo->beginTransaction();
            $nim = trim($_POST['nim']);
            $hash = password_hash('123456', PASSWORD_BCRYPT);
            $uStmt = $pdo->prepare('INSERT INTO pengguna (username, password, role) VALUES (?, ?, ?)');
            $uStmt->execute(['mhs_' . $nim, $hash, 'mahasiswa']);
            $idPengguna = (int)$pdo->lastInsertId();

            $mStmt = $pdo->prepare('INSERT INTO mahasiswa (nim, id_pengguna, id_prodi, nama, angkatan, email) VALUES (?, ?, ?, ?, ?, ?)');
            $mStmt->execute([$nim, $idPengguna, (int)$_POST['id_prodi'], trim($_POST['nama']), (int)$_POST['angkatan'], trim($_POST['email'])]);
            $pdo->commit();
            setFlash('success', "Mahasiswa $nim berhasil ditambahkan (akun: mhs_$nim / password: 123456).");
            redirect('master.php?tab=mahasiswa');
        }
        if ($action === 'add_dosen') {
            $pdo->beginTransaction();
            $nidn = trim($_POST['nidn']);
            $hash = password_hash('123456', PASSWORD_BCRYPT);
            $uStmt = $pdo->prepare('INSERT INTO pengguna (username, password, role) VALUES (?, ?, ?)');
            $uStmt->execute(['dosen_' . substr($nidn, -4), $hash, 'dosen']);
            $idPengguna = (int)$pdo->lastInsertId();

            $dStmt = $pdo->prepare('INSERT INTO dosen (nidn, id_pengguna, id_prodi, nama, email, kuota_bimbingan) VALUES (?, ?, ?, ?, ?, ?)');
            $dStmt->execute([$nidn, $idPengguna, (int)$_POST['id_prodi'], trim($_POST['nama']), trim($_POST['email']), (int)$_POST['kuota_bimbingan']]);
            $pdo->commit();
            setFlash('success', "Dosen $nidn berhasil ditambahkan.");
            redirect('master.php?tab=dosen');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Gagal menyimpan data: ' . $ex->getMessage());
        redirect('master.php?tab=' . urlencode($tab));
    }
}

$prodis = $pdo->query('SELECT * FROM program_studi ORDER BY id_prodi')->fetchAll();
$tahuns = $pdo->query('SELECT * FROM tahun_akademik ORDER BY id_tahun DESC')->fetchAll();
$bidangs = $pdo->query('SELECT * FROM bidang_keahlian ORDER BY id_bidang')->fetchAll();
$ruangans = $pdo->query('SELECT * FROM ruangan ORDER BY id_ruangan')->fetchAll();
$dosens = $pdo->query('SELECT d.*, p.nama_prodi FROM dosen d JOIN program_studi p ON d.id_prodi = p.id_prodi ORDER BY d.nama')->fetchAll();
$mahasiswas = $pdo->query('SELECT m.*, p.nama_prodi FROM mahasiswa m JOIN program_studi p ON m.id_prodi = p.id_prodi ORDER BY m.nim DESC')->fetchAll();

$pageTitle = 'Data Master';
require_once __DIR__ . '/includes/header.php';
?>
<ul class="nav nav-tabs mb-4">
  <?php
  $tabs = [
    'prodi' => 'Program Studi',
    'tahun' => 'Tahun Akademik',
    'bidang' => 'Bidang Keahlian',
    'ruangan' => 'Ruangan',
    'dosen' => 'Dosen',
    'mahasiswa' => 'Mahasiswa',
  ];
  foreach ($tabs as $k => $label): ?>
  <li class="nav-item">
    <a class="nav-link <?= $tab === $k ? 'active fw-semibold' : '' ?>" href="master.php?tab=<?= $k ?>"><?= e($label) ?></a>
  </li>
  <?php endforeach; ?>
</ul>

<?php if ($tab === 'prodi'): ?>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="fw-bold mb-3">Tambah Program Studi</h6>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_prodi">
        <div class="mb-2"><label class="form-label small">Nama Prodi</label><input type="text" name="nama_prodi" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Jenjang</label><input type="text" name="jenjang" class="form-control form-control-sm" value="S1" required></div>
        <div class="mb-3"><label class="form-label small">Fakultas</label><input type="text" name="fakultas" class="form-control form-control-sm" required></div>
        <button class="btn btn-primary btn-sm w-100">Simpan</button>
      </form>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card p-3 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>ID</th><th>Nama Prodi</th><th>Jenjang</th><th>Fakultas</th></tr></thead>
        <tbody>
          <?php foreach ($prodis as $r): ?>
          <tr><td><?= $r['id_prodi'] ?></td><td><?= e($r['nama_prodi']) ?></td><td><?= e($r['jenjang']) ?></td><td><?= e($r['fakultas']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($tab === 'tahun'): ?>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="fw-bold mb-3">Tambah Tahun Akademik</h6>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_tahun">
        <div class="mb-2"><label class="form-label small">Tahun Ajaran</label><input type="text" name="tahun_ajaran" class="form-control form-control-sm" placeholder="2026/2027" required></div>
        <div class="mb-2">
          <label class="form-label small">Semester</label>
          <select name="semester" class="form-select form-select-sm"><option value="Ganjil">Ganjil</option><option value="Genap">Genap</option></select>
        </div>
        <div class="form-check mb-3"><input type="checkbox" name="status_aktif" class="form-check-input" id="aktifCheck"><label class="form-check-label small" for="aktifCheck">Jadikan Aktif</label></div>
        <button class="btn btn-primary btn-sm w-100">Simpan</button>
      </form>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card p-3 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>ID</th><th>Tahun Ajaran</th><th>Semester</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($tahuns as $r): ?>
          <tr>
            <td><?= $r['id_tahun'] ?></td><td><?= e($r['tahun_ajaran']) ?></td><td><?= e($r['semester']) ?></td>
            <td><?= $r['status_aktif'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($tab === 'bidang'): ?>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="fw-bold mb-3">Tambah Bidang Keahlian</h6>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_bidang">
        <div class="mb-3"><label class="form-label small">Nama Bidang</label><input type="text" name="nama_bidang" class="form-control form-control-sm" required></div>
        <button class="btn btn-primary btn-sm w-100">Simpan</button>
      </form>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card p-3 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>ID</th><th>Nama Bidang Keahlian</th></tr></thead>
        <tbody>
          <?php foreach ($bidangs as $r): ?><tr><td><?= $r['id_bidang'] ?></td><td><?= e($r['nama_bidang']) ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($tab === 'ruangan'): ?>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="fw-bold mb-3">Tambah Ruangan</h6>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_ruangan">
        <div class="mb-2"><label class="form-label small">Nama Ruangan</label><input type="text" name="nama_ruangan" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Kapasitas</label><input type="number" name="kapasitas" min="1" class="form-control form-control-sm" value="20" required></div>
        <div class="mb-3"><label class="form-label small">Lokasi</label><input type="text" name="lokasi" class="form-control form-control-sm"></div>
        <button class="btn btn-primary btn-sm w-100">Simpan</button>
      </form>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card p-3 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>ID</th><th>Nama Ruangan</th><th>Kapasitas</th><th>Lokasi</th></tr></thead>
        <tbody>
          <?php foreach ($ruangans as $r): ?><tr><td><?= $r['id_ruangan'] ?></td><td><?= e($r['nama_ruangan']) ?></td><td><?= $r['kapasitas'] ?></td><td><?= e($r['lokasi']) ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($tab === 'dosen'): ?>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="fw-bold mb-3">Tambah Dosen + Akun</h6>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_dosen">
        <div class="mb-2"><label class="form-label small">NIDN</label><input type="text" name="nidn" maxlength="10" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Nama Lengkap</label><input type="text" name="nama" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Program Studi</label>
          <select name="id_prodi" class="form-select form-select-sm"><?php foreach ($prodis as $p): ?><option value="<?= $p['id_prodi'] ?>"><?= e($p['nama_prodi']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="mb-3"><label class="form-label small">Kuota Bimbingan</label><input type="number" name="kuota_bimbingan" min="1" value="10" class="form-control form-control-sm" required></div>
        <button class="btn btn-primary btn-sm w-100">Simpan Dosen</button>
      </form>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card p-3 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>NIDN</th><th>Nama</th><th>Prodi</th><th>Email</th><th>Kuota</th></tr></thead>
        <tbody>
          <?php foreach ($dosens as $r): ?><tr><td><?= e($r['nidn']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['nama_prodi']) ?></td><td><?= e($r['email']) ?></td><td><?= $r['kuota_bimbingan'] ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif ($tab === 'mahasiswa'): ?>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card p-3">
      <h6 class="fw-bold mb-3">Tambah Mahasiswa + Akun</h6>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_mahasiswa">
        <div class="mb-2"><label class="form-label small">NIM</label><input type="text" name="nim" maxlength="15" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Nama Lengkap</label><input type="text" name="nama" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Angkatan</label><input type="number" name="angkatan" value="2025" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm" required></div>
        <div class="mb-3"><label class="form-label small">Program Studi</label>
          <select name="id_prodi" class="form-select form-select-sm"><?php foreach ($prodis as $p): ?><option value="<?= $p['id_prodi'] ?>"><?= e($p['nama_prodi']) ?></option><?php endforeach; ?></select>
        </div>
        <button class="btn btn-primary btn-sm w-100">Simpan Mahasiswa</button>
      </form>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card p-3 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>NIM</th><th>Nama</th><th>Angkatan</th><th>Prodi</th><th>Status Skripsi</th></tr></thead>
        <tbody>
          <?php foreach ($mahasiswas as $r): ?>
          <tr><td><?= e($r['nim']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['angkatan']) ?></td><td><?= e($r['nama_prodi']) ?></td><td><span class="badge bg-info text-dark"><?= e($r['status_skripsi']) ?></span></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
