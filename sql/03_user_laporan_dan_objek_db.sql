-- =====================================================================
-- SIMTA-PRO: Tahap Lanjutan Basis Data
-- Mencakup Ketentuan Proposal Halaman 2:
--   No. 8 : User MySQL khusus (bukan root)
--   No. 7 : Minimal 3 laporan menggunakan JOIN dan fungsi agregat
--   No. 9 : Nilai tambah (VIEW, TRIGGER, STORED PROCEDURE)
--
-- Catatan: Jalankan file ini di phpMyAdmin sebagai user root (sekali saja)
-- pada database simta_pro.
-- =====================================================================

USE simta_pro;

-- ---------------------------------------------------------------------
-- 1. KETENTUAN NO. 8: USER MYSQL KHUSUS (BUKAN ROOT)
-- ---------------------------------------------------------------------
-- Dibuat untuk localhost dan 127.0.0.1 agar koneksi aplikasi web lancar.
-- Hak akses dibatasi hanya ke database simta_pro (prinsip least privilege).

CREATE USER IF NOT EXISTS 'simta_app'@'localhost' IDENTIFIED BY 'SimtaPro2026!';
CREATE USER IF NOT EXISTS 'simta_app'@'127.0.0.1' IDENTIFIED BY 'SimtaPro2026!';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
  ON simta_pro.* TO 'simta_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW
  ON simta_pro.* TO 'simta_app'@'127.0.0.1';

FLUSH PRIVILEGES;

-- ---------------------------------------------------------------------
-- 2. KETENTUAN NO. 7 & NO. 9: 4 LAPORAN (JOIN + AGREGAT) SEBAGAI VIEW
-- ---------------------------------------------------------------------

-- Laporan 1: Rekap Beban Bimbingan per Dosen vs Kuota Bimbingan
CREATE OR REPLACE VIEW v_laporan_beban_dosen AS
SELECT
  d.nidn,
  d.nama AS nama_dosen,
  d.kuota_bimbingan,
  COUNT(ps.id_skripsi) AS total_bimbingan,
  COALESCE(SUM(CASE WHEN s.status = 'Berjalan' THEN 1 ELSE 0 END), 0) AS sedang_berjalan,
  COALESCE(SUM(CASE WHEN s.status = 'Sidang' THEN 1 ELSE 0 END), 0) AS tahap_sidang,
  COALESCE(SUM(CASE WHEN s.status = 'Selesai' THEN 1 ELSE 0 END), 0) AS telah_selesai,
  (d.kuota_bimbingan - COALESCE(SUM(CASE WHEN s.status IN ('Berjalan', 'Sidang') THEN 1 ELSE 0 END), 0)) AS sisa_kuota
FROM dosen d
LEFT JOIN pembimbing_skripsi ps ON d.nidn = ps.nidn
LEFT JOIN skripsi s ON ps.id_skripsi = s.id_skripsi
GROUP BY d.nidn, d.nama, d.kuota_bimbingan;

-- Laporan 2: Pemantauan Progres Bimbingan & Deteksi Mahasiswa Lama Tidak Bimbingan
CREATE OR REPLACE VIEW v_laporan_progres_bimbingan AS
SELECT
  m.nim,
  m.nama AS nama_mahasiswa,
  s.id_skripsi,
  s.judul,
  s.status AS status_skripsi,
  COUNT(lb.id_logbook) AS jumlah_bimbingan,
  COALESCE(MAX(lb.progres_bab), 0) AS bab_terakhir,
  MAX(lb.tanggal_bimbingan) AS tanggal_bimbingan_terakhir,
  DATEDIFF(CURDATE(), MAX(lb.tanggal_bimbingan)) AS hari_sejak_bimbingan_terakhir
FROM mahasiswa m
INNER JOIN pengajuan_judul pj ON m.nim = pj.nim AND pj.status = 'Disetujui'
INNER JOIN skripsi s ON pj.id_pengajuan = s.id_pengajuan
LEFT JOIN booking_bimbingan bb ON s.id_skripsi = bb.id_skripsi AND bb.status = 'Selesai'
LEFT JOIN logbook_bimbingan lb ON bb.id_booking = lb.id_booking
GROUP BY m.nim, m.nama, s.id_skripsi, s.judul, s.status;

-- Laporan 3: Rekap Nilai Akhir Sidang Berbobot per Mahasiswa
CREATE OR REPLACE VIEW v_laporan_nilai_sidang AS
SELECT
  js.id_jadwal_sidang,
  m.nim,
  m.nama AS nama_mahasiswa,
  jsg.nama_sidang,
  js.tanggal AS tanggal_sidang,
  COUNT(DISTINCT ns.nidn) AS jumlah_penilai,
  ROUND(AVG(ns.skor), 2) AS rata_rata_mentah,
  ROUND(SUM(ns.skor * kp.bobot / 100) / COUNT(DISTINCT ns.nidn), 2) AS nilai_akhir_berbobot
FROM jadwal_sidang js
INNER JOIN pendaftaran_sidang ps ON js.id_pendaftaran = ps.id_pendaftaran
INNER JOIN jenis_sidang jsg ON ps.id_jenis_sidang = jsg.id_jenis_sidang
INNER JOIN skripsi s ON ps.id_skripsi = s.id_skripsi
INNER JOIN pengajuan_judul pj ON s.id_pengajuan = pj.id_pengajuan
INNER JOIN mahasiswa m ON pj.nim = m.nim
INNER JOIN nilai_sidang ns ON js.id_jadwal_sidang = ns.id_jadwal_sidang
INNER JOIN komponen_penilaian kp ON ns.id_komponen = kp.id_komponen
GROUP BY js.id_jadwal_sidang, m.nim, m.nama, jsg.nama_sidang, js.tanggal;

