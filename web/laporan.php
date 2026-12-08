<?php
require_once __DIR__ . '/includes/init.php';
$user = requireLogin();
$pdo = getPDO();

$bebanDosen = $pdo->query('SELECT * FROM v_laporan_beban_dosen ORDER BY total_bimbingan DESC, nama_dosen ASC')->fetchAll();
$progresBimbingan = $pdo->query('SELECT * FROM v_laporan_progres_bimbingan ORDER BY hari_sejak_bimbingan_terakhir DESC')->fetchAll();
$nilaiSidang = $pdo->query('SELECT * FROM v_laporan_nilai_sidang ORDER BY nilai_akhir_berbobot DESC')->fetchAll();
$kelulusanProdi = $pdo->query('SELECT * FROM v_laporan_kelulusan_prodi')->fetchAll();

$pageTitle = 'Laporan Basis Data (JOIN & Fungsi Agregat)';
require_once __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <div class="text-muted small">Sumber data: 4 SQL View (<code>v_laporan_*</code>) yang menggabungkan tabel dengan <code>JOIN</code> &amp; fungsi agregat (<code>COUNT</code>, <code>SUM</code>, <code>AVG</code>, <code>MIN</code>, <code>MAX</code>).</div>
  <button onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Cetak Laporan</button>
</div>

<div class="card p-4 mb-4">
  <h5 class="fw-bold mb-3">1. Rekap Beban Bimbingan per Dosen (<code>v_laporan_beban_dosen</code>)</h5>
  <div class="table-responsive">
    <table class="table table-sm table-bordered table-hover mb-0">
      <thead class="table-light">
        <tr><th>NIDN</th><th>Nama Dosen</th><th>Kuota</th><th>Total</th><th>Berjalan</th><th>Sidang</th><th>Selesai</th><th>Sisa Kuota</th></tr>
      </thead>
      <tbody>
        <?php foreach ($bebanDosen as $r): ?>
        <tr>
          <td><code><?= e($r['nidn']) ?></code></td>
          <td><?= e($r['nama_dosen']) ?></td>
          <td><?= $r['kuota_bimbingan'] ?></td>
          <td class="fw-bold"><?= $r['total_bimbingan'] ?></td>
          <td><?= $r['sedang_berjalan'] ?></td>
          <td><?= $r['tahap_sidang'] ?></td>
          <td><?= $r['telah_selesai'] ?></td>
          <td><span class="badge bg-<?= $r['sisa_kuota'] > 0 ? 'success' : 'danger' ?>"><?= $r['sisa_kuota'] ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card p-4 mb-4">
  <h5 class="fw-bold mb-3">2. Pemantauan Progres &amp; Deteksi Lama Tidak Bimbingan (<code>v_laporan_progres_bimbingan</code>)</h5>
  <div class="table-responsive">
    <table class="table table-sm table-bordered table-hover mb-0">
      <thead class="table-light">
        <tr><th>NIM</th><th>Nama Mahasiswa</th><th>Status</th><th>Jml Bimbingan</th><th>Bab Terakhir</th><th>Bimbingan Terakhir</th><th>Selisih Hari</th></tr>
      </thead>
      <tbody>
        <?php foreach ($progresBimbingan as $r): ?>
        <tr>
          <td><code><?= e($r['nim']) ?></code></td>
          <td><?= e($r['nama_mahasiswa']) ?></td>
          <td><span class="badge bg-secondary"><?= e($r['status_skripsi']) ?></span></td>
          <td><?= $r['jumlah_bimbingan'] ?></td>
          <td>Bab <?= $r['bab_terakhir'] ?></td>
          <td><?= e($r['tanggal_bimbingan_terakhir'] ?: 'Belum pernah') ?></td>
          <td>
            <?php if ($r['hari_sejak_bimbingan_terakhir'] === null): ?>
              <span class="badge bg-warning text-dark">Belum ada logbook</span>
            <?php else: ?>
              <?= $r['hari_sejak_bimbingan_terakhir'] ?> hari
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card p-4 mb-4">
  <h5 class="fw-bold mb-3">3. Rekap Nilai Akhir Sidang Berbobot (<code>v_laporan_nilai_sidang</code>)</h5>
  <div class="table-responsive">
    <table class="table table-sm table-bordered table-hover mb-0">
      <thead class="table-light">
        <tr><th>NIM</th><th>Nama Mahasiswa</th><th>Jenis Sidang</th><th>Tanggal</th><th>Jml Penilai</th><th>Rata-rata Mentah</th><th>Nilai Akhir Berbobot</th></tr>
      </thead>
      <tbody>
        <?php foreach ($nilaiSidang as $r): ?>
        <tr>
          <td><code><?= e($r['nim']) ?></code></td>
          <td><?= e($r['nama_mahasiswa']) ?></td>
          <td><?= e($r['nama_sidang']) ?></td>
          <td><?= e($r['tanggal_sidang']) ?></td>
          <td><?= $r['jumlah_penilai'] ?> dosen</td>
          <td><?= $r['rata_rata_mentah'] ?></td>
          <td class="fw-bold text-primary"><?= $r['nilai_akhir_berbobot'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card p-4">
  <h5 class="fw-bold mb-3">4. Rekap Kelulusan &amp; Arsip per Program Studi (<code>v_laporan_kelulusan_prodi</code>)</h5>
  <div class="table-responsive">
    <table class="table table-sm table-bordered table-hover mb-0">
      <thead class="table-light">
        <tr><th>Program Studi</th><th>Periode Akademik</th><th>Total Mahasiswa</th><th>Lulus Terarsip</th><th>Yudisium Pertama</th><th>Yudisium Terakhir</th></tr>
      </thead>
      <tbody>
        <?php foreach ($kelulusanProdi as $r): ?>
        <tr>
          <td><?= e($r['nama_prodi']) ?></td>
          <td><?= e($r['periode_akademik']) ?></td>
          <td><?= $r['total_mahasiswa'] ?></td>
          <td class="fw-bold text-success"><?= $r['jumlah_lulus_terarsip'] ?></td>
          <td><?= e($r['yudisium_pertama'] ?: '-') ?></td>
          <td><?= e($r['yudisium_terakhir'] ?: '-') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
