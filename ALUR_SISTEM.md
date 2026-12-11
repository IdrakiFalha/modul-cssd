# Alur Sistem SIM Alat CSSD (RS Kemenkes Surabaya)

> **Catatan sinkronisasi (branch `simrs`, Des 2026):** dokumen ini menjelaskan alur versi batch
> (15 status, `ItemBatch`). Kode di branch `simrs` sudah memakai istilah **paket**, siklus mesin
> sterilisasi, dan deklarasi nama alat + jumlah. Alur terbaru ada di `docs/ALUR_SISTEM.md`.

Dokumen ini menjelaskan **alur operasional fisik alat medis** dan **pencatatan di perangkat lunak** pada aplikasi SIM Alat CSSD RS Kemenkes Surabaya sesuai implementasi kode saat ini (Fase 1 / MVP yang telah diselaraskan dengan alur 15 status dan 9 stasiun scan).

---

## 1. Istilah (Glosarium)

| Istilah | Arti | Contoh kode / referensi kode |
|---|---|---|
| **CSSD** | Central Sterile Supply Department: instalasi yang menerima alat kotor, mencuci, memeriksa kebersihan, mengemas, mensterilkan, dan mendistribusikan alat steril kembali ke unit. | `UnitType::Cssd` |
| **Unit** | Ruangan atau instalasi pemilik alat (mis. IBS, IGD, ICU, Rawat Inap, Poliklinik). | `IBS`, `IGD`, `ICU` |
| **Order (`DeliveryOrder`)** | Tiket pengiriman alat kotor dari unit ke CSSD. Unit hanya mencatat data pengiriman dasar (nama pengantar, waktu kirim, jumlah box, catatan), sedangkan rincian alat didata secara fisik oleh CSSD. | `DO-YYYYMMDD-0001` |
| **Pendataan (`OrderIntake`)** | Proses hitung dan pencatatan fisik isi kiriman oleh petugas CSSD melalui dua jalur: **Per Set** atau **Per Barang**. | `DeliveryOrderService::recordIntake()` |
| **Set Alat (`InstrumentSet`)** | Kumpulan beberapa jenis alat medis baku dalam satu paket set (mis. Set Bedah Minor, Set Laparotomi). Tiap set mendapat 1 label QR sendiri. | `SET-MINOR`, `SET-LAPARO` |
| **Alat Lepasan (`Item`)** | Alat medis satuan yang tidak termasuk set. Alat sejenis pada satu baris pendataan digabung dalam 1 batch berisi sejumlah `pcs`. | `ALT-001` |
| **Batch (`ItemBatch`)** | Satu unit pelacakan yang diwakili **satu label QR unik**. Berlaku untuk satu siklus sterilisasi dan menyimpan status posisi alat saat ini. | `CSSD-XXXXXXXX` |
| **Zona (`ZoneBucket`)** | Pengelompokan besar posisi batch untuk ringkasan dashboard: **Zona Kotor**, **Zona Bersih**, **Zona Steril** (termasuk stok di unit), dan **Tidak Aktif**. | `ZoneBucket` |
| **Stasiun Scan (`ScanStation`)** | Titik kerja fisik di CSSD tempat petugas memindai label QR (kamera HP/laptop, scanner fisik USB/Bluetooth, atau ketik manual). Satu stasiun memetakan langsung ke satu status tujuan. | 9 stasiun kerja |
| **Ganti Barcode (`BarcodeReplacement`)** | Penggantian label QR untuk dua kebutuhan: **Cetak Ulang Label** (1 lama -> 1 baru jika label rusak/hilang) atau **Rakit Jadi Set** (beberapa batch lepasan -> 1 batch set baru). Label lama ditutup dengan status `Barcode Diganti` dan tetap tertaut ke label baru. | `ItemBatchSupersession` |
| **Distribusi / Pickup (`Pickup`)** | Dokumen penyerahan satu atau lebih batch steril dari gudang CSSD kembali ke unit pemiliknya, baik **Diambil Unit** maupun **Diantar CSSD**. | `PU-YYYYMMDD-0001` |
| **Jejak Audit (`ItemBatchEvent`)** | Log permanen (*append-only*) setiap perpindahan status batch: status asal, status tujuan, petugas, waktu, stasiun/konteks, metode input, dan catatan. Tidak dapat diubah atau dihapus. | `ItemBatchEvent` |
| **Koreksi Admin (Override)** | Perubahan status manual oleh Admin di luar alur stasiun biasa (mis. koreksi salah scan, menandai alat hilang, atau dipensiunkan). Wajib mengisi alasan dan tercatat permanen dengan penanda `Override Admin`. | `is_admin_override = true` |

