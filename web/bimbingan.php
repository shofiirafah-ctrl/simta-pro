<?php
require_once __DIR__ . '/includes/init.php';
$user = requireLogin();
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'tambah_jadwal' && $user['role'] === 'dosen') {
            $stmt = $pdo->prepare('INSERT INTO jadwal_bimbingan_dosen (nidn, hari, jam_mulai, jam_selesai, kuota_harian) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$user['nidn'], $_POST['hari'], $_POST['jam_mulai'], $_POST['jam_selesai'], (int)$_POST['kuota_harian']]);
            setFlash('success', 'Jadwal bimbingan berhasil ditambahkan.');
            redirect('bimbingan.php');
        }

        if ($action === 'buat_booking' && $user['role'] === 'mahasiswa') {
            $stmt = $pdo->prepare("INSERT INTO booking_bimbingan (id_jadwal_bimbingan, id_skripsi, tanggal_booking, status) VALUES (?, ?, ?, 'Menunggu')");
            $stmt->execute([(int)$_POST['id_jadwal_bimbingan'], (int)$_POST['id_skripsi'], $_POST['tanggal_booking']]);
            setFlash('success', 'Booking bimbingan berhasil diajukan.');
            redirect('bimbingan.php');
        }

        if ($action === 'ubah_booking' && in_array($user['role'], ['dosen', 'admin'], true)) {
            $stmt = $pdo->prepare('UPDATE booking_bimbingan SET status = ? WHERE id_booking = ?');
            $stmt->execute([$_POST['status_baru'], (int)$_POST['id_booking']]);
            setFlash('success', 'Status booking diperbarui.');
            redirect('bimbingan.php');
        }

        if ($action === 'isi_logbook' && in_array($user['role'], ['dosen', 'admin'], true)) {
            $pdo->beginTransaction();
            $idBooking = (int)$_POST['id_booking'];
            $stmt = $pdo->prepare('INSERT INTO logbook_bimbingan (id_booking, catatan, progres_bab, tanggal_bimbingan) VALUES (?, ?, ?, ?)');
            $stmt->execute([$idBooking, trim($_POST['catatan']), (int)$_POST['progres_bab'], $_POST['tanggal_bimbingan']]);

            $up = $pdo->prepare("UPDATE booking_bimbingan SET status = 'Selesai' WHERE id_booking = ?");
            $up->execute([$idBooking]);
            $pdo->commit();
            setFlash('success', 'Logbook bimbingan berhasil dicatat.');
            redirect('bimbingan.php');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Operasi bimbingan gagal: ' . $ex->getMessage());
        redirect('bimbingan.php');
    }
}

