-- =====================================================================
-- SIMTA-PRO: Sistem Informasi Manajemen Tugas Akhir dan Skripsi Program Studi
-- Skema basis data MySQL: 30 tabel (23 entitas + 7 tabel penghubung M:N)
-- Ternormalisasi sampai 3NF. Urutan pembuatan: tabel induk dulu, baru tabel anak.
-- Catatan: kolom tanggal_* di skrip ini sama dengan tgl_* pada gambar ERD.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS simta_pro
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE simta_pro;

-- ---------------------------------------------------------------------
-- A. TABEL MASTER (tanpa FK ke tabel lain)
-- ---------------------------------------------------------------------

CREATE TABLE program_studi (
  id_prodi     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_prodi   VARCHAR(100) NOT NULL,
  jenjang      VARCHAR(10)  NOT NULL,
  fakultas     VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_prodi),
  UNIQUE KEY uq_program_studi_nama (nama_prodi)
) ENGINE=InnoDB;

CREATE TABLE tahun_akademik (
  id_tahun      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  semester      ENUM('Ganjil','Genap') NOT NULL,
  tahun_ajaran  VARCHAR(9) NOT NULL,
  status_aktif  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_tahun),
  UNIQUE KEY uq_tahun_akademik (tahun_ajaran, semester)
) ENGINE=InnoDB;

CREATE TABLE pengguna (
  id_pengguna  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username     VARCHAR(50)  NOT NULL,
  password     VARCHAR(255) NOT NULL,
  role         ENUM('admin','kaprodi','dosen','mahasiswa') NOT NULL,
  PRIMARY KEY (id_pengguna),
  UNIQUE KEY uq_pengguna_username (username)
) ENGINE=InnoDB;

CREATE TABLE bidang_keahlian (
  id_bidang    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_bidang  VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_bidang),
  UNIQUE KEY uq_bidang_nama (nama_bidang)
) ENGINE=InnoDB;

CREATE TABLE ruangan (
  id_ruangan    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_ruangan  VARCHAR(50) NOT NULL,
  kapasitas     SMALLINT UNSIGNED NOT NULL,
  lokasi        VARCHAR(100) NULL,
  PRIMARY KEY (id_ruangan),
  UNIQUE KEY uq_ruangan_nama (nama_ruangan),
  CONSTRAINT chk_ruangan_kapasitas CHECK (kapasitas > 0)
) ENGINE=InnoDB;

CREATE TABLE jenis_instrumen (
  id_jenis_instrumen  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_jenis          VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_jenis_instrumen),
  UNIQUE KEY uq_jenis_instrumen_nama (nama_jenis)
) ENGINE=InnoDB;

CREATE TABLE jenis_sidang (
  id_jenis_sidang  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_sidang      VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_jenis_sidang),
  UNIQUE KEY uq_jenis_sidang_nama (nama_sidang)
) ENGINE=InnoDB;

CREATE TABLE jenis_syarat (
  id_syarat    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_syarat  VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_syarat),
  UNIQUE KEY uq_jenis_syarat_nama (nama_syarat)
) ENGINE=InnoDB;