---

## 2. Peran & Hak Akses

| Peran | Ruang lingkup & tugas utama | Halaman yang dapat diakses |
|---|---|---|
| **Dokter / Perawat / Nakes (`nakes`)** | Membuat order pengiriman alat kotor, memantau status alat milik unitnya sendiri, mengonfirmasi penerimaan alat steril, dan menandai alat `Sedang Dipakai` (klik tombol atau scan kode QR). Tidak dapat melihat order atau batch milik unit lain. | `/unit`, `/unit/order`, `/unit/order/buat`, `/unit/order/{order}`, `/unit/pengambilan`, `/batch/{batch}` (khusus unitnya), `/notifikasi` |
| **Petugas CSSD (`cssd_staff`)** | Melihat antrean order masuk, melakukan pendataan fisik (`Per Set` / `Per Barang`), mencetak label QR, memindai batch di 9 stasiun scan, memproses keputusan QC (kemas ulang / cuci ulang), mengganti/merakit barcode, dan membuat distribusi ke unit. | `/cssd`, `/cssd/order`, `/cssd/order/{order}`, `/cssd/label`, `/cssd/scan`, `/cssd/ganti-barcode`, `/cssd/distribusi`, `/batch/{batch}`, `/notifikasi` |
| **Admin (`admin`)** | Mengelola seluruh master data (Unit, Katalog Alat, Set Alat, Pengguna), menelusuri jejak audit lintas unit, melakukan Koreksi Manual (Override) beralasan, serta memiliki akses ke seluruh area operasional CSSD. | `/admin`, `/admin/unit`, `/admin/alat`, `/admin/set-alat`, `/admin/pengguna`, `/admin/audit`, seluruh rute `/cssd/*`, `/batch/{batch}`, `/notifikasi` |

Aturan data master: **Unit, Katalog Alat, Set Alat, dan Pengguna tidak pernah dihapus permanen**, melainkan dinonaktifkan (`is_active = false`) agar seluruh riwayat order dan audit lama tetap utuh.

---

## 3. Alur Operasional Lengkap (Fisik & Software)

### 3.1 Tahap 1: Pengiriman Alat Kotor dari Unit

| Langkah | Kejadian fisik | Pelaku | Aksi di sistem | Perubahan status di sistem |
|---|---|---|---|---|
| **1** | Alat kotor dikumpulkan di unit ke dalam box pengiriman. | Nakes Unit | Buka **Order Kirim -> Buat Order** (`/unit/order/buat`), isi nama pengantar, waktu kirim, jumlah box, dan catatan opsional. | Order dibuat dengan status `Menunggu Pendataan CSSD` (`pending_cssd_intake`). |
| **2** | Jika terjadi salah input sebelum CSSD mendata, unit dapat membatalkan order. | Nakes Unit | Buka detail order (`/unit/order/{order}`) -> klik **Batalkan Order** dan isi alasan. | Order menjadi `Dibatalkan` (`cancelled`). |

Catatan: Rincian alat belum terlihat oleh unit sampai petugas CSSD selesai melakukan pendataan fisik.

---

### 3.2 Tahap 2: Penerimaan & Pendataan Fisik di CSSD

| Langkah | Kejadian fisik | Pelaku | Aksi di sistem | Perubahan status di sistem |
|---|---|---|---|---|
| **3** | Box alat kotor tiba di area penerimaan CSSD dan dihitung fisiknya per jenis. | Petugas CSSD | Buka **Order Masuk** (`/cssd/order`) -> pilih order -> klik **Data Isi** (`/cssd/order/{order}`). Tambahkan baris **Per Set** atau **Per Barang** beserta jumlah dan catatan. | Setelah klik **Simpan Pendataan**: tiap baris `Per Set` qty N menghasilkan **N batch** (1 QR per set); tiap baris `Per Barang` qty N menghasilkan **1 batch** berisi N pcs. |
| **4** | Label QR siap dicetak untuk ditempel / menyertai kemasan alat. | Sistem & CSSD | Sistem otomatis membuat kode unik `CSSD-XXXXXXXX`, mencatat event awal (`Didata saat penerimaan alat kotor.`), dan mengirim notifikasi ke seluruh akun aktif unit pengirim. Petugas cetak label lewat `/cssd/label`. | Batch: `Kotor (Masuk CSSD)` (`returned_dirty`). Order: `Sudah Didata` (`intake_recorded`). |

