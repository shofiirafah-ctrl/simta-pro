<?php
require_once __DIR__ . '/includes/init.php';
$user = requireLogin();
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'daftar_sidang' && $user['role'] === 'mahasiswa') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO pendaftaran_sidang (id_skripsi, id_jenis_sidang, tanggal_daftar, status) VALUES (?, ?, CURDATE(), 'Diajukan')");
            $stmt->execute([(int)$_POST['id_skripsi'], (int)$_POST['id_jenis_sidang']]);
            $idPend = (int)$pdo->lastInsertId();

            $uploaded = handleFileUpload('file_syarat', 'syarat');
            $fpath = $uploaded ?: '/uploads/syarat/berkas_' . $idPend . '.pdf';
            $syaratIds = $_POST['syarat_ids'] ?? [1];
            $bStmt = $pdo->prepare("INSERT INTO berkas_syarat_mahasiswa (id_pendaftaran, id_syarat, file_path, status_verifikasi) VALUES (?, ?, ?, 'Menunggu')");
            foreach ($syaratIds as $syId) {
                $bStmt->execute([$idPend, (int)$syId, $fpath]);
            }
            $pdo->commit();
            setFlash('success', 'Pendaftaran sidang berhasil dikirim.');
            redirect('sidang.php');
        }

        if ($action === 'jadwalkan_sidang' && in_array($user['role'], ['admin', 'kaprodi'], true)) {
            $idPend = (int)$_POST['id_pendaftaran'];
            $k = $_POST['nidn_ketua'];
            $p1 = $_POST['nidn_p1'];
            $p2 = $_POST['nidn_p2'];
            if (count(array_unique([$k, $p1, $p2])) < 3) {
                throw new RuntimeException('Ketua, Penguji 1, dan Penguji 2 harus 3 dosen yang berbeda.');
            }

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE pendaftaran_sidang SET status = 'Dijadwalkan' WHERE id_pendaftaran = ?")->execute([$idPend]);
            $pdo->prepare("UPDATE berkas_syarat_mahasiswa SET status_verifikasi = 'Valid' WHERE id_pendaftaran = ?")->execute([$idPend]);

            $jStmt = $pdo->prepare('INSERT INTO jadwal_sidang (id_pendaftaran, id_ruangan, tanggal, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)');
            $jStmt->execute([$idPend, (int)$_POST['id_ruangan'], $_POST['tanggal'], $_POST['jam_mulai'], $_POST['jam_selesai']]);
            $idJadwal = (int)$pdo->lastInsertId();

            $dpStmt = $pdo->prepare('INSERT INTO dewan_penguji (id_jadwal_sidang, nidn, peran) VALUES (?, ?, ?)');
            $dpStmt->execute([$idJadwal, $k, 'Ketua']);
            $dpStmt->execute([$idJadwal, $p1, 'Penguji 1']);
            $dpStmt->execute([$idJadwal, $p2, 'Penguji 2']);

            $pdo->prepare("
                UPDATE skripsi s
                JOIN pendaftaran_sidang ps ON s.id_skripsi = ps.id_skripsi
                JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
                JOIN mahasiswa m ON pj.nim = m.nim
                SET s.status = 'Sidang', m.status_skripsi = 'Sidang'
                WHERE ps.id_pendaftaran = ?
            ")->execute([$idPend]);

            $pdo->commit();
            setFlash('success', 'Jadwal sidang dan dewan penguji berhasil ditetapkan.');
            redirect('sidang.php');
        }

        if ($action === 'input_nilai' && in_array($user['role'], ['dosen', 'admin'], true)) {
            $idJadwal = (int)$_POST['id_jadwal_sidang'];
            $nidn = $user['nidn'] ?? $_POST['nidn_penguji'];
            $scores = $_POST['skor'] ?? [];

            $pdo->beginTransaction();
            $nStmt = $pdo->prepare('
                INSERT INTO nilai_sidang (id_jadwal_sidang, id_komponen, nidn, skor)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE skor = VALUES(skor)
            ');
            foreach ($scores as $idKomp => $skorVal) {
                if ($skorVal !== '') {
                    $nStmt->execute([$idJadwal, (int)$idKomp, $nidn, (float)$skorVal]);
                }
            }
            if (!empty(trim($_POST['catatan_revisi'] ?? ''))) {
                $rStmt = $pdo->prepare("INSERT INTO revisi_sidang (id_jadwal_sidang, catatan, tanggal, status_acc) VALUES (?, ?, CURDATE(), 'Belum')");
                $rStmt->execute([$idJadwal, trim($_POST['catatan_revisi'])]);
            }
            $pdo->commit();
            setFlash('success', 'Nilai sidang berhasil disimpan.');
            redirect('sidang.php');
        }

        if ($action === 'acc_revisi' && in_array($user['role'], ['dosen', 'admin', 'kaprodi'], true)) {
            $pdo->prepare("UPDATE revisi_sidang SET status_acc = 'ACC' WHERE id_revisi = ?")->execute([(int)$_POST['id_revisi']]);
            setFlash('success', 'Revisi sidang di-ACC.');
            redirect('sidang.php');
        }

        if ($action === 'unggah_arsip' && in_array($user['role'], ['mahasiswa', 'admin'], true)) {
            $uploaded = handleFileUpload('file_naskah', 'arsip');
            $fpath = $uploaded ?: trim($_POST['file_naskah_manual'] ?: '/uploads/arsip/skripsi_final.pdf');
            $stmt = $pdo->prepare('INSERT INTO arsip_skripsi_final (id_skripsi, file_naskah, abstrak_akhir, tanggal_yudisium) VALUES (?, ?, ?, ?)');
            $stmt->execute([(int)$_POST['id_skripsi'], $fpath, trim($_POST['abstrak_akhir']), $_POST['tanggal_yudisium']]);
            setFlash('success', 'Arsip final disimpan! Status skripsi & mahasiswa otomatis menjadi Selesai/Lulus via Trigger.');
            redirect('sidang.php');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Proses sidang gagal: ' . $ex->getMessage());
        redirect('sidang.php');
    }
}

$jenisSidang = $pdo->query('SELECT * FROM jenis_sidang ORDER BY id_jenis_sidang')->fetchAll();
$jenisSyarat = $pdo->query('SELECT * FROM jenis_syarat ORDER BY id_syarat')->fetchAll();
$ruanganList = $pdo->query('SELECT * FROM ruangan ORDER BY nama_ruangan')->fetchAll();
$dosenList = $pdo->query('SELECT nidn, nama FROM dosen ORDER BY nama')->fetchAll();
$komponenList = $pdo->query('SELECT * FROM komponen_penilaian ORDER BY id_komponen')->fetchAll();

$skripsiMhs = [];
if ($user['role'] === 'mahasiswa') {
    $st = $pdo->prepare('SELECT s.id_skripsi, s.judul, s.status FROM skripsi s JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan WHERE pj.nim = ?');
    $st->execute([$user['nim']]);
    $skripsiMhs = $st->fetchAll();

    $pStmt = $pdo->prepare("
        SELECT ps.*, jsg.nama_sidang, s.judul, js.id_jadwal_sidang, js.tanggal, js.jam_mulai, js.jam_selesai, r.nama_ruangan
        FROM pendaftaran_sidang ps
        JOIN jenis_sidang jsg ON ps.id_jenis_sidang = jsg.id_jenis_sidang
        JOIN skripsi s ON ps.id_skripsi = s.id_skripsi
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        LEFT JOIN jadwal_sidang js ON ps.id_pendaftaran = js.id_pendaftaran
        LEFT JOIN ruangan r ON js.id_ruangan = r.id_ruangan
        WHERE pj.nim = ?
        ORDER BY ps.id_pendaftaran DESC
    ");
    $pStmt->execute([$user['nim']]);
    $sidangList = $pStmt->fetchAll();
} else {
    $sidangList = $pdo->query("
        SELECT ps.*, jsg.nama_sidang, m.nim, m.nama AS nama_mahasiswa, s.judul,
               js.id_jadwal_sidang, js.tanggal, js.jam_mulai, js.jam_selesai, r.nama_ruangan,
               GROUP_CONCAT(DISTINCT CONCAT(dp.peran, ': ', d.nama) ORDER BY dp.peran SEPARATOR ' | ') AS penguji
        FROM pendaftaran_sidang ps
        JOIN jenis_sidang jsg ON ps.id_jenis_sidang = jsg.id_jenis_sidang
        JOIN skripsi s ON ps.id_skripsi = s.id_skripsi
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        JOIN mahasiswa m ON pj.nim = m.nim
        LEFT JOIN jadwal_sidang js ON ps.id_pendaftaran = js.id_pendaftaran
        LEFT JOIN ruangan r ON js.id_ruangan = r.id_ruangan
        LEFT JOIN dewan_penguji dp ON js.id_jadwal_sidang = dp.id_jadwal_sidang
        LEFT JOIN dosen d ON dp.nidn = d.nidn
        GROUP BY ps.id_pendaftaran, js.id_jadwal_sidang
        ORDER BY FIELD(ps.status, 'Diajukan', 'Terverifikasi', 'Dijadwalkan', 'Ditolak'), ps.id_pendaftaran DESC
        LIMIT 30
    ")->fetchAll();
}

$revisiList = $pdo->query("
    SELECT rs.*, js.tanggal AS tgl_sidang, m.nim, m.nama AS nama_mahasiswa
    FROM revisi_sidang rs
    JOIN jadwal_sidang js ON rs.id_jadwal_sidang = js.id_jadwal_sidang
    JOIN pendaftaran_sidang ps ON js.id_pendaftaran = ps.id_pendaftaran
    JOIN skripsi s ON ps.id_skripsi = s.id_skripsi
    JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
    JOIN mahasiswa m ON pj.nim = m.nim
    ORDER BY FIELD(rs.status_acc, 'Belum', 'ACC'), rs.id_revisi DESC
    LIMIT 20
")->fetchAll();

$pageTitle = 'Sidang, Nilai, Revisi & Arsip Final';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($user['role'] === 'mahasiswa' && !empty($skripsiMhs)): ?>
<div class="row g-4 mb-4">
  <div class="col-md-6">
    <div class="card p-4 h-100">
      <h5 class="fw-bold mb-3">Daftar Sidang</h5>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="daftar_sidang">
        <div class="mb-2">
          <label class="form-label small">Skripsi</label>
          <select name="id_skripsi" class="form-select form-select-sm">
            <?php foreach ($skripsiMhs as $sk): ?><option value="<?= $sk['id_skripsi'] ?>">#<?= $sk['id_skripsi'] ?> — <?= e($sk['judul']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small">Jenis Sidang</label>
          <select name="id_jenis_sidang" class="form-select form-select-sm">
            <?php foreach ($jenisSidang as $jsg): ?><option value="<?= $jsg['id_jenis_sidang'] ?>"><?= e($jsg['nama_sidang']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small">Syarat yang Dilampirkan</label>
          <select name="syarat_ids[]" class="form-select form-select-sm" multiple size="3">
            <?php foreach ($jenisSyarat as $sy): ?><option value="<?= $sy['id_syarat'] ?>" selected><?= e($sy['nama_syarat']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label small">Berkas Syarat (PDF)</label><input type="file" name="file_syarat" class="form-control form-control-sm"></div>
        <button class="btn btn-primary btn-sm w-100">Ajukan Pendaftaran Sidang</button>
      </form>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card p-4 h-100">
      <h5 class="fw-bold mb-3">Unggah Arsip Skripsi Final</h5>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="unggah_arsip">
        <div class="mb-2">
          <label class="form-label small">Skripsi</label>
          <select name="id_skripsi" class="form-select form-select-sm">
            <?php foreach ($skripsiMhs as $sk): ?><option value="<?= $sk['id_skripsi'] ?>">#<?= $sk['id_skripsi'] ?> — <?= e($sk['status']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2"><label class="form-label small">Naskah Final (PDF)</label><input type="file" name="file_naskah" class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small">Atau Path Berkas</label><input type="text" name="file_naskah_manual" class="form-control form-control-sm" placeholder="/uploads/arsip/naskah_final.pdf"></div>
        <div class="mb-2"><label class="form-label small">Tanggal Yudisium</label><input type="date" name="tanggal_yudisium" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
        <div class="mb-3"><label class="form-label small">Abstrak Akhir</label><textarea name="abstrak_akhir" rows="2" class="form-control form-control-sm" required></textarea></div>
        <button class="btn btn-success btn-sm w-100">Simpan Arsip Final</button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card p-4 mb-4">
  <h5 class="fw-bold mb-3">Pendaftaran &amp; Jadwal Sidang</h5>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle">
      <thead><tr><th>ID</th><th>Mahasiswa / Jenis</th><th>Status</th><th>Jadwal &amp; Penguji</th>
        <?php if (in_array($user['role'], ['admin', 'kaprodi', 'dosen'], true)): ?><th>Aksi</th><?php endif; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($sidangList as $s): ?>
        <tr>
          <td>#<?= $s['id_pendaftaran'] ?></td>
          <td>
            <?php if (!empty($s['nama_mahasiswa'])): ?><strong><?= e($s['nama_mahasiswa']) ?></strong><br><?php endif; ?>
            <small><?= e($s['nama_sidang']) ?> (Daftar: <?= e($s['tanggal_daftar']) ?>)</small>
          </td>
          <td><span class="badge bg-primary"><?= e($s['status']) ?></span></td>
          <td>
            <?php if ($s['id_jadwal_sidang']): ?>
              <small><strong><?= e($s['tanggal']) ?></strong> <?= substr($s['jam_mulai'],0,5) ?>–<?= substr($s['jam_selesai'],0,5) ?> | <?= e($s['nama_ruangan']) ?></small><br>
              <small class="text-muted"><?= e($s['penguji'] ?? '') ?></small>
            <?php else: ?>
              <small class="text-muted">Belum dijadwalkan</small>
            <?php endif; ?>
          </td>
          <?php if (in_array($user['role'], ['admin', 'kaprodi', 'dosen'], true)): ?>
          <td style="min-width: 260px;">
            <?php if (!$s['id_jadwal_sidang'] && in_array($user['role'], ['admin', 'kaprodi'], true)): ?>
            <form method="post" class="d-flex flex-column gap-1">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="action" value="jadwalkan_sidang">
              <input type="hidden" name="id_pendaftaran" value="<?= $s['id_pendaftaran'] ?>">
              <select name="id_ruangan" class="form-select form-select-sm"><?php foreach ($ruanganList as $r): ?><option value="<?= $r['id_ruangan'] ?>"><?= e($r['nama_ruangan']) ?></option><?php endforeach; ?></select>
              <div class="input-group input-group-sm">
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="form-control" required>
                <input type="time" name="jam_mulai" value="09:00" class="form-control" required>
                <input type="time" name="jam_selesai" value="11:00" class="form-control" required>
              </div>
              <select name="nidn_ketua" class="form-select form-select-sm" required><option value="">-- Ketua --</option><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?></select>
              <select name="nidn_p1" class="form-select form-select-sm" required><option value="">-- Penguji 1 --</option><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?></select>
              <select name="nidn_p2" class="form-select form-select-sm" required><option value="">-- Penguji 2 --</option><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?></select>
              <button class="btn btn-success btn-sm">Tetapkan Jadwal</button>
            </form>
            <?php elseif ($s['id_jadwal_sidang'] && in_array($user['role'], ['dosen', 'admin'], true)): ?>
            <form method="post" class="d-flex flex-column gap-1">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="action" value="input_nilai">
              <input type="hidden" name="id_jadwal_sidang" value="<?= $s['id_jadwal_sidang'] ?>">
              <?php if ($user['role'] === 'admin'): ?>
              <select name="nidn_penguji" class="form-select form-select-sm" required>
                <?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama']) ?></option><?php endforeach; ?>
              </select>
              <?php endif; ?>
              <div class="row g-1">
                <?php foreach ($komponenList as $k): ?>
                <div class="col-6">
                  <input type="number" step="0.01" min="0" max="100" name="skor[<?= $k['id_komponen'] ?>]" class="form-control form-control-sm" placeholder="<?= e(substr($k['nama_komponen'], 0, 12)) ?> (<?= $k['bobot'] ?>%)">
                </div>
                <?php endforeach; ?>
              </div>
              <input type="text" name="catatan_revisi" class="form-control form-control-sm" placeholder="Catatan revisi (opsional)">
              <button class="btn btn-outline-primary btn-sm">Simpan Nilai Penguji</button>
            </form>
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
  <h5 class="fw-bold mb-3">Catatan Revisi Sidang</h5>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Mahasiswa</th><th>Tanggal</th><th>Catatan Revisi</th><th>Status ACC</th>
        <?php if (in_array($user['role'], ['dosen', 'admin', 'kaprodi'], true)): ?><th>Aksi</th><?php endif; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($revisiList as $rv): ?>
        <tr>
          <td>#<?= $rv['id_revisi'] ?></td>
          <td><small><strong><?= e($rv['nama_mahasiswa']) ?></strong> (<?= e($rv['nim']) ?>)</small></td>
          <td><small><?= e($rv['tanggal']) ?></small></td>
          <td><small><?= e($rv['catatan']) ?></small></td>
          <td><span class="badge bg-<?= $rv['status_acc'] === 'ACC' ? 'success' : 'warning text-dark' ?>"><?= e($rv['status_acc']) ?></span></td>
          <?php if (in_array($user['role'], ['dosen', 'admin', 'kaprodi'], true)): ?>
          <td>
            <?php if ($rv['status_acc'] === 'Belum'): ?>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="action" value="acc_revisi">
              <input type="hidden" name="id_revisi" value="<?= $rv['id_revisi'] ?>">
              <button class="btn btn-success btn-sm">ACC Revisi</button>
            </form>
            <?php else: ?><small class="text-muted">-</small><?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
