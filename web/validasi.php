<?php
require_once __DIR__ . '/includes/init.php';
$user = requireLogin();
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'ajukan_validasi' && $user['role'] === 'mahasiswa') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO pengajuan_validasi (id_skripsi, id_jenis_instrumen, tanggal_pengajuan, status) VALUES (?, ?, CURDATE(), 'Diajukan')");
            $stmt->execute([(int)$_POST['id_skripsi'], (int)$_POST['id_jenis_instrumen']]);
            $idValidasi = (int)$pdo->lastInsertId();

            $uploaded = handleFileUpload('file_instrumen', 'instrumen');
            $namaFile = $uploaded ? basename($_FILES['file_instrumen']['name']) : trim($_POST['nama_file_manual'] ?: 'draf_instrumen.pdf');
            $filePath = $uploaded ?: ('/uploads/instrumen/' . $namaFile);

            $dStmt = $pdo->prepare('INSERT INTO dokumen_instrumen (id_validasi, nama_file, file_path) VALUES (?, ?, ?)');
            $dStmt->execute([$idValidasi, $namaFile, $filePath]);

            if (!empty($_POST['nidn_validator'])) {
                $hvStmt = $pdo->prepare("INSERT INTO hasil_validasi (id_validasi, nidn, status) VALUES (?, ?, 'Menunggu')");
                $hvStmt->execute([$idValidasi, $_POST['nidn_validator']]);
            }
            $pdo->commit();
            setFlash('success', 'Pengajuan validasi instrumen berhasil dikirim.');
            redirect('validasi.php');
        }

        if ($action === 'nilai_validasi' && in_array($user['role'], ['dosen', 'admin'], true)) {
            $nidn = $user['nidn'] ?? $_POST['nidn_validator'];
            $idVal = (int)$_POST['id_validasi'];
            $skor = $_POST['skor_kelayakan'] !== '' ? (float)$_POST['skor_kelayakan'] : null;
            $cat = trim($_POST['catatan_revisi']);
            $st = $_POST['status_validasi'];

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('
                INSERT INTO hasil_validasi (id_validasi, nidn, skor_kelayakan, catatan_revisi, status)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE skor_kelayakan = VALUES(skor_kelayakan), catatan_revisi = VALUES(catatan_revisi), status = VALUES(status)
            ');
            $stmt->execute([$idVal, $nidn, $skor, $cat, $st]);

            $statusParent = ($st === 'Menunggu') ? 'Diproses' : 'Selesai';
            $up = $pdo->prepare('UPDATE pengajuan_validasi SET status = ? WHERE id_validasi = ?');
            $up->execute([$statusParent, $idVal]);
            $pdo->commit();
            setFlash('success', 'Hasil validasi instrumen disimpan.');
            redirect('validasi.php');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Proses validasi gagal: ' . $ex->getMessage());
        redirect('validasi.php');
    }
}

$jenisInstrumen = $pdo->query('SELECT * FROM jenis_instrumen ORDER BY id_jenis_instrumen')->fetchAll();
$dosenList = $pdo->query('SELECT nidn, nama FROM dosen ORDER BY nama')->fetchAll();