---

### 3.3 Tahap 3: Zona Kotor (Dekontaminasi & Cek Kebersihan)

Seluruh perpindahan dilakukan di **Stasiun Scan** (`/cssd/scan`) menggunakan kamera perangkat, scanner fisik 2D (mode keyboard HID), atau ketik manual.

| Langkah | Kejadian fisik | Stasiun Scan | Status batch setelah scan | Catatan alur |
|---|---|---|---|---|
| **5** | Alat kotor masuk pencucian / dekontaminasi. | **Pencucian** (`washing`) | `Sedang Dicuci` (`washing`) | Status order induk otomatis berubah dari `Sudah Didata` menjadi `Sedang Diproses` (`processing`). |
| **6** | Alat selesai dicuci dan masuk pengeringan. | **Pengeringan** (`drying`) | `Sedang Dikeringkan` (`drying`) | - |
| **7** | Alat kering masuk meja pemeriksaan visual & fungsi. | **Cek Kebersihan** (`cleanliness_check`) | `Cek Kebersihan` (`cleanliness_check_pending`) | Titik keputusan mutu pertama (QC kebersihan). |
| **8a** | Alat dinyatakan bersih dan lolos ke Zona Bersih. | **Lolos Cek Kebersihan** (`cleanliness_pass`) | `Siap Kemas` (`clean_pending_pack`) | Berpindah dari Zona Kotor ke Zona Bersih. |
| **8b** | Masih ditemukan noda / darah / kotoran. | **Cuci Ulang (Tidak Bersih)** (`rewash`) atau tombol **Gagal Cek: Cuci Ulang** di Detail Batch | Kembali ke `Sedang Dicuci` (`washing`) | Kembali ke langkah **5** dan tercatat di jejak audit. |

---

### 3.4 Tahap 4: Zona Bersih, Sterilisasi & Cek Steril

| Langkah | Kejadian fisik | Stasiun Scan | Status batch setelah scan | Catatan alur |
|---|---|---|---|---|
| **9** | Alat bersih dirakit (bisa digabung jadi set lewat menu **Ganti Barcode**), dikemas, dan diberi indikator kimia + label QR. | **Pengemasan & Pelabelan** (`packaging`) | `Pengemasan & Pelabelan` (`packing`) | Label rusak juga bisa dicetak ulang di `/cssd/ganti-barcode`. |
| **10** | Kemasan dimasukkan ke mesin sterilisasi (autoclave / plasma / gas). | **Proses Sterilisasi** (`sterilizing`) | `Proses Sterilisasi` (`sterilizing`) | - |
| **11** | Siklus selesai, kemasan keluar mesin untuk pemeriksaan indikator steril dan keutuhan kemasan. | **Cek Label Steril** (`sterile_check`) | `Cek Label Steril` (`sterile_check_pending`) | Titik keputusan mutu kedua (QC sterilisasi). |
| **12a** | Indikator steril berubah warna sesuai standar & kemasan utuh -> masuk rak gudang steril. | **Lolos Cek Steril (Gudang)** (`storage_pass`) | `Tersimpan Steril` (`sterile_stored`) | Bila seluruh batch aktif pada satu order sudah mencapai `Tersimpan Steril`, status order otomatis menjadi `Selesai Diproses (Siap Distribusi)`. |
| **12b** | Kemasan robek/basah atau indikator belum valid (alat masih bersih). | Scan di **Pengemasan & Pelabelan** (`packaging`) atau klik **Gagal Steril: Kemas Ulang** di Detail Batch | Kembali ke `Pengemasan & Pelabelan` (`packing`) | Mengulang pengemasan dan sterilisasi. |
| **12c** | Indikator gagal disertai kontaminasi fisik sehingga alat harus dicuci ulang. | Scan di **Cuci Ulang (Tidak Bersih)** (`rewash`) atau klik **Gagal Steril: Cuci Ulang** di Detail Batch | Kembali ke `Sedang Dicuci` (`washing`) | Kembali ke Zona Kotor. |

