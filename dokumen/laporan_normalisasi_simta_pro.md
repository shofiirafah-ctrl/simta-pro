# Laporan Normalisasi Basis Data SIMTA-PRO (UNF → 1NF → 2NF → 3NF)

**Judul Sistem:** Sistem Informasi Manajemen Tugas Akhir dan Skripsi Program Studi (SIMTA-PRO)  
**Nama / NIM:** Shofi Irafah / 2501225 (Kelas A)  
**Basis Data:** `simta_pro` (30 Tabel: 23 Tabel Entitas + 7 Tabel Penghubung Many-to-Many)

---

## 1. Ringkasan Eksekutif (Untuk Pembukaan Presentasi)

Pada rancangan basis data **SIMTA-PRO**, seluruh kebutuhan data pada 8 proses bisnis tugas akhir (pengajuan judul, penetapan pembimbing, penjadwalan & logbook bimbingan, validasi instrumen, pendaftaran & jadwal sidang, penilaian, revisi, serta arsip final) telah dinormalisasi hingga **Bentuk Normal Ketiga (3NF)**.

Hasil akhir normalisasi menghasilkan **30 tabel** yang terbagi menjadi:
- **23 tabel entitas** (master, pengguna, dan transaksi utama).
- **7 tabel penghubung relasi *Many-to-Many* (M:N)**.

---

## 2. Ilustrasi Proses Normalisasi (UNF → 1NF → 2NF → 3NF)

Bagian ini berguna untuk menjelaskan *bagaimana* data awal yang masih menumpuk/berulang dipecah secara bertahap hingga menjadi 30 tabel 3NF.

### Tahap 0: Unnormalized Form (UNF)
Sebelum dinormalisasi, seluruh data skripsi dalam catatan manual prodi (seperti buku bimbingan, Google Form validasi, dan rekap nilai) berada dalam bentuk satu kumpulan data besar yang masih memiliki **atribut berulang (*repeating groups*)** dan **data ganda**:

> **Contoh UNF Data Skripsi & Bimbingan:**  
> `(nim, nama_mhs, nama_prodi, fakultas, topik, judul, daftar_bidang_keahlian, daftar_pembimbing, daftar_tgl_bimbingan, daftar_catatan_bimbingan, daftar_nilai_penguji)`

**Masalah pada UNF:**
1. Satu mahasiswa bisa memiliki lebih dari 1 bidang keahlian, 2 pembimbing, banyak catatan bimbingan, dan banyak nilai penguji (*repeating group*).
2. Data `nama_prodi` dan `fakultas` ditulis berulang-ulang di setiap baris mahasiswa.
3. Rentan anomali *insert*, *update*, dan *delete*.

---

### Tahap 1: First Normal Form (1NF)
**Syarat 1NF:**
1. Setiap sel bernilai **atomik** (tidak ada nilai ganda/daftar dipisah koma dalam 1 kolom).
2. Tidak ada **kelompok berulang (*repeating group*)**.
3. Setiap baris memiliki **Primary Key** yang unik.

**Tindakan yang dilakukan pada SIMTA-PRO:**
- Memecah atribut bernilai banyak (*multi-valued*) ke tabel terpisah:
  - Daftar bidang keahlian dosen/judul tidak disimpan sebagai teks dipisah koma, melainkan dipecah menjadi baris terpisah pada `dosen_bidang_keahlian` dan `judul_bidang`.
  - Riwayat bimbingan tidak disimpan dalam satu kolom catatan panjang, melainkan menjadi baris-baris pada `booking_bimbingan` dan `logbook_bimbingan`.
  - Nilai per penguji dan komponen rubrik dipecah menjadi baris atomik pada `nilai_sidang`.
  - Dokumen instrumen dan berkas syarat dipecah ke `dokumen_instrumen` dan `berkas_syarat_mahasiswa`.
- Setiap tabel diberikan **Primary Key** yang jelas (contoh: `nim`, `nidn`, `id_skripsi`, atau *composite PK* seperti `(id_skripsi, nidn)` pada `pembimbing_skripsi`).

---

### Tahap 2: Second Normal Form (2NF)
**Syarat 2NF:**
1. Sudah memenuhi **1NF**.
2. Tidak ada **ketergantungan parsial (*partial dependency*)**, yaitu seluruh atribut bukan kunci harus bergantung penuh pada **keseluruhan** Primary Key (sangat penting pada tabel dengan *Composite Primary Key*).

**Contoh Penerapan 2NF pada SIMTA-PRO:**
- Pada relasi **Dosen membimbing Skripsi** (`pembimbing_skripsi`) dengan *Composite PK* `(id_skripsi, nidn)`:
  - Atribut `judul_skripsi` hanya bergantung pada `id_skripsi` (parsial), sedangkan `nama_dosen` hanya bergantung pada `nidn` (parsial).
  - Oleh karena itu, `judul` tetap di tabel `skripsi` (kunci `id_skripsi`), `nama` tetap di tabel `dosen` (kunci `nidn`), dan di `pembimbing_skripsi` hanya disimpan `peran` dan `tanggal_penetapan` yang memang bergantung penuh pada pasangan `(id_skripsi, nidn)`.
