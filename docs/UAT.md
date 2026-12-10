# User Acceptance Test (UAT) — SIM Alat CSSD

UAT memastikan aplikasi **sesuai cara kerja nyata** di CSSD dan unit. Yang menguji adalah **pengguna asli**
(petugas CSSD, perawat unit/IBS, admin), bukan pengembang. Test otomatis (`php artisan test`) sudah
memeriksa logikanya. UAT memeriksa apakah alurnya masuk akal dan mudah dipakai di lapangan.

## Persiapan

| Hal | Isi |
|---|---|
| Lingkungan | Server uji dengan data demo (`reset-demo-data.bat`), **bukan** database produksi |
| Akun | `admin@` / `cssd1@` / `cssd2@` / `ibs@` / `igd@` / `icu@rskemenkes.test`, sandi `password` |
| Perangkat | 1 PC (CSSD/Admin), 1 HP Android (unit, kamera scan), scanner barcode bila ada, printer label |
| Penguji | Minimal 1 petugas CSSD, 1 perawat IBS, 1 perawat unit lain (IGD/ICU), 1 admin |
| Pencatat | Anggota QA mengisi kolom **Hasil** dan **Catatan**, plus screenshot bila gagal |

**Cara mengisi:** tulis **L** (lulus) atau **G** (gagal) di kolom Hasil. Setiap G wajib punya catatan: apa yang
dilakukan, apa yang terjadi, apa yang diharapkan. Catat G sebagai GitHub Issue dengan label `uat`.

Kolom **Test otomatis** menunjukkan test yang sudah memeriksa logika skenario itu. Skenario tanpa test
otomatis (tanda –) hanya bisa dinilai manusia, misalnya kejelasan tampilan atau kenyamanan di HP.

---

## A. Unit / IBS (akun `ibs@`, lalu `igd@`)

| ID | Skenario & langkah | Hasil yang diharapkan | Test otomatis | Hasil | Catatan |
|---|---|---|---|---|---|
| U-01 | Login, buka **Dashboard** | Masuk dashboard unit sendiri. Kartu zona dan tabel alat berjalan tampil | `LoginTest`, `RoleAccessTest` | | |
| U-02 | **+ Buat Order**: pilih cara serah, isi deklarasi (Set/Barang + jumlah), unggah 1 foto, **Kirim Order** | Order DO-… muncul di **Order Saya** dengan status menunggu pendataan | `FullCycleTest::siklus_penuh…` | | |
| U-03 | Buat order tanpa deklarasi | Ditolak dengan pesan jelas | `FullCycleTest::order_tanpa_deklarasi_ditolak` | | |
| U-04 | Akun IGD: pilih "Diantar Petugas Unit" tanpa nama pengantar | Ditolak, diminta nama pengantar | `FullCycleTest::unit_yang_mengantar_sendiri…` | | |
| U-05 | Centang **Urgensi Pasien CITO**, isi jam dibutuhkan, kirim | Order bertanda CITO dan tampil paling atas di Order Masuk CSSD | – | | |
| U-06 | Buka detail order, klik **Batalkan Order** sebelum CSSD mendata | Wajib isi alasan; status jadi Dibatalkan | – | | |
| U-07 | Setelah CSSD mendata: buka detail order | **Rincian Pendataan CSSD** tampil berdampingan dengan **Deklarasi Anda Saat Kirim** | `DeclarationAllocationTest` | | |
| U-08 | **Penerimaan**: klik **Diterima** saat CSSD mengantar | Serah terima PU-… tertutup, paket pindah ke unit | `FullCycleTest::scan_terima…` | | |
| U-09 | **Scan Terima** dari HP: scan label tiap paket dengan kamera | Kamera terbuka, scan diterima, serah terima tertutup setelah semua discan | `FullCycleTest::scan_terima…` | | |
| U-10 | **Pendataan Alat di Unit**: scan label saat bungkus dibuka | Paket jadi "Sedang Dipakai" | `FullCycleTest::siklus_penuh…` | | |
| U-11 | Coba tandai dipakai paket yang sudah kedaluwarsa | Ditolak, ada arahan kirim balik ke CSSD | `SterilizationCycleTest::paket_kedaluwarsa…` | | |
| U-12 | Coba buka order / paket milik unit lain lewat URL | Ditolak (403) | `FullCycleTest::unit_lain_tidak_bisa…`, `PageRenderTest::nakes_tidak_bisa…` | | |
| U-13 | Klik **▶ Tur interaktif** di halaman Buat Order | Tur menyorot tiap bagian; ←/→/Esc bekerja; mudah dipahami perawat baru | `PageGuidePanelTest` | | |