$jadwalList = $pdo->query("
    SELECT j.*, d.nama AS nama_dosen
    FROM jadwal_bimbingan_dosen j
    JOIN dosen d ON j.nidn = d.nidn
    ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai
")->fetchAll();

$skripsiMhs = [];
if ($user['role'] === 'mahasiswa') {
    $skStmt = $pdo->prepare("
        SELECT s.id_skripsi, s.judul
        FROM skripsi s
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        WHERE pj.nim = ?
    ");
    $skStmt->execute([$user['nim']]);
    $skripsiMhs = $skStmt->fetchAll();

    $bkStmt = $pdo->prepare("
        SELECT bb.*, jb.hari, jb.jam_mulai, jb.jam_selesai, d.nama AS nama_dosen,
               lb.id_logbook, lb.catatan, lb.progres_bab, lb.tanggal_bimbingan
        FROM booking_bimbingan bb
        JOIN jadwal_bimbingan_dosen jb ON bb.id_jadwal_bimbingan = jb.id_jadwal_bimbingan
        JOIN dosen d ON jb.nidn = d.nidn
        JOIN skripsi s ON bb.id_skripsi = s.id_skripsi
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        LEFT JOIN logbook_bimbingan lb ON bb.id_booking = lb.id_booking
        WHERE pj.nim = ?
        ORDER BY bb.tanggal_booking DESC
    ");
    $bkStmt->execute([$user['nim']]);
    $bookingList = $bkStmt->fetchAll();
} elseif ($user['role'] === 'dosen') {
    $bkStmt = $pdo->prepare("
        SELECT bb.*, jb.hari, jb.jam_mulai, jb.jam_selesai, m.nim, m.nama AS nama_mahasiswa,
               lb.id_logbook, lb.catatan, lb.progres_bab, lb.tanggal_bimbingan
        FROM booking_bimbingan bb
        JOIN jadwal_bimbingan_dosen jb ON bb.id_jadwal_bimbingan = jb.id_jadwal_bimbingan
        JOIN skripsi s ON bb.id_skripsi = s.id_skripsi
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        JOIN mahasiswa m ON pj.nim = m.nim
        LEFT JOIN logbook_bimbingan lb ON bb.id_booking = lb.id_booking
        WHERE jb.nidn = ?
        ORDER BY bb.tanggal_booking DESC
    ");
    $bkStmt->execute([$user['nidn']]);
    $bookingList = $bkStmt->fetchAll();
} else {
    $bookingList = $pdo->query("
        SELECT bb.*, jb.hari, jb.jam_mulai, jb.jam_selesai, d.nama AS nama_dosen, m.nim, m.nama AS nama_mahasiswa,
               lb.id_logbook, lb.catatan, lb.progres_bab, lb.tanggal_bimbingan
        FROM booking_bimbingan bb
        JOIN jadwal_bimbingan_dosen jb ON bb.id_jadwal_bimbingan = jb.id_jadwal_bimbingan
        JOIN dosen d ON jb.nidn = d.nidn
        JOIN skripsi s ON bb.id_skripsi = s.id_skripsi
        JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
        JOIN mahasiswa m ON pj.nim = m.nim
        LEFT JOIN logbook_bimbingan lb ON bb.id_booking = lb.id_booking
        ORDER BY bb.tanggal_booking DESC
        LIMIT 40
    ")->fetchAll();
}

$pageTitle = 'Jadwal, Booking & Logbook Bimbingan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-4">
  <?php if ($user['role'] === 'dosen'): ?>
  <div class="col-md-5">
    <div class="card p-4 h-100">
      <h5 class="fw-bold mb-3">Buka Jadwal Bimbingan</h5>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="tambah_jadwal">
        <div class="mb-2">
          <label class="form-label small">Hari</label>
          <select name="hari" class="form-select form-select-sm">
            <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h): ?><option value="<?= $h ?>"><?= $h ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2 mb-2">
          <div class="col"><label class="form-label small">Jam Mulai</label><input type="time" name="jam_mulai" class="form-control form-control-sm" value="09:00" required></div>
          <div class="col"><label class="form-label small">Jam Selesai</label><input type="time" name="jam_selesai" class="form-control form-control-sm" value="11:00" required></div>
        </div>
        <div class="mb-3"><label class="form-label small">Kuota Harian</label><input type="number" name="kuota_harian" min="1" value="5" class="form-control form-control-sm" required></div>
        <button class="btn btn-primary btn-sm w-100">Simpan Jadwal</button>
      </form>
    </div>
  </div>
  <?php elseif ($user['role'] === 'mahasiswa'): ?>
  <div class="col-md-5">
    <div class="card p-4 h-100">
      <h5 class="fw-bold mb-3">Pesan / Booking Bimbingan</h5>
      <?php if (empty($skripsiMhs)): ?>
        <p class="text-muted small mb-0">Anda belum memiliki skripsi aktif (judul harus disetujui Kaprodi dahulu).</p>
      <?php else: ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="buat_booking">
        <div class="mb-2">
          <label class="form-label small">Skripsi</label>
          <select name="id_skripsi" class="form-select form-select-sm">
            <?php foreach ($skripsiMhs as $sk): ?><option value="<?= $sk['id_skripsi'] ?>">#<?= $sk['id_skripsi'] ?> — <?= e($sk['judul']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small">Jadwal Dosen</label>
          <select name="id_jadwal_bimbingan" class="form-select form-select-sm" required>
            <?php foreach ($jadwalList as $j): ?>
              <option value="<?= $j['id_jadwal_bimbingan'] ?>"><?= e($j['nama_dosen'] . ' — ' . $j['hari'] . ' ' . substr($j['jam_mulai'],0,5) . '-' . substr($j['jam_selesai'],0,5)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label small">Tanggal Bimbingan</label><input type="date" name="tanggal_booking" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
        <button class="btn btn-primary btn-sm w-100">Ajukan Booking</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="<?= in_array($user['role'], ['dosen', 'mahasiswa'], true) ? 'col-md-7' : 'col-12' ?>">
    <div class="card p-4 h-100">
      <h5 class="fw-bold mb-3">Jadwal Bimbingan Dosen</h5>
      <div class="table-responsive" style="max-height: 290px;">
        <table class="table table-sm table-hover mb-0">
          <thead><tr><th>Dosen</th><th>Hari</th><th>Jam</th><th>Kuota</th></tr></thead>
          <tbody>
            <?php foreach ($jadwalList as $j): ?>
            <tr><td><small><?= e($j['nama_dosen']) ?></small></td><td><?= e($j['hari']) ?></td><td><small><?= substr($j['jam_mulai'],0,5) ?>–<?= substr($j['jam_selesai'],0,5) ?></small></td><td><?= $j['kuota_harian'] ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card p-4">
  <h5 class="fw-bold mb-3">Riwayat Booking &amp; Logbook Bimbingan</h5>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle">
      <thead><tr><th>ID</th><th>Tanggal</th><th>Jadwal / Pihak</th><th>Status Booking</th><th>Logbook &amp; Progres Bab</th>
        <?php if (in_array($user['role'], ['dosen', 'admin'], true)): ?><th>Tindakan Dosen</th><?php endif; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($bookingList as $b): ?>
        <tr>
          <td>#<?= $b['id_booking'] ?></td>
          <td><small><?= e($b['tanggal_booking']) ?></small></td>
          <td>
            <small><strong><?= e($b['nama_mahasiswa'] ?? $b['nama_dosen'] ?? '') ?></strong></small><br>
            <small class="text-muted"><?= e($b['hari'] . ' ' . substr($b['jam_mulai'],0,5)) ?></small>
          </td>
          <td><span class="badge bg-secondary"><?= e($b['status']) ?></span></td>
          <td>
            <?php if ($b['id_logbook']): ?>
              <span class="badge bg-success mb-1">Bab <?= $b['progres_bab'] ?></span>
              <div class="small"><?= e($b['catatan']) ?></div>
            <?php else: ?>
              <small class="text-muted">Belum ada catatan logbook</small>
            <?php endif; ?>
          </td>
          <?php if (in_array($user['role'], ['dosen', 'admin'], true)): ?>
          <td style="min-width: 240px;">
            <?php if ($b['status'] === 'Menunggu'): ?>
            <form method="post" class="d-flex gap-1 mb-2">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="action" value="ubah_booking">
              <input type="hidden" name="id_booking" value="<?= $b['id_booking'] ?>">
              <button name="status_baru" value="Disetujui" class="btn btn-success btn-sm">Setujui</button>
              <button name="status_baru" value="Ditolak" class="btn btn-outline-danger btn-sm">Tolak</button>
            </form>
            <?php endif; ?>

            <?php if (!$b['id_logbook'] && in_array($b['status'], ['Disetujui', 'Menunggu'], true)): ?>
            <form method="post" class="d-flex flex-column gap-1">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="action" value="isi_logbook">
              <input type="hidden" name="id_booking" value="<?= $b['id_booking'] ?>">
              <div class="input-group input-group-sm">
                <span class="input-group-text">Bab</span>
                <input type="number" name="progres_bab" min="0" max="5" value="1" class="form-control" required>
                <input type="date" name="tanggal_bimbingan" value="<?= e($b['tanggal_booking']) ?>" class="form-control" required>
              </div>
              <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan hasil bimbingan..." required>
              <button class="btn btn-primary btn-sm">Simpan Logbook</button>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
