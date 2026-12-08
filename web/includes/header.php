<?php
$user = currentUser();
$pdo = getPDO();
$unreadCount = $user ? unreadNotificationCount($pdo, (int)$user['id_pengguna']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'SIMTA-PRO') ?> — Manajemen Tugas Akhir &amp; Skripsi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { background-color: #f4f6fb; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
    .sidebar { min-height: 100vh; background: linear-gradient(180deg, #1b2a5b 0%, #101b3d 100%); color: #fff; }
    .sidebar .nav-link { color: rgba(255,255,255,0.82); border-radius: .5rem; margin-bottom: .25rem; padding: .55rem .85rem; }
    .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.16); color: #fff; font-weight: 500; }
    .card { border: 0; box-shadow: 0 2px 10px rgba(16,27,61,0.06); border-radius: .75rem; }
    .badge-role { background: rgba(255,255,255,0.18); color: #fff; font-size: .75rem; }
    @media print {
      .no-print { display: none !important; }
      .main-content { width: 100% !important; max-width: 100% !important; flex: 0 0 100% !important; }
      body { background: #fff; }
    }
  </style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <?php if ($user): ?>
    <aside class="col-md-3 col-lg-2 sidebar p-3 no-print">
      <div class="d-flex align-items-center mb-3 pb-3 border-bottom border-light border-opacity-25">
        <i class="bi bi-mortarboard-fill fs-3 me-2 text-warning"></i>
        <div>
          <div class="fw-bold lh-sm">SIMTA-PRO</div>
          <small class="text-white-50">Basis Data Skripsi</small>
        </div>
      </div>
      <div class="mb-3 p-2 rounded bg-white bg-opacity-10">
        <div class="small fw-semibold text-truncate"><?= e($user['display_name']) ?></div>
        <span class="badge badge-role text-uppercase"><?= e($user['role']) ?></span>
        <?php if (!empty($user['nim'])): ?>
          <div class="small text-white-50 mt-1">NIM: <?= e($user['nim']) ?></div>
        <?php elseif (!empty($user['nidn'])): ?>
          <div class="small text-white-50 mt-1">NIDN: <?= e($user['nidn']) ?></div>
        <?php endif; ?>
      </div>
      <nav class="nav flex-column">
        <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">
          <i class="bi bi-speedometer2 me-2"></i>Dashboard
          <?php if ($unreadCount > 0): ?>
            <span class="badge bg-warning text-dark float-end"><?= $unreadCount ?></span>
          <?php endif; ?>
        </a>
        <?php if (in_array($user['role'], ['admin', 'kaprodi'], true)): ?>
        <a class="nav-link <?= $currentPage === 'master.php' ? 'active' : '' ?>" href="master.php">
          <i class="bi bi-database-gear me-2"></i>Data Master
        </a>
        <?php endif; ?>
        <a class="nav-link <?= $currentPage === 'judul.php' ? 'active' : '' ?>" href="judul.php">
          <i class="bi bi-journal-text me-2"></i>Judul &amp; Skripsi
        </a>
        <?php if (in_array($user['role'], ['dosen', 'mahasiswa', 'admin', 'kaprodi'], true)): ?>
        <a class="nav-link <?= $currentPage === 'bimbingan.php' ? 'active' : '' ?>" href="bimbingan.php">
          <i class="bi bi-calendar2-check me-2"></i>Bimbingan
        </a>
        <a class="nav-link <?= $currentPage === 'validasi.php' ? 'active' : '' ?>" href="validasi.php">
          <i class="bi bi-patch-check me-2"></i>Validasi Instrumen
        </a>
        <a class="nav-link <?= $currentPage === 'sidang.php' ? 'active' : '' ?>" href="sidang.php">
          <i class="bi bi-award me-2"></i>Sidang &amp; Arsip
        </a>
        <?php endif; ?>
        <a class="nav-link <?= $currentPage === 'laporan.php' ? 'active' : '' ?>" href="laporan.php">
          <i class="bi bi-bar-chart-line me-2"></i>Laporan (JOIN)
        </a>
        <hr class="border-light border-opacity-25">
        <a class="nav-link text-warning" href="logout.php">
          <i class="bi bi-box-arrow-right me-2"></i>Logout
        </a>
      </nav>
    </aside>
    <?php endif; ?>

    <main class="<?= $user ? 'col-md-9 col-lg-10' : 'col-12' ?> p-4 main-content">
      <?php if ($user): ?>
      <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h4 class="mb-0 fw-bold text-dark"><?= e($pageTitle ?? 'Dashboard') ?></h4>
        <div class="text-muted small">
          <i class="bi bi-shield-lock me-1 text-success"></i>Koneksi DB: <code>simta_app</code> (Non-Root)
        </div>
      </div>
      <?php endif; ?>

      <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show no-print" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
      <?php endif; ?>