- Pada relasi **Penilaian Sidang** (`nilai_sidang`) dengan *Composite PK* `(id_jadwal_sidang, id_komponen, nidn)`:
  - `nama_komponen` dan `bobot` hanya bergantung pada `id_komponen`, sehingga dipisah ke tabel `komponen_penilaian`.
  - `nilai_sidang` hanya menyimpan `skor` yang bergantung penuh pada kombinasi jadwal sidang, komponen penilaian, dan dosen penguji.
- Pola yang sama berlaku pada `dosen_bidang_keahlian`, `hasil_validasi`, `dewan_penguji`, dan `berkas_syarat_mahasiswa`.

---

### Tahap 3: Third Normal Form (3NF)
**Syarat 3NF:**
1. Sudah memenuhi **2NF**.
2. Tidak ada **ketergantungan transitif (*transitive dependency*)**, yaitu atribut bukan kunci tidak boleh bergantung pada atribut bukan kunci lainnya (`PK → A → B`).

**Contoh Penerapan 3NF pada SIMTA-PRO:**
1. **Pemisahan `program_studi` dari `mahasiswa` dan `dosen`:**
   - Jika `nama_prodi`, `jenjang`, dan `fakultas` ditaruh di tabel `mahasiswa`, terjadi ketergantungan transitif: `nim → id_prodi → (nama_prodi, jenjang, fakultas)`.
   - Maka dibuat tabel master `program_studi`, sedangkan `mahasiswa` dan `dosen` cukup menyimpan Foreign Key `id_prodi`.
2. **Pemisahan `tahun_akademik` dari `skripsi`:**
   - `semester`, `tahun_ajaran`, dan `status_aktif` dipisah ke tabel `tahun_akademik`; tabel `skripsi` hanya menyimpan `id_tahun`.
3. **Pemisahan `pengguna` dari `mahasiswa` dan `dosen`:**
   - Data autentikasi (`username`, `password`, `role`) dipisah ke tabel `pengguna` agar `admin`, `kaprodi`, `dosen`, dan `mahasiswa` login melalui satu entitas akun yang seragam tanpa atribut kosong (`NULL`).
4. **Pemisahan `ruangan` dari `jadwal_sidang`:**
   - `kapasitas` dan `lokasi` bergantung pada `id_ruangan`, bukan pada `id_jadwal_sidang`, sehingga dipisah ke tabel `ruangan`.
5. **Pemisahan `jenis_instrumen`, `jenis_sidang`, dan `jenis_syarat`:**
   - Nama jenis disimpan di tabel referensi masing-masing agar tidak terjadi duplikasi teks dan ketergantungan transitif pada tabel transaksi.

---

## 3. Verifikasi 3NF untuk Seluruh 30 Tabel

