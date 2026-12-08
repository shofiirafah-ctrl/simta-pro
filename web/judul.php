<?php
require_once __DIR__ . '/includes/init.php';
$user = requireLogin();
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'ajukan_judul' && $user['role'] === 'mahasiswa') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO pengajuan_judul (nim, topik, judul, abstrak, tanggal_pengajuan, status) VALUES (?, ?, ?, ?, CURDATE(), ?)');
            $stmt->execute([$user['nim'], trim($_POST['topik']), trim($_POST['judul']), trim($_POST['abstrak']), 'Diajukan']);
            $idPengajuan = (int)$pdo->lastInsertId();

            $bidangsDipilih = $_POST['bidang_ids'] ?? [];
            if (!empty($bidangsDipilih)) {
                $jbStmt = $pdo->prepare('INSERT INTO judul_bidang (id_pengajuan, id_bidang) VALUES (?, ?)');
                foreach ($bidangsDipilih as $idB) {
                    $jbStmt->execute([$idPengajuan, (int)$idB]);
                }
            }
            $pdo->commit();
            setFlash('success', 'Pengajuan judul berhasil dikirim.');
            redirect('judul.php');
        }

        if ($action === 'setujui_judul' && in_array($user['role'], ['kaprodi', 'admin'], true)) {
            $idPengajuan = (int)$_POST['id_pengajuan'];
            $idTahun = (int)$_POST['id_tahun'];
            $nidn1 = $_POST['nidn_p1'];
            $nidn2 = $_POST['nidn_p2'];
            if ($nidn1 === $nidn2) {
                throw new RuntimeException('Pembimbing 1 dan Pembimbing 2 harus berbeda.');
            }
            $stmt = $pdo->prepare('CALL sp_setujui_pengajuan_judul(?, ?, ?, ?)');
            $stmt->execute([$idPengajuan, $idTahun, $nidn1, $nidn2]);
            setFlash('success', 'Judul disetujui, skripsi dibuat, dan pembimbing ditetapkan (via Stored Procedure & Trigger notifikasi).');
            redirect('judul.php');
        }

        if ($action === 'tolak_judul' && in_array($user['role'], ['kaprodi', 'admin'], true)) {
            $stmt = $pdo->prepare("UPDATE pengajuan_judul SET status = 'Ditolak' WHERE id_pengajuan = ?");
            $stmt->execute([(int)$_POST['id_pengajuan']]);
            setFlash('warning', 'Pengajuan judul ditolak (notifikasi otomatis terkirim via Trigger).');
            redirect('judul.php');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Proses gagal: ' . $ex->getMessage());
        redirect('judul.php');
    }
}

$bidangList = $pdo->query('SELECT * FROM bidang_keahlian ORDER BY nama_bidang')->fetchAll();
$tahunList = $pdo->query('SELECT * FROM tahun_akademik ORDER BY status_aktif DESC, id_tahun DESC')->fetchAll();
$dosenList = $pdo->query('SELECT nidn, nama FROM dosen ORDER BY nama')->fetchAll();