$skripsiMhs = [];
if ($user['role'] === 'mahasiswa') {
    $st = $pdo->prepare('SELECT s.id_skripsi, s.judul FROM skripsi s JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan WHERE pj.nim = ?');
    $st->execute([$user['nim']]);
    $skripsiMhs = $st->fetchAll();

    $vStmt = $pdo->prepare("
        SELECT pv.*, ji.nama_jenis, di.nama_file, di.file_path,
               GROUP_CONCAT(CONCAT(d.nama, ' (', hv.status, COALESCE(CONCAT(' - Skor ', hv.skor_kelayakan), ''), ')') SEPARATOR ' | ') AS hasil
        FROM pengajuan_validasi pv
        JOIN jenis_instrumen ji ON pv.id_jenis_instrumen = ji.id_jenis_instrumen
        JOIN skripsi s ON pv.id_skripsi = s.id_skripsi
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        LEFT JOIN dokumen_instrumen di ON pv.id_validasi = di.id_validasi
        LEFT JOIN hasil_validasi hv ON pv.id_validasi = hv.id_validasi
        LEFT JOIN dosen d ON hv.nidn = d.nidn
        WHERE pj.nim = ?
        GROUP BY pv.id_validasi, di.id_dokumen
        ORDER BY pv.id_validasi DESC
    ");
    $vStmt->execute([$user['nim']]);
    $validasiList = $vStmt->fetchAll();
} else {
    $validasiList = $pdo->query("
        SELECT pv.*, ji.nama_jenis, m.nim, m.nama AS nama_mahasiswa, di.nama_file, di.file_path,
               GROUP_CONCAT(CONCAT(d.nama, ' (', hv.status, COALESCE(CONCAT(' - Skor ', hv.skor_kelayakan), ''), ')') SEPARATOR ' | ') AS hasil
        FROM pengajuan_validasi pv
        JOIN jenis_instrumen ji ON pv.id_jenis_instrumen = ji.id_jenis_instrumen
        JOIN skripsi s ON pv.id_skripsi = s.id_skripsi
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        JOIN mahasiswa m ON pj.nim = m.nim
        LEFT JOIN dokumen_instrumen di ON pv.id_validasi = di.id_validasi
        LEFT JOIN hasil_validasi hv ON pv.id_validasi = hv.id_validasi
        LEFT JOIN dosen d ON hv.nidn = d.nidn
        GROUP BY pv.id_validasi, di.id_dokumen
        ORDER BY FIELD(pv.status, 'Diajukan', 'Diproses', 'Selesai'), pv.id_validasi DESC
    ")->fetchAll();
}

$pageTitle = 'Validasi Instrumen & Media';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($user['role'] === 'mahasiswa'): ?>
<div class="card p-4 mb-4">
  <h5 class="fw-bold mb-3">Ajukan Validasi Instrumen</h5>
  <?php if (empty($skripsiMhs)): ?>
    <p class="text-muted small mb-0">Anda belum memiliki skripsi aktif.</p>
  <?php else: ?>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="action" value="ajukan_validasi">
    <div class="col-md-4">
      <label class="form-label small">Skripsi</label>
      <select name="id_skripsi" class="form-select form-select-sm">
        <?php foreach ($skripsiMhs as $sk): ?><option value="<?= $sk['id_skripsi'] ?>">#<?= $sk['id_skripsi'] ?> — <?= e($sk['judul']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small">Jenis Instrumen</label>
      <select name="id_jenis_instrumen" class="form-select form-select-sm">
        <?php foreach ($jenisInstrumen as $ji): ?><option value="<?= $ji['id_jenis_instrumen'] ?>"><?= e($ji['nama_jenis']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small">Usulan Dosen Validator</label>
      <select name="nidn_validator" class="form-select form-select-sm" required>
        <?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label small">Unggah Draf Instrumen (PDF/DOCX)</label>
      <input type="file" name="file_instrumen" class="form-control form-control-sm">
    </div>
    <div class="col-md-6">
      <label class="form-label small">Atau Nama Berkas Referensi</label>
      <input type="text" name="nama_file_manual" class="form-control form-control-sm" placeholder="draf_instrumen.pdf">
    </div>
    <div class="col-12"><button class="btn btn-primary btn-sm">Kirim Pengajuan Validasi</button></div>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card p-4">
  <h5 class="fw-bold mb-3">Daftar Pengajuan &amp; Hasil Validasi</h5>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle">
      <thead><tr><th>ID</th><th>Mahasiswa / Jenis</th><th>Berkas</th><th>Status</th><th>Hasil Validator</th>
        <?php if (in_array($user['role'], ['dosen', 'admin'], true)): ?><th>Input Penilaian</th><?php endif; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($validasiList as $v): ?>
        <tr>
          <td>#<?= $v['id_validasi'] ?></td>
          <td>
            <?php if (!empty($v['nama_mahasiswa'])): ?><strong><?= e($v['nama_mahasiswa']) ?></strong><br><?php endif; ?>
            <small><?= e($v['nama_jenis']) ?> (<?= e($v['tanggal_pengajuan']) ?>)</small>
          </td>
          <td><small><?= e($v['nama_file'] ?: '-') ?></small></td>
          <td><span class="badge bg-info text-dark"><?= e($v['status']) ?></span></td>
          <td><small><?= e($v['hasil'] ?: 'Belum dinilai') ?></small></td>
          <?php if (in_array($user['role'], ['dosen', 'admin'], true)): ?>
          <td style="min-width: 240px;">
            <form method="post" class="d-flex flex-column gap-1">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="action" value="nilai_validasi">
              <input type="hidden" name="id_validasi" value="<?= $v['id_validasi'] ?>">
              <?php if ($user['role'] === 'admin'): ?>
              <select name="nidn_validator" class="form-select form-select-sm" required>
                <?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?>
              </select>
              <?php endif; ?>
              <div class="input-group input-group-sm">
                <input type="number" step="0.01" min="0" max="100" name="skor_kelayakan" class="form-control" placeholder="Skor (0-100)">
                <select name="status_validasi" class="form-select">
                  <option value="Layak">Layak</option>
                  <option value="Layak dengan revisi">Layak + Revisi</option>
                  <option value="Tidak layak">Tidak layak</option>
                </select>
              </div>
              <input type="text" name="catatan_revisi" class="form-control form-control-sm" placeholder="Catatan validator..." required>
              <button class="btn btn-success btn-sm">Simpan Validasi</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