---

### 3.5 Tahap 5: Distribusi, Penerimaan & Pemakaian di Unit

| Langkah | Kejadian fisik | Pelaku | Aksi di sistem | Perubahan status di sistem |
|---|---|---|---|---|
| **13** | Petugas CSSD menyiapkan paket steril untuk diserahkan ke unit pemiliknya. | Petugas CSSD | Buka **Distribusi** (`/cssd/distribusi`), pilih unit tujuan, centang batch berstatus `Tersimpan Steril`, pilih metode (**Diambil Unit** atau **Diantar CSSD**), lalu klik **Buat Distribusi**. | Pickup `PU-YYYYMMDD-XXXX` dibuat (`Menunggu Konfirmasi Unit`). Batch menjadi `Siap Diambil / Diantar` (`ready_for_pickup`). Notifikasi `Alat steril siap distribusi` dikirim ke akun unit tujuan. |
| **14** | Petugas unit menerima fisik alat steril dan mengonfirmasi serah terima. | Nakes Unit | Buka **Pengambilan** (`/unit/pengambilan`) -> klik **Konfirmasi Terima** pada pickup terkait -> isi **Nama Penerima di Unit** -> simpan. | Pickup menjadi `Diterima Unit` (`confirmed`). Semua batch di pickup menjadi `Diterima Unit` (`in_unit`). Bila seluruh batch aktif pada order sudah diterima unit, status order otomatis menjadi `Selesai` (`completed`). |
| **15** | Kemasan steril dibuka dan alat mulai dipakai untuk tindakan medis. | Nakes Unit | Di `/unit/pengambilan`, lakukan salah satu: (a) **scan/ketik kode QR** pada kartu *Tandai alat sedang dipakai*, atau (b) klik **Tandai Sedang Dipakai** pada tabel *Stok steril di unit*. | Batch menjadi `Sedang Dipakai` (`in_use`). |
| **16** | Setelah selesai tindakan, alat kotor dikumpulkan dan dikirim kembali ke CSSD. | Nakes Unit | Buat order pengiriman baru (`/unit/order/buat`) untuk memulai siklus baru. | Kembali ke **Langkah 1**. |

---

## 4. Ringkasan 9 Stasiun Scan CSSD

Di halaman **Stasiun Scan** (`/cssd/scan`), setiap stasiun menampilkan jumlah batch **Menunggu masuk tahap ini** dan **Sedang di tahap ini** secara langsung.

| No | Kelompok Zona | Nama Stasiun | Nilai Kode (`ScanStation`) | Status Asal yang Diterima | Status Tujuan |
|---|---|---|---|---|---|
| 1 | Zona Kotor | Pencucian | `washing` | `Kotor (Masuk CSSD)` | `Sedang Dicuci` |
| 2 | Zona Kotor | Pengeringan | `drying` | `Sedang Dicuci` | `Sedang Dikeringkan` |
| 3 | Zona Kotor | Cek Kebersihan | `cleanliness_check` | `Sedang Dikeringkan` | `Cek Kebersihan` |
| 4 | Zona Kotor | Cuci Ulang (Tidak Bersih) | `rewash` | `Cek Kebersihan`, `Cek Label Steril` | `Sedang Dicuci` |
| 5 | Zona Bersih & Steril | Lolos Cek Kebersihan | `cleanliness_pass` | `Cek Kebersihan` | `Siap Kemas` |
| 6 | Zona Bersih & Steril | Pengemasan & Pelabelan | `packaging` | `Siap Kemas`, `Cek Label Steril` | `Pengemasan & Pelabelan` |
| 7 | Zona Bersih & Steril | Proses Sterilisasi | `sterilizing` | `Pengemasan & Pelabelan` | `Proses Sterilisasi` |
| 8 | Zona Bersih & Steril | Cek Label Steril | `sterile_check` | `Proses Sterilisasi` | `Cek Label Steril` |
| 9 | Zona Bersih & Steril | Lolos Cek Steril (Gudang) | `storage_pass` | `Cek Label Steril` | `Tersimpan Steril` |

---

## 5. Diagram & Daftar 15 Status Batch (`ItemBatchStatus`)