| Kelompok | Nama Tabel | Primary Key | Keterangan Pembuktian 3NF |
|---|---|---|---|
| **A. Master** | `program_studi` | `id_prodi` | Semua atribut (`nama_prodi`, `jenjang`, `fakultas`) bergantung langsung pada `id_prodi` / candidate key `nama_prodi`. |
| | `tahun_akademik` | `id_tahun` | `semester`, `tahun_ajaran`, `status_aktif` bergantung langsung pada `id_tahun`. |
| | `pengguna` | `id_pengguna` | `username` (unik), `password`, `role` bergantung pada `id_pengguna`. |
| | `bidang_keahlian` | `id_bidang` | Hanya menyimpan `nama_bidang` (unik) yang bergantung pada `id_bidang`. |
| | `ruangan` | `id_ruangan` | `nama_ruangan` (unik), `kapasitas`, `lokasi` bergantung langsung pada `id_ruangan`. |
| | `jenis_instrumen` | `id_jenis_instrumen` | `nama_jenis` (unik) bergantung langsung pada `id_jenis_instrumen`. |
| | `jenis_sidang` | `id_jenis_sidang` | `nama_sidang` (unik) bergantung langsung pada `id_jenis_sidang`. |
| | `jenis_syarat` | `id_syarat` | `nama_syarat` (unik) bergantung langsung pada `id_syarat`. |
| | `komponen_penilaian` | `id_komponen` | `nama_komponen` (unik) dan `bobot` bergantung langsung pada `id_komponen`. |
| **B. Pengguna** | `dosen` | `nidn` | `nama`, `email`, `kuota_bimbingan`, `id_pengguna`, `id_prodi` bergantung penuh pada `nidn`; detail prodi & akun dipisah. |
| | `mahasiswa` | `nim` | `nama`, `angkatan`, `email`, `status_skripsi`, `id_pengguna`, `id_prodi` bergantung penuh pada `nim`; detail prodi & akun dipisah. |
| | `notifikasi` | `id_notifikasi` | `id_pengguna`, `pesan`, `tanggal_kirim`, `status_baca` bergantung pada `id_notifikasi`. |
| **C. Judul & Skripsi** | `pengajuan_judul` | `id_pengajuan` | `nim`, `topik`, `judul`, `abstrak`, `tanggal_pengajuan`, `status` bergantung pada `id_pengajuan`. |
| | `skripsi` | `id_skripsi` | `id_pengajuan`, `id_tahun`, `judul`, `tanggal_mulai`, `status` bergantung pada `id_skripsi`. |
| **D. Bimbingan** | `jadwal_bimbingan_dosen` | `id_jadwal_bimbingan` | `nidn`, `hari`, `jam_mulai`, `jam_selesai`, `kuota_harian` bergantung pada PK. |
| | `booking_bimbingan` | `id_booking` | `id_jadwal_bimbingan`, `id_skripsi`, `tanggal_booking`, `status` bergantung pada PK. |
| | `logbook_bimbingan` | `id_logbook` | `id_booking` (unik), `catatan`, `progres_bab`, `tanggal_bimbingan` bergantung pada PK. |
| **E. Validasi** | `pengajuan_validasi` | `id_validasi` | `id_skripsi`, `id_jenis_instrumen`, `tanggal_pengajuan`, `status` bergantung pada PK. |
| | `dokumen_instrumen` | `id_dokumen` | `id_validasi`, `nama_file`, `file_path`, `tanggal_unggah` bergantung pada PK. |
| **F. Sidang & Arsip** | `pendaftaran_sidang` | `id_pendaftaran` | `id_skripsi`, `id_jenis_sidang`, `tanggal_daftar`, `status` bergantung pada PK. |
| | `jadwal_sidang` | `id_jadwal_sidang` | `id_pendaftaran` (unik), `id_ruangan`, `tanggal`, `jam_mulai`, `jam_selesai` bergantung pada PK. |
| | `revisi_sidang` | `id_revisi` | `id_jadwal_sidang`, `catatan`, `tanggal`, `status_acc` bergantung pada PK. |
| | `arsip_skripsi_final` | `id_arsip` | `id_skripsi` (unik), `file_naskah`, `abstrak_akhir`, `tanggal_yudisium` bergantung pada PK. |
| **G. Relasi M:N** | `dosen_bidang_keahlian` | `(nidn, id_bidang)` | `tingkat_keahlian` bergantung penuh pada kombinasi dosen dan bidang keahlian. |
| | `judul_bidang` | `(id_pengajuan, id_bidang)` | Seluruh kolom merupakan kunci (*all-key*), otomatis memenuhi 3NF. |
| | `pembimbing_skripsi` | `(id_skripsi, nidn)` | `peran` dan `tanggal_penetapan` bergantung penuh pada pasangan skripsi dan dosen. |
| | `hasil_validasi` | `(id_validasi, nidn)` | `skor_kelayakan`, `catatan_revisi`, `status` bergantung penuh pada pasangan validasi dan validator. |
| | `dewan_penguji` | `(id_jadwal_sidang, nidn)` | `peran` bergantung penuh pada pasangan jadwal sidang dan dosen penguji. |
| | `berkas_syarat_mahasiswa` | `(id_pendaftaran, id_syarat)` | `file_path`, `status_verifikasi`, `tanggal_unggah` bergantung penuh pada pasangan pendaftaran dan jenis syarat. |
| | `nilai_sidang` | `(id_jadwal_sidang, id_komponen, nidn)` | `skor` bergantung penuh pada ketiga kunci (jadwal, komponen rubrik, dan dosen penguji). |

---

## 4. Antisipasi Pertanyaan Dosen/Asisten Saat Presentasi

1. **Kenapa kolom `judul` ada di tabel `pengajuan_judul` sekaligus di tabel `skripsi`? Apakah tidak redundan?**  
   *Jawaban:* **Tidak redundan**, karena keduanya punya makna bisnis yang berbeda. `pengajuan_judul.judul` adalah **judul usulan awal** mahasiswa (bisa berstatus *Ditolak* atau direvisi), sedangkan `skripsi.judul` adalah **judul resmi yang disahkan** oleh Kaprodi/pembimbing dan bisa berubah setelah seminar proposal.

2. **Kenapa tabel `booking_bimbingan` dan `logbook_bimbingan` dipisah, padahal relasinya 1:1?**  
   *Jawaban:* Karena siklus hidup datanya berbeda dan untuk menghindari banyak nilai `NULL`. Saat mahasiswa melakukan *booking*, catatan bimbingan dan progres bab belum ada. Jika digabung, baris yang statusnya masih *Menunggu* atau *Dibatalkan* akan memiliki kolom `catatan` dan `progres_bab` yang kosong (`NULL`).

3. **Kenapa `nilai_sidang` memiliki Foreign Key gabungan `(id_jadwal_sidang, nidn)` ke `dewan_penguji`?**  
   *Jawaban:* Untuk menjaga **integritas referensial**. Hanya dosen yang benar-benar terdaftar sebagai anggota `dewan_penguji` pada jadwal sidang tersebut yang bisa menginputkan nilai pada `nilai_sidang`.