if ($user['role'] === 'mahasiswa') {
    $stmt = $pdo->prepare("
        SELECT pj.*, GROUP_CONCAT(bk.nama_bidang SEPARATOR ', ') AS daftar_bidang
        FROM pengajuan_judul pj
        LEFT JOIN judul_bidang jb ON pj.id_pengajuan = jb.id_pengajuan
        LEFT JOIN bidang_keahlian bk ON jb.id_bidang = bk.id_bidang
        WHERE pj.nim = ?
        GROUP BY pj.id_pengajuan
        ORDER BY pj.id_pengajuan DESC
    ");
    $stmt->execute([$user['nim']]);
    $pengajuanList = $stmt->fetchAll();

    $skStmt = $pdo->prepare("
        SELECT s.*, ta.tahun_ajaran, ta.semester,
               GROUP_CONCAT(CONCAT(ps.peran, ': ', d.nama) ORDER BY ps.peran SEPARATOR ' | ') AS pembimbing
        FROM skripsi s
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun
        LEFT JOIN pembimbing_skripsi ps ON s.id_skripsi = ps.id_skripsi
        LEFT JOIN dosen d ON ps.nidn = d.nidn
        WHERE pj.nim = ?
        GROUP BY s.id_skripsi
    ");
    $skStmt->execute([$user['nim']]);
    $skripsiList = $skStmt->fetchAll();
} else {
    $pengajuanList = $pdo->query("
        SELECT pj.*, m.nama AS nama_mahasiswa, GROUP_CONCAT(bk.nama_bidang SEPARATOR ', ') AS daftar_bidang
        FROM pengajuan_judul pj
        JOIN mahasiswa m ON pj.nim = m.nim
        LEFT JOIN judul_bidang jb ON pj.id_pengajuan = jb.id_pengajuan
        LEFT JOIN bidang_keahlian bk ON jb.id_bidang = bk.id_bidang
        GROUP BY pj.id_pengajuan
        ORDER BY FIELD(pj.status, 'Diajukan', 'Disetujui', 'Ditolak'), pj.id_pengajuan DESC
    ")->fetchAll();

    $skripsiList = $pdo->query("
        SELECT s.*, m.nim, m.nama AS nama_mahasiswa, ta.tahun_ajaran, ta.semester,
               GROUP_CONCAT(CONCAT(ps.peran, ': ', d.nama) ORDER BY ps.peran SEPARATOR ' | ') AS pembimbing
        FROM skripsi s
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        JOIN mahasiswa m ON pj.nim = m.nim
        JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun
        LEFT JOIN pembimbing_skripsi ps ON s.id_skripsi = ps.id_skripsi
        LEFT JOIN dosen d ON ps.nidn = d.nidn
        GROUP BY s.id_skripsi
        ORDER BY s.id_skripsi DESC
    ")->fetchAll();
}

$pageTitle = 'Pengajuan Judul & Skripsi';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($user['role'] === 'mahasiswa'): ?>
<div class="card p-4 mb-4">
  <h5 class="fw-bold mb-3">Ajukan Judul Skripsi Baru</h5>
  <form method="post" class="row g-3">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="action" value="ajukan_judul">
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Topik Penelitian</label>
      <input type="text" name="topik" class="form-control" placeholder="Contoh: Basis Data / AI" required>
    </div>
    <div class="col-md-8">
      <label class="form-label small fw-semibold">Usulan Judul</label>
      <input type="text" name="judul" class="form-control" required>
    </div>
    <div class="col-md-8">
      <label class="form-label small fw-semibold">Abstrak Awal</label>
      <textarea name="abstrak" rows="2" class="form-control" required></textarea>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Bidang Keahlian Terkait</label>
      <select name="bidang_ids[]" class="form-select" multiple size="3">
        <?php foreach ($bidangList as $b): ?>
          <option value="<?= $b['id_bidang'] ?>"><?= e($b['nama_bidang']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12">
      <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Kirim Pengajuan</button>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="card p-4 mb-4">
  <h5 class="fw-bold mb-3">Daftar Pengajuan Judul</h5>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle">
      <thead><tr><th>ID</th><th>NIM / Mahasiswa</th><th>Topik &amp; Judul</th><th>Bidang</th><th>Tanggal</th><th>Status</th>
        <?php if (in_array($user['role'], ['kaprodi', 'admin'], true)): ?><th>Aksi Kaprodi</th><?php endif; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($pengajuanList as $p): ?>
        <tr>
          <td>#<?= $p['id_pengajuan'] ?></td>
          <td><code><?= e($p['nim']) ?></code><br><small><?= e($p['nama_mahasiswa'] ?? $user['display_name']) ?></small></td>
          <td><strong><?= e($p['topik']) ?></strong><br><small><?= e($p['judul']) ?></small></td>
          <td><small><?= e($p['daftar_bidang'] ?: '-') ?></small></td>
          <td><small><?= e($p['tanggal_pengajuan']) ?></small></td>
          <td>
            <?php $bg = $p['status'] === 'Disetujui' ? 'success' : ($p['status'] === 'Ditolak' ? 'danger' : 'warning text-dark'); ?>
            <span class="badge bg-<?= $bg ?>"><?= e($p['status']) ?></span>
          </td>
          <?php if (in_array($user['role'], ['kaprodi', 'admin'], true)): ?>
          <td style="min-width: 260px;">
            <?php if ($p['status'] === 'Diajukan'): ?>
            <form method="post" class="d-flex flex-column gap-1">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="id_pengajuan" value="<?= $p['id_pengajuan'] ?>">
              <select name="id_tahun" class="form-select form-select-sm" required>
                <?php foreach ($tahunList as $t): ?>
                <option value="<?= $t['id_tahun'] ?>"><?= e($t['tahun_ajaran'] . ' ' . $t['semester']) ?></option>
                <?php endforeach; ?>
              </select>
              <select name="nidn_p1" class="form-select form-select-sm" required>
                <option value="">-- Pembimbing 1 --</option>
                <?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?>
              </select>
              <select name="nidn_p2" class="form-select form-select-sm" required>
                <option value="">-- Pembimbing 2 --</option>
                <?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?>
              </select>
              <div class="d-flex gap-1">
                <button name="action" value="setujui_judul" class="btn btn-success btn-sm flex-fill">ACC &amp; Tetapkan</button>
                <button name="action" value="tolak_judul" class="btn btn-outline-danger btn-sm" formnovalidate>Tolak</button>
              </div>
            </form>
            <?php else: ?>
              <small class="text-muted">Sudah diproses</small>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card p-4">
  <h5 class="fw-bold mb-3">Data Skripsi Resmi &amp; Pembimbing</h5>
  <div class="table-responsive">
    <table class="table table-sm table-hover">
      <thead><tr><th>ID</th><th>Mahasiswa</th><th>Judul Resmi</th><th>Periode</th><th>Pembimbing</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($skripsiList as $s): ?>
        <tr>
          <td>#<?= $s['id_skripsi'] ?></td>
          <td><small><?= e($s['nama_mahasiswa'] ?? $user['display_name']) ?></small></td>
          <td><small><?= e($s['judul']) ?></small></td>
          <td><small><?= e($s['tahun_ajaran'] . ' ' . $s['semester']) ?></small></td>
          <td><small><?= e($s['pembimbing'] ?: '-') ?></small></td>
          <td><span class="badge bg-primary"><?= e($s['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