```mermaid
stateDiagram-v2
    [*] --> ReturnedDirty: Pendataan CSSD
    state "Zona Kotor" as ZK {
        ReturnedDirty: Kotor (Masuk CSSD)
        Washing: Sedang Dicuci
        Drying: Sedang Dikeringkan
        CleanlinessCheckPending: Cek Kebersihan

        ReturnedDirty --> Washing: Scan Pencucian
        Washing --> Drying: Scan Pengeringan
        Drying --> CleanlinessCheckPending: Scan Cek Kebersihan
        CleanlinessCheckPending --> Washing: Gagal (Cuci Ulang)
    }

    CleanlinessCheckPending --> CleanPendingPack: Lolos Cek Kebersihan

    state "Zona Bersih" as ZB {
        CleanPendingPack: Siap Kemas
        Packing: Pengemasan & Pelabelan
        Sterilizing: Proses Sterilisasi
        SterileCheckPending: Cek Label Steril

        CleanPendingPack --> Packing: Scan Pengemasan
        Packing --> Sterilizing: Scan Sterilisasi
        Sterilizing --> SterileCheckPending: Scan Cek Steril
        SterileCheckPending --> Packing: Gagal (Kemas Ulang)
    }

    SterileCheckPending --> Washing: Gagal (Cuci Ulang)
    SterileCheckPending --> SterileStored: Lolos Cek Steril

    state "Zona Steril & Unit" as ZS {
        SterileStored: Tersimpan Steril
        ReadyForPickup: Siap Diambil / Diantar
        InUnit: Diterima Unit
        InUse: Sedang Dipakai

        SterileStored --> ReadyForPickup: Distribusi CSSD
        ReadyForPickup --> InUnit: Konfirmasi Terima Unit
        InUnit --> InUse: Tandai Sedang Dipakai
    }

    InUse --> [*]: Siklus selesai
```

### Tabel Lengkap 15 Status Batch

| No | Kode DB (`value`) | Label di Aplikasi | Zona (`ZoneBucket`) | Tahap Flow Strip | Sifat |
|---|---|---|---|---|---|
| 1 | `returned_dirty` | Kotor (Masuk CSSD) | Zona Kotor | `dirty` | Aktif |
| 2 | `washing` | Sedang Dicuci | Zona Kotor | `dirty` | Aktif |
| 3 | `drying` | Sedang Dikeringkan | Zona Kotor | `dirty` | Aktif |
| 4 | `cleanliness_check_pending` | Cek Kebersihan | Zona Kotor | `dirty` | Aktif |
| 5 | `clean_pending_pack` | Siap Kemas | Zona Bersih | `clean` | Aktif |
| 6 | `packing` | Pengemasan & Pelabelan | Zona Bersih | `clean` | Aktif |
| 7 | `sterilizing` | Proses Sterilisasi | Zona Bersih | `clean` | Aktif |
| 8 | `sterile_check_pending` | Cek Label Steril | Zona Bersih | `clean` | Aktif |
| 9 | `sterile_stored` | Tersimpan Steril | Zona Steril | `sterile` | Aktif |
| 10 | `ready_for_pickup` | Siap Diambil / Diantar | Zona Steril | `sterile` | Aktif |
| 11 | `in_unit` | Diterima Unit | Zona Steril | `unit` | Aktif |
| 12 | `in_use` | Sedang Dipakai | Zona Steril | `unit` | Aktif |
| 13 | `superseded` | Barcode Diganti | Tidak Aktif | `inactive` | Akhir (Ganti Barcode) |
| 14 | `lost` | Hilang | Tidak Aktif | `inactive` | Akhir (Override Admin) |
| 15 | `retired` | Dipensiunkan | Tidak Aktif | `inactive` | Akhir (Override Admin) |

---

## 6. Daftar 7 Status Order (`DeliveryOrderStatus`)

