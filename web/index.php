<?php
require_once __DIR__ . '/includes/init.php';
$user = requireLogin();
$pdo = getPDO();

// Tandai notifikasi sebagai sudah dibaca jika diminta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'read_notif') {
    verifyCsrf();
    $stmt = $pdo->prepare('UPDATE notifikasi SET status_baca = 1 WHERE id_pengguna = ?');
    $stmt->execute([$user['id_pengguna']]);
    setFlash('success', 'Semua notifikasi ditandai sudah dibaca.');
    redirect('index.php');
}

// Statistik ringkas
$stats = [
    'mahasiswa' => (int)$pdo->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn(),
    'dosen'     => (int)$pdo->query('SELECT COUNT(*) FROM dosen')->fetchColumn(),
    'skripsi'   => (int)$pdo->query('SELECT COUNT(*) FROM skripsi')->fetchColumn(),
    'arsip'     => (int)$pdo->query('SELECT COUNT(*) FROM arsip_skripsi_final')->fetchColumn(),
];

$notifStmt = $pdo->prepare('SELECT id_notifikasi, pesan, tanggal_kirim, status_baca FROM notifikasi WHERE id_pengguna = ? ORDER BY tanggal_kirim DESC LIMIT 10');
$notifStmt->execute([$user['id_pengguna']]);
$notifs = $notifStmt->fetchAll();

$pageTitle = 'Dashboard SIMTA-PRO';
require_once __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card p-3">
      <div class="text-muted small">Total Mahasiswa</div>
      <div class="fs-3 fw-bold text-primary"><?= $stats['mahasiswa'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card p-3">
      <div class="text-muted small">Total Dosen</div>
      <div class="fs-3 fw-bold text-success"><?= $stats['dosen'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card p-3">
      <div class="text-muted small">Skripsi Terdaftar</div>
      <div class="fs-3 fw-bold text-warning"><?= $stats['skripsi'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card p-3">
      <div class="text-muted small">Arsip Final Lulus</div>
      <div class="fs-3 fw-bold text-info"><?= $stats['arsip'] ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card p-4 h-100">
      <h5 class="fw-bold mb-3"><i class="bi bi-diagram-3 me-2 text-primary"></i>Alur Proses Bisnis SIMTA-PRO</h5>
      <ol class="list-group list-group-numbered list-group-flush small">
        <li class="list-group-item">Mahasiswa mengajukan topik &amp; judul skripsi → <a href="judul.php">Menu Judul &amp; Skripsi</a></li>
        <li class="list-group-item">Kaprodi menyetujui judul &amp; menetapkan Pembimbing 1 &amp; 2 (via Stored Procedure <code>sp_setujui_pengajuan_judul</code>)</li>
        <li class="list-group-item">Dosen membuka jadwal bimbingan &amp; mahasiswa melakukan booking → <a href="bimbingan.php">Menu Bimbingan</a></li>
        <li class="list-group-item">Dosen mencatat logbook diskusi &amp; progres bab (1–5)</li>
        <li class="list-group-item">Mahasiswa mengajukan validasi instrumen &amp; dosen memberi skor kelayakan → <a href="validasi.php">Menu Validasi</a></li>
        <li class="list-group-item">Mahasiswa mendaftar sidang &amp; mengunggah syarat → <a href="sidang.php">Menu Sidang &amp; Arsip</a></li>
        <li class="list-group-item">Admin menjadwalkan sidang &amp; dewan penguji menginput nilai per komponen rubrik</li>
        <li class="list-group-item">Mahasiswa revisi &amp; mengunggah arsip final (otomatis ubah status via Trigger)</li>
      </ol>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-bell me-2 text-warning"></i>Notifikasi Anda</h5>
        <?php if ($unreadCount > 0): ?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="action" value="read_notif">
          <button type="submit" class="btn btn-sm btn-outline-secondary">Tandai Dibaca</button>
        </form>
        <?php endif; ?>
      </div>
      <?php if (empty($notifs)): ?>
        <p class="text-muted small mb-0">Belum ada notifikasi.</p>
      <?php else: ?>
        <div class="list-group list-group-flush small">
          <?php foreach ($notifs as $n): ?>
          <div class="list-group-item px-0 <?= $n['status_baca'] ? 'text-muted' : 'fw-semibold' ?>">
            <div><?= e($n['pesan']) ?></div>
            <div class="text-muted" style="font-size: .75rem;"><?= e($n['tanggal_kirim']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