## B. Petugas CSSD (akun `cssd1@`)

| ID | Skenario & langkah | Hasil yang diharapkan | Test otomatis | Hasil | Catatan |
|---|---|---|---|---|---|
| C-01 | **Order Masuk** → filter **Dijemput CSSD** | Daftar jemputan dengan lokasi tiap order; CITO di atas | – | | |
| C-02 | Buka order, **Isi dari deklarasi unit**, koreksi sesuai hitung fisik, **Simpan Pendataan** | Paket baru dibuat (1 baris jumlah N = N paket); unit dapat notifikasi | `DeclarationAllocationTest` | | |
| C-03 | Dashboard: **Mulai Cuci** → **Cuci Selesai → Mulai Pengeringan** → **Pengeringan Selesai** | Semua alat zona kotor pindah tahap sekaligus, tiap paket tercatat di riwayat | `FullCycleTest::siklus_penuh…` | | |
| C-04 | Cek kebersihan **tidak sesuai** di detail paket | Paket kembali ke pencucian, unit asal diberi tahu | `FullCycleTest::cek_kebersihan_gagal…` | | |
| C-05 | **Cetak Label** → **Cetak** di printer label asli | Label terbaca scanner setelah dicetak; ukuran pas di kemasan | `PageRenderTest::halaman_cetak_label…` | | |
| C-06 | **Siklus Mesin**: **Mulai Siklus**, masukkan paket lewat **Stasiun Scan** tahap Sterilisasi | Paket masuk siklus; paket beda metode ditolak | `SterilizationCycleTest::paket_ditolak_masuk_siklus…` | | |
| C-07 | **Mesin Selesai**, isi suhu/tekanan/lama/indikator, **Simpan Hasil** | Siklus lolos; tanggal steril & ED terisi dari jam masuk mesin | `SterilizationCycleTest::kedaluwarsa_dihitung…` | | |
| C-08 | Simpan hasil siklus dengan indikator **gagal** | Semua paket siklus ditarik (recall); unit yang sudah memegang paket diberi tahu | `SterilizationCycleTest::siklus_gagal_menarik…` | | |
| C-09 | Scan paket di tahap yang salah urutan | Ditolak dengan alasan; status tidak berubah | `FullCycleTest::scan_di_tahap_yang_salah…` | | |
| C-10 | Scan label yang sama dua kali | Tidak membuat riwayat ganda | `FullCycleTest::scan_ganda…` | | |
| C-11 | **Distribusi**: pilih unit, centang paket, **Serahkan Alat** | Nomor PU-… dibuat, unit dapat notifikasi | `FullCycleTest::siklus_penuh…` | | |
| C-12 | Paket kedaluwarsa di gudang → **Sterilisasi Ulang** | Paket tidak bisa diantar; kembali ke pengemasan | `SterilizationCycleTest::paket_kedaluwarsa…` | | |
| C-13 | **Ganti Barcode**: gabung beberapa paket bersih, **Buat Barcode Baru** | Paket baru dibuat; paket lama bertanda "Barcode Diganti" dan tertaut | – | | |
| C-14 | **Rekap Bulanan**: pilih bulan, **Unduh Excel (CSV)**, **Cetak / Simpan PDF** | Angka masuk akal dibanding catatan manual; CSV rapi di Excel; PDF tanpa menu | `MonthlyReportTest` | | |
| C-15 | Stasiun Scan dipakai sambil berdiri dengan sarung tangan (scanner/HP) | Tombol cukup besar, hasil scan jelas terbaca | – | | |

## C. Admin (akun `admin@`)