| Kode DB (`value`) | Label di Aplikasi | Kapan terjadi | Rincian terlihat oleh unit? |
|---|---|---|---|
| `pending_cssd_intake` | Menunggu Pendataan CSSD | Order baru dibuat unit | Belum |
| `intake_recorded` | Sudah Didata | Petugas CSSD menyimpan pendataan fisik | Ya |
| `processing` | Sedang Diproses | Minimal 1 batch mulai dipindai masuk Zona Kotor/Bersih | Ya |
| `ready_for_distribution` | Selesai Diproses (Siap Distribusi) | Seluruh batch aktif pada order sudah mencapai `Tersimpan Steril` atau lebih lanjut | Ya |
| `completed` | Selesai | Seluruh batch aktif pada order sudah berstatus `Diterima Unit` atau `Sedang Dipakai` | Ya |
| `has_issue` | Ada Kendala (Hilang/Rusak) | Penanda order bermasalah yang memerlukan tindak lanjut | Ya |
| `cancelled` | Dibatalkan | Dibatalkan unit sebelum pendataan CSSD dilakukan | Tidak |

---

## 7. Fitur Pendukung Utama

1. **Ganti Barcode & Rakit Set (`/cssd/ganti-barcode`)**
   - **Cetak Ulang Label:** 1 barcode lama -> 1 barcode baru dengan isi, jumlah, unit asal, dan status siklus yang sama.
   - **Rakit Jadi Set:** beberapa batch lepasan dari **unit asal dan tahap siklus yang sama** digabung menjadi 1 batch bertipe Set baru.
   - Barcode lama berstatus `Barcode Diganti` (`superseded`). Bila barcode lama ter-scan lagi, sistem menolak dan langsung menampilkan kode barcode barunya.
   - Seluruh rantai penggantian ditampilkan di halaman **Detail Batch** (`/batch/{batch}`) pada bagian **Rantai penggantian barcode**.

2. **Aksi QC & Override Inline di Detail Batch (`/batch/{batch}`)**
   - Petugas CSSD dan Admin melihat kartu **Aksi tahap & cek kualitas CSSD** sesuai transisi yang sah (termasuk **Gagal Cek: Cuci Ulang**, **Gagal Steril: Kemas Ulang**, **Gagal Steril: Cuci Ulang** dengan dialog konfirmasi) serta tombol **Cetak Label**.
   - Admin dapat membuka modal **Koreksi Admin** langsung dari halaman Detail Batch maupun dari halaman **Audit & Override** (`/admin/audit`).

3. **Pusat Notifikasi (`/notifikasi`)**
   - Notifikasi dikirim otomatis ke seluruh pengguna aktif di unit asal pada dua momen:
     1. **Pendataan selesai (`IntakeRecorded`)** saat CSSD menyimpan hasil pendataan order.
     2. **Alat steril siap distribusi (`ItemsReadyForPickup`)** saat CSSD membuat dokumen distribusi `PU-...`.

---

## 8. Prinsip Keamanan & Integritas Data

- **Transisi Ketat (*State Machine*):** Perpindahan melompati tahap ditolak tegas dengan pesan langkah berikutnya yang jelas bagi petugas.
- **Scan Idempotent:** Memindai label yang sama dua kali di stasiun yang sama tidak membuat baris audit ganda dan mengembalikan informasi scan sebelumnya.
- **Penguncian Baris (`lockForUpdate`):** Setiap scan, aksi QC, ganti barcode, distribusi, dan konfirmasi terima berjalan di dalam transaksi database dengan penguncian baris agar dua petugas bersamaan tidak saling menimpa.
- **Audit *Append-Only*:** Model `ItemBatchEvent` dan `DeliveryOrderEvent` memblokir operasi `update` dan `delete` di level model (`RuntimeException`).
- **Isolasi Unit:** Kebijakan otorisasi (`DeliveryOrderPolicy`, `ItemBatchPolicy`, `PickupPolicy`) memastikan Nakes hanya dapat mengakses order, batch, dan pickup milik unitnya sendiri.

---

## 9. Cakupan Pengembangan Fase Berikutnya (Belum Masuk Kode Saat Ini)

Fitur-fitur berikut belum diimplementasikan di kode saat ini dan masuk rencana pengembangan tahap lanjutan (Fase 2):
- Deklarasi alat + unggah foto bukti di form order unit serta alur penjemputan khusus IBS / penanda CITO.
- Modul **Siklus Mesin Sterilisasi (`LD-...`)** lengkap dengan log suhu, tekanan, waktu paparan, hasil indikator biologi, tanggal kedaluwarsa steril (ED), dan fitur *Recall* otomatis.
- Laporan rekapitulasi berkala + ekspor Excel/PDF.