CREATE TABLE komponen_penilaian (
  id_komponen    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_komponen  VARCHAR(100) NOT NULL,
  bobot          DECIMAL(5,2) NOT NULL,
  PRIMARY KEY (id_komponen),
  UNIQUE KEY uq_komponen_nama (nama_komponen),
  CONSTRAINT chk_komponen_bobot CHECK (bobot > 0 AND bobot <= 100)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- B. PENGGUNA: DOSEN, MAHASISWA, NOTIFIKASI
-- ---------------------------------------------------------------------

CREATE TABLE dosen (
  nidn             VARCHAR(10)  NOT NULL,
  id_pengguna      INT UNSIGNED NOT NULL,
  id_prodi         INT UNSIGNED NOT NULL,
  nama             VARCHAR(100) NOT NULL,
  email            VARCHAR(100) NOT NULL,
  kuota_bimbingan  TINYINT UNSIGNED NOT NULL DEFAULT 10,
  PRIMARY KEY (nidn),
  UNIQUE KEY uq_dosen_pengguna (id_pengguna),
  UNIQUE KEY uq_dosen_email (email),
  CONSTRAINT fk_dosen_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_dosen_prodi FOREIGN KEY (id_prodi)
    REFERENCES program_studi (id_prodi) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE mahasiswa (
  nim             VARCHAR(15)  NOT NULL,
  id_pengguna     INT UNSIGNED NOT NULL,
  id_prodi        INT UNSIGNED NOT NULL,
  nama            VARCHAR(100) NOT NULL,
  angkatan        YEAR NOT NULL,
  email           VARCHAR(100) NOT NULL,
  status_skripsi  ENUM('Belum mulai','Proses','Sidang','Lulus') NOT NULL DEFAULT 'Belum mulai',
  PRIMARY KEY (nim),
  UNIQUE KEY uq_mahasiswa_pengguna (id_pengguna),
  UNIQUE KEY uq_mahasiswa_email (email),
  CONSTRAINT fk_mahasiswa_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_mahasiswa_prodi FOREIGN KEY (id_prodi)
    REFERENCES program_studi (id_prodi) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE notifikasi (
  id_notifikasi  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna    INT UNSIGNED NOT NULL,
  pesan          VARCHAR(255) NOT NULL,
  tanggal_kirim  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_baca    TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_notifikasi),
  CONSTRAINT fk_notifikasi_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna (id_pengguna) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- C. JUDUL DAN SKRIPSI
-- ---------------------------------------------------------------------

CREATE TABLE pengajuan_judul (
  id_pengajuan       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nim                VARCHAR(15)  NOT NULL,
  topik              VARCHAR(150) NOT NULL,
  judul              VARCHAR(255) NOT NULL,
  abstrak            TEXT NULL,
  tanggal_pengajuan  DATE NOT NULL,
  status             ENUM('Diajukan','Disetujui','Ditolak') NOT NULL DEFAULT 'Diajukan',
  PRIMARY KEY (id_pengajuan),
  CONSTRAINT fk_pengajuan_mahasiswa FOREIGN KEY (nim)
    REFERENCES mahasiswa (nim) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE skripsi (
  id_skripsi     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengajuan   INT UNSIGNED NOT NULL,
  id_tahun       INT UNSIGNED NOT NULL,
  judul          VARCHAR(255) NOT NULL,
  tanggal_mulai  DATE NOT NULL,
  status         ENUM('Berjalan','Sidang','Selesai') NOT NULL DEFAULT 'Berjalan',
  PRIMARY KEY (id_skripsi),
  UNIQUE KEY uq_skripsi_pengajuan (id_pengajuan),
  CONSTRAINT fk_skripsi_pengajuan FOREIGN KEY (id_pengajuan)
    REFERENCES pengajuan_judul (id_pengajuan) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_skripsi_tahun FOREIGN KEY (id_tahun)
    REFERENCES tahun_akademik (id_tahun) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- D. BIMBINGAN
-- ---------------------------------------------------------------------

CREATE TABLE jadwal_bimbingan_dosen (
  id_jadwal_bimbingan  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nidn                 VARCHAR(10) NOT NULL,
  hari                 ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  jam_mulai            TIME NOT NULL,
  jam_selesai          TIME NOT NULL,
  kuota_harian         TINYINT UNSIGNED NOT NULL DEFAULT 5,
  PRIMARY KEY (id_jadwal_bimbingan),
  UNIQUE KEY uq_jadwal_bimbingan (nidn, hari, jam_mulai),
  CONSTRAINT fk_jadwal_bimbingan_dosen FOREIGN KEY (nidn)
    REFERENCES dosen (nidn) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_jadwal_bimbingan_jam CHECK (jam_selesai > jam_mulai)
) ENGINE=InnoDB;

CREATE TABLE booking_bimbingan (
  id_booking           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_jadwal_bimbingan  INT UNSIGNED NOT NULL,
  id_skripsi           INT UNSIGNED NOT NULL,
  tanggal_booking      DATE NOT NULL,
  status               ENUM('Menunggu','Disetujui','Ditolak','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (id_booking),
  UNIQUE KEY uq_booking (id_jadwal_bimbingan, id_skripsi, tanggal_booking),
  CONSTRAINT fk_booking_jadwal FOREIGN KEY (id_jadwal_bimbingan)
    REFERENCES jadwal_bimbingan_dosen (id_jadwal_bimbingan) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_booking_skripsi FOREIGN KEY (id_skripsi)
    REFERENCES skripsi (id_skripsi) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE logbook_bimbingan (
  id_logbook         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_booking         INT UNSIGNED NOT NULL,
  catatan            TEXT NOT NULL,
  progres_bab        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  tanggal_bimbingan  DATE NOT NULL,
  PRIMARY KEY (id_logbook),
  UNIQUE KEY uq_logbook_booking (id_booking),
  CONSTRAINT fk_logbook_booking FOREIGN KEY (id_booking)
    REFERENCES booking_bimbingan (id_booking) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_logbook_bab CHECK (progres_bab BETWEEN 0 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- E. VALIDASI INSTRUMEN
-- ---------------------------------------------------------------------

CREATE TABLE pengajuan_validasi (
  id_validasi         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_skripsi          INT UNSIGNED NOT NULL,
  id_jenis_instrumen  INT UNSIGNED NOT NULL,
  tanggal_pengajuan   DATE NOT NULL,
  status              ENUM('Diajukan','Diproses','Selesai') NOT NULL DEFAULT 'Diajukan',
  PRIMARY KEY (id_validasi),
  CONSTRAINT fk_validasi_skripsi FOREIGN KEY (id_skripsi)
    REFERENCES skripsi (id_skripsi) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_validasi_jenis FOREIGN KEY (id_jenis_instrumen)
    REFERENCES jenis_instrumen (id_jenis_instrumen) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE dokumen_instrumen (
  id_dokumen      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_validasi     INT UNSIGNED NOT NULL,
  nama_file       VARCHAR(255) NOT NULL,
  file_path       VARCHAR(255) NOT NULL,
  tanggal_unggah  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_dokumen),
  CONSTRAINT fk_dokumen_validasi FOREIGN KEY (id_validasi)
    REFERENCES pengajuan_validasi (id_validasi) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- F. SIDANG DAN ARSIP
-- ---------------------------------------------------------------------

CREATE TABLE pendaftaran_sidang (
  id_pendaftaran   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_skripsi       INT UNSIGNED NOT NULL,
  id_jenis_sidang  INT UNSIGNED NOT NULL,
  tanggal_daftar   DATE NOT NULL,
  status           ENUM('Diajukan','Terverifikasi','Ditolak','Dijadwalkan') NOT NULL DEFAULT 'Diajukan',
  PRIMARY KEY (id_pendaftaran),
  CONSTRAINT fk_pendaftaran_skripsi FOREIGN KEY (id_skripsi)
    REFERENCES skripsi (id_skripsi) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pendaftaran_jenis FOREIGN KEY (id_jenis_sidang)
    REFERENCES jenis_sidang (id_jenis_sidang) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE jadwal_sidang (
  id_jadwal_sidang  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pendaftaran    INT UNSIGNED NOT NULL,
  id_ruangan        INT UNSIGNED NOT NULL,
  tanggal           DATE NOT NULL,
  jam_mulai         TIME NOT NULL,
  jam_selesai       TIME NOT NULL,
  PRIMARY KEY (id_jadwal_sidang),
  UNIQUE KEY uq_jadwal_sidang_pendaftaran (id_pendaftaran),
  CONSTRAINT fk_jadwal_sidang_pendaftaran FOREIGN KEY (id_pendaftaran)
    REFERENCES pendaftaran_sidang (id_pendaftaran) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_jadwal_sidang_ruangan FOREIGN KEY (id_ruangan)
    REFERENCES ruangan (id_ruangan) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_jadwal_sidang_jam CHECK (jam_selesai > jam_mulai)
) ENGINE=InnoDB;

CREATE TABLE revisi_sidang (
  id_revisi         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_jadwal_sidang  INT UNSIGNED NOT NULL,
  catatan           TEXT NOT NULL,
  tanggal           DATE NOT NULL,
  status_acc        ENUM('Belum','ACC') NOT NULL DEFAULT 'Belum',
  PRIMARY KEY (id_revisi),
  CONSTRAINT fk_revisi_jadwal FOREIGN KEY (id_jadwal_sidang)
    REFERENCES jadwal_sidang (id_jadwal_sidang) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE arsip_skripsi_final (
  id_arsip          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_skripsi        INT UNSIGNED NOT NULL,
  file_naskah       VARCHAR(255) NOT NULL,
  abstrak_akhir     TEXT NOT NULL,
  tanggal_yudisium  DATE NOT NULL,
  PRIMARY KEY (id_arsip),
  UNIQUE KEY uq_arsip_skripsi (id_skripsi),
  CONSTRAINT fk_arsip_skripsi FOREIGN KEY (id_skripsi)
    REFERENCES skripsi (id_skripsi) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- G. TABEL PENGHUBUNG RELASI MANY-TO-MANY (7 tabel)
-- ---------------------------------------------------------------------

CREATE TABLE dosen_bidang_keahlian (
  nidn              VARCHAR(10)  NOT NULL,
  id_bidang         INT UNSIGNED NOT NULL,
  tingkat_keahlian  ENUM('Dasar','Menengah','Ahli') NOT NULL DEFAULT 'Menengah',
  PRIMARY KEY (nidn, id_bidang),
  CONSTRAINT fk_dbk_dosen FOREIGN KEY (nidn)
    REFERENCES dosen (nidn) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_dbk_bidang FOREIGN KEY (id_bidang)
    REFERENCES bidang_keahlian (id_bidang) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE judul_bidang (
  id_pengajuan  INT UNSIGNED NOT NULL,
  id_bidang     INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_pengajuan, id_bidang),
  CONSTRAINT fk_judul_bidang_pengajuan FOREIGN KEY (id_pengajuan)
    REFERENCES pengajuan_judul (id_pengajuan) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_judul_bidang_bidang FOREIGN KEY (id_bidang)
    REFERENCES bidang_keahlian (id_bidang) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pembimbing_skripsi (
  id_skripsi         INT UNSIGNED NOT NULL,
  nidn               VARCHAR(10)  NOT NULL,
  peran              ENUM('Pembimbing 1','Pembimbing 2') NOT NULL,
  tanggal_penetapan  DATE NOT NULL,
  PRIMARY KEY (id_skripsi, nidn),
  UNIQUE KEY uq_pembimbing_peran (id_skripsi, peran),
  CONSTRAINT fk_pembimbing_skripsi FOREIGN KEY (id_skripsi)
    REFERENCES skripsi (id_skripsi) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pembimbing_dosen FOREIGN KEY (nidn)
    REFERENCES dosen (nidn) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE hasil_validasi (
  id_validasi     INT UNSIGNED NOT NULL,
  nidn            VARCHAR(10)  NOT NULL,
  skor_kelayakan  DECIMAL(5,2) NULL,
  catatan_revisi  TEXT NULL,
  status          ENUM('Menunggu','Layak','Layak dengan revisi','Tidak layak') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (id_validasi, nidn),
  CONSTRAINT fk_hasil_validasi_pengajuan FOREIGN KEY (id_validasi)
    REFERENCES pengajuan_validasi (id_validasi) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_hasil_validasi_dosen FOREIGN KEY (nidn)
    REFERENCES dosen (nidn) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_hasil_validasi_skor CHECK (skor_kelayakan IS NULL OR skor_kelayakan BETWEEN 0 AND 100)
) ENGINE=InnoDB;

CREATE TABLE dewan_penguji (
  id_jadwal_sidang  INT UNSIGNED NOT NULL,
  nidn              VARCHAR(10)  NOT NULL,
  peran             ENUM('Ketua','Penguji 1','Penguji 2','Penguji 3') NOT NULL,
  PRIMARY KEY (id_jadwal_sidang, nidn),
  UNIQUE KEY uq_dewan_penguji_peran (id_jadwal_sidang, peran),
  CONSTRAINT fk_penguji_jadwal FOREIGN KEY (id_jadwal_sidang)
    REFERENCES jadwal_sidang (id_jadwal_sidang) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_penguji_dosen FOREIGN KEY (nidn)
    REFERENCES dosen (nidn) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE berkas_syarat_mahasiswa (
  id_pendaftaran     INT UNSIGNED NOT NULL,
  id_syarat          INT UNSIGNED NOT NULL,
  file_path          VARCHAR(255) NOT NULL,
  status_verifikasi  ENUM('Menunggu','Valid','Tidak valid') NOT NULL DEFAULT 'Menunggu',
  tanggal_unggah     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pendaftaran, id_syarat),
  CONSTRAINT fk_berkas_pendaftaran FOREIGN KEY (id_pendaftaran)
    REFERENCES pendaftaran_sidang (id_pendaftaran) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_berkas_syarat FOREIGN KEY (id_syarat)
    REFERENCES jenis_syarat (id_syarat) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE nilai_sidang (
  id_jadwal_sidang  INT UNSIGNED NOT NULL,
  id_komponen       INT UNSIGNED NOT NULL,
  nidn              VARCHAR(10)  NOT NULL,
  skor              DECIMAL(5,2) NOT NULL,
  PRIMARY KEY (id_jadwal_sidang, id_komponen, nidn),
  CONSTRAINT fk_nilai_penguji FOREIGN KEY (id_jadwal_sidang, nidn)
    REFERENCES dewan_penguji (id_jadwal_sidang, nidn) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_nilai_komponen FOREIGN KEY (id_komponen)
    REFERENCES komponen_penilaian (id_komponen) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_nilai_skor CHECK (skor BETWEEN 0 AND 100)
) ENGINE=InnoDB;