| ID | Skenario & langkah | Hasil yang diharapkan | Test otomatis | Hasil | Catatan |
|---|---|---|---|---|---|
| A-01 | **+ Tambah Unit**, kode yang sudah ada | Ditolak (kode tidak boleh kembar) | `MasterDataTest` | | |
| A-02 | **+ Tambah Set**, isi komposisi alat, **Simpan** | Komposisi tersimpan dan muncul di checklist CSSD | `MasterDataTest::set_alat_menyimpan…` | | |
| A-03 | **+ Tambah Pengguna** nakes tanpa unit | Ditolak; nakes wajib punya unit | `MasterDataTest::peran_selain_admin…` | | |
| A-04 | Nonaktifkan akun, lalu coba login dengan akun itu | Login ditolak; riwayat lama tetap ada | `LoginTest::akun_nonaktif…`, `RoleAccessTest` | | |
| A-05 | **Lokasi Pengambilan**: setujui / tolak permintaan lokasi dari unit | Lokasi yang disetujui muncul di form order unit | – | | |
| A-06 | Detail paket → **Koreksi Admin** tanpa alasan, lalu dengan alasan | Tanpa alasan ditolak; dengan alasan tercatat di **Koreksi Admin Terakhir** | `FullCycleTest::admin_bisa_mengoreksi…`, `…tanpa_alasan_ditolak` | | |
| A-07 | **Telusur Alat**: cari nomor siklus LD-… | Semua paket di siklus itu tampil (untuk recall) | – | | |
| A-08 | Salah sandi 5 kali | Login dibatasi sementara | `LoginTest::login_dibatasi…` | | |

## D. Umum (semua peran)

| ID | Skenario & langkah | Hasil yang diharapkan | Test otomatis | Hasil | Catatan |
|---|---|---|---|---|---|
| G-01 | Buka tiap halaman di HP (±390px) | Tidak ada geser ke samping; menu horizontal bisa digulir | – | | |
| G-02 | Panel **Panduan: …** di tiap halaman | Langkah sesuai nama tombol di layar; buka/tutup diingat | `PageGuidePanelTest` | | |
| G-03 | Notifikasi: klik **Buka**, lalu **Tandai semua dibaca** | Menuju halaman terkait; penghitung lonceng jadi 0 | `PageRenderTest::pusat_notifikasi…` | | |
| G-04 | Akses internet RS diputus, buka aplikasi | Tampilan & font tetap normal (aset di-host sendiri) | – | | |

---

## E. Pertanyaan yang perlu dijawab saat UAT

Dari `docs/ALUR_SISTEM.md` bagian 10. Tanyakan ke petugas CSSD dan tulis jawabannya di sini, lalu perbarui
dokumen alur.

| # | Pertanyaan | Jawaban CSSD | Tindak lanjut |
|---|---|---|---|
| 1 | Apakah metode sterilisasi tiap alat di **Katalog Alat** sudah benar? | | |
| 2 | Set berisi alat dengan metode berbeda: dipisah jadi paket sendiri, atau seluruh set ikut metode paling aman? | | |
| 3 | Kolom apa saja di lembar pencatatan siklus mesin yang dipakai sekarang? | | |
| 4 | Nama mesin sebenarnya di CSSD (ganti "Autoclave 1", "Plasma H2O2", "Etilen Oksida (EO)") | | |
| 5 | Angka apa yang biasa dilaporkan tiap bulan? Apakah **Rekap Bulanan** sudah mencakupnya? | | |

## F. Ringkasan hasil

| Bagian | Jumlah skenario | Lulus | Gagal | Penguji | Tanggal |
|---|---|---|---|---|---|
| A. Unit / IBS | 13 | | | | |
| B. Petugas CSSD | 15 | | | | |
| C. Admin | 8 | | | | |
| D. Umum | 4 | | | | |

**Kriteria diterima:** semua skenario keselamatan pasien lulus (U-11, C-04, C-07, C-08, C-09, C-12), dan
skenario lain yang gagal sudah tercatat sebagai Issue dengan rencana perbaikan.

Tanda tangan / persetujuan: ____________________ (Kepala Instalasi CSSD) · ____________________ (Ketua Tim)