-- Laporan 4: Rekap Kelulusan & Arsip Skripsi per Program Studi dan Tahun Akademik
CREATE OR REPLACE VIEW v_laporan_kelulusan_prodi AS
SELECT
  pr.nama_prodi,
  COALESCE(CONCAT(ta.tahun_ajaran, ' ', ta.semester), 'Belum Terdaftar') AS periode_akademik,
  COUNT(DISTINCT m.nim) AS total_mahasiswa,
  COUNT(DISTINCT asf.id_arsip) AS jumlah_lulus_terarsip,
  MIN(asf.tanggal_yudisium) AS yudisium_pertama,
  MAX(asf.tanggal_yudisium) AS yudisium_terakhir
FROM program_studi pr
INNER JOIN mahasiswa m ON pr.id_prodi = m.id_prodi
LEFT JOIN pengajuan_judul pj ON m.nim = pj.nim AND pj.status = 'Disetujui'
LEFT JOIN skripsi s ON pj.id_pengajuan = s.id_pengajuan
LEFT JOIN tahun_akademik ta ON s.id_tahun = ta.id_tahun
LEFT JOIN arsip_skripsi_final asf ON s.id_skripsi = asf.id_skripsi
GROUP BY pr.id_prodi, pr.nama_prodi, ta.id_tahun, ta.tahun_ajaran, ta.semester;

-- ---------------------------------------------------------------------
-- 3. KETENTUAN NO. 9 (NILAI TAMBAH): TRIGGER & STORED PROCEDURE
-- ---------------------------------------------------------------------

DELIMITER $$

-- Trigger 1: Kirim notifikasi otomatis saat status pengajuan_judul berubah
DROP TRIGGER IF EXISTS trg_after_pengajuan_judul_update$$
CREATE TRIGGER trg_after_pengajuan_judul_update
AFTER UPDATE ON pengajuan_judul
FOR EACH ROW
BEGIN
  DECLARE v_id_pengguna INT UNSIGNED;

  IF OLD.status <> NEW.status AND NEW.status IN ('Disetujui', 'Ditolak') THEN
    SELECT id_pengguna INTO v_id_pengguna
    FROM mahasiswa
    WHERE nim = NEW.nim
    LIMIT 1;

    IF v_id_pengguna IS NOT NULL THEN
      INSERT INTO notifikasi (id_pengguna, pesan)
      VALUES (
        v_id_pengguna,
        CONCAT('Pengajuan judul "', LEFT(NEW.judul, 120), '" berstatus: ', NEW.status, '.')
      );
    END IF;
  END IF;
END$$

-- Trigger 2: Sinkronkan status skripsi & mahasiswa saat arsip final diunggah
DROP TRIGGER IF EXISTS trg_after_arsip_skripsi_insert$$
CREATE TRIGGER trg_after_arsip_skripsi_insert
AFTER INSERT ON arsip_skripsi_final
FOR EACH ROW
BEGIN
  UPDATE skripsi
  SET status = 'Selesai'
  WHERE id_skripsi = NEW.id_skripsi;

  UPDATE mahasiswa m
  INNER JOIN pengajuan_judul pj ON m.nim = pj.nim
  INNER JOIN skripsi s ON pj.id_pengajuan = s.id_pengajuan
  SET m.status_skripsi = 'Lulus'
  WHERE s.id_skripsi = NEW.id_skripsi;
END$$

-- Stored Procedure: Proses Kaprodi menyetujui pengajuan judul + menetapkan 2 pembimbing
DROP PROCEDURE IF EXISTS sp_setujui_pengajuan_judul$$
CREATE PROCEDURE sp_setujui_pengajuan_judul (
  IN p_id_pengajuan INT UNSIGNED,
  IN p_id_tahun     INT UNSIGNED,
  IN p_nidn_p1      VARCHAR(10),
  IN p_nidn_p2      VARCHAR(10)
)
BEGIN
  DECLARE v_judul      VARCHAR(255);
  DECLARE v_nim        VARCHAR(15);
  DECLARE v_id_skripsi INT UNSIGNED;

  START TRANSACTION;

  SELECT judul, nim
  INTO v_judul, v_nim
  FROM pengajuan_judul
  WHERE id_pengajuan = p_id_pengajuan
  LIMIT 1;

  UPDATE pengajuan_judul
  SET status = 'Disetujui'
  WHERE id_pengajuan = p_id_pengajuan;

  INSERT INTO skripsi (id_pengajuan, id_tahun, judul, tanggal_mulai, status)
  VALUES (p_id_pengajuan, p_id_tahun, v_judul, CURDATE(), 'Berjalan');

  SET v_id_skripsi = LAST_INSERT_ID();

  INSERT INTO pembimbing_skripsi (id_skripsi, nidn, peran, tanggal_penetapan)
  VALUES
    (v_id_skripsi, p_nidn_p1, 'Pembimbing 1', CURDATE()),
    (v_id_skripsi, p_nidn_p2, 'Pembimbing 2', CURDATE());

  UPDATE mahasiswa
  SET status_skripsi = 'Proses'
  WHERE nim = v_nim;

  COMMIT;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- 4. CONTOH QUERY PENGUJIAN LAPORAN (JALANKAN DI TAB SQL PHPMYADMIN)
-- ---------------------------------------------------------------------
-- SELECT * FROM v_laporan_beban_dosen ORDER BY total_bimbingan DESC;
-- SELECT * FROM v_laporan_progres_bimbingan ORDER BY hari_sejak_bimbingan_terakhir DESC;
-- SELECT * FROM v_laporan_nilai_sidang ORDER BY nilai_akhir_berbobot DESC;
-- SELECT * FROM v_laporan_kelulusan_prodi;
