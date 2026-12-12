<?php

/*
 * Teks panel "Panduan: <halaman>" di bawah judul setiap halaman.
 * Kunci = nama route (lihat routes/web.php). Edit teks di sini saja — logika
 * panel ada di app/Support/PageGuides.php dan components/page-guide.blade.php.
 *
 *   purpose : 1 paragraf "halaman ini untuk apa"
 *   steps   : langkah bernomor — pakai nama tombol PERSIS seperti di layar
 *   notes   : "Perlu diketahui" (tips/peringatan)
 *   next    : [route, label] halaman berikutnya dalam alur (opsional)
 *
 * Langkah tur interaktif ada di file terpisah: resources/guides/tur-halaman.php
 */

return [

    // ================= ADMIN =================
    'admin.dashboard' => [
        'title' => 'Dashboard Admin',
        'purpose' => 'Ringkasan seluruh rumah sakit: jumlah alat yang dilacak, order berjalan, alat hilang, koreksi admin, posisi alat per zona, dan jumlah master data. Klik kartu mana pun untuk membuka daftar rinciannya.',
        'steps' => [
            'Lihat kartu **Operasional** — angka merah di "Ditandai Hilang" berarti ada alat yang perlu ditindaklanjuti.',
            'Klik kartu untuk membuka daftar rinciannya.',
            'Pakai tombol **Telusur Alat** untuk mencari satu alat, order, atau siklus mesin.',
        ],
        'notes' => [
            'Halaman ini diperbarui otomatis tiap 30 detik.',
            'Admin juga bisa membaca panduan CSSD dan Unit di menu Panduan Penggunaan untuk melatih staf.',
        ],
        'next' => ['admin.audit', 'Telusur Alat'],
    ],

    'admin.units' => [
        'title' => 'Unit',
        'purpose' => 'Daftar ruangan pemilik alat (IBS, IGD, ICU, rawat inap, CSSD). Akun unit dan order selalu terkait ke salah satu unit di sini.',
        'steps' => [
            'Klik **+ Tambah Unit**, isi nama dan kodenya, lalu **Simpan**.',
            'Untuk mengubah, klik **Ubah** di baris unit, ubah datanya, lalu **Simpan**.',
            'Unit yang tidak dipakai lagi dinonaktifkan, bukan dihapus.',
        ],
        'notes' => [
            'Data master tidak pernah dihapus supaya riwayat order lama tetap terbaca saat audit.',
        ],
        'next' => ['admin.items', 'Katalog Alat'],
    ],

    'admin.items' => [
        'title' => 'Katalog Alat',
        'purpose' => 'Daftar jenis alat yang bisa dikirim ke CSSD, lengkap dengan sensitivitas bahan dan metode sterilisasi default.',
        'steps' => [
            'Klik **+ Tambah Alat**.',
            'Isi nama, **Sensitivitas Bahan**, dan **Metode Sterilisasi Default** (Autoclave / Plasma H2O2 / EO).',
            'Klik **Simpan**.',
        ],
        'notes' => [
            'Metode menentukan masa kedaluwarsa (ED): Autoclave & Plasma 6 bulan, EO 12 bulan.',
            'Sensitivitas bahan menentukan cara cuci dan cara kering yang ditampilkan ke petugas CSSD.',
        ],
        'next' => ['admin.instrument-sets', 'Set Alat'],
    ],

    'admin.instrument-sets' => [
        'title' => 'Set Alat',
        'purpose' => 'Mengatur isi baku tiap set (mis. Set Bedah Minor = 1 gunting + 2 klem …). Susunan ini dipakai untuk checklist kelengkapan di CSSD dan pemakaian sebagian di unit.',
        'steps' => [
            'Klik **+ Tambah Set**, isi nama set dan metode sterilisasinya.',
            'Klik **+ Tambah Baris** untuk tiap alat isi set, isi jumlahnya.',
            'Klik **Simpan**.',
        ],
        'notes' => [
            'Kalau susunan set salah, checklist di CSSD dan unit ikut salah — cek di sini dulu bila ada laporan checklist aneh.',
            'Metode set kosong = Autoclave. Set berisi alat tidak tahan panas → pilih Plasma/EO.',
        ],
        'next' => ['admin.pickup-locations', 'Lokasi Pengambilan'],
    ],

    'admin.pickup-locations' => [
        'title' => 'Lokasi Pengambilan',
        'purpose' => 'Tempat alat kotor diletakkan di tiap unit, dipakai saat unit membuat order dan saat CSSD menjemput.',
        'steps' => [
            'Klik **+ Tambah Lokasi**, pilih unit, isi nama lokasi, lalu **Simpan**.',
            'Periksa daftar permintaan lokasi dari unit: setujui bila benar, tolak bila duplikat.',
        ],
        'notes' => [
            'Lokasi yang diketik unit di form order masuk ke sini sebagai permintaan, belum langsung tampil.',
        ],
        'next' => ['cssd.cycles', 'Mesin & Siklus'],
    ],

    'admin.users' => [
        'title' => 'Pengguna',
        'purpose' => 'Membuat dan mengelola akun. Tidak ada pendaftaran mandiri — semua akun dibuat dari sini.',
        'steps' => [
            'Klik **+ Tambah Pengguna**.',
            'Isi nama, email, peran (Admin / Petugas CSSD / Nakes). Akun nakes wajib dikaitkan ke unitnya.',
            'Klik **Simpan**, lalu berikan password awal ke pengguna.',
        ],
        'notes' => [
            'Pengguna wajib mengganti password awal setelah login pertama.',
            'Nonaktifkan akun yang keluar/pindah, jangan dihapus — riwayat scan atas namanya tetap tercatat.',
        ],
    ],

    'admin.audit' => [
        'title' => 'Telusur Alat',
        'purpose' => 'Mencari posisi terakhir alat beserta riwayat lengkapnya: siapa memindahkan, kapan, dan lewat cara apa. Dipakai saat ada laporan alat hilang, selisih hitung, atau recall.',
        'steps' => [
            'Ketik kode paket (CSSD-…), nama alat/set, nomor order (DO-…), atau nomor siklus (LD-…).',
            'Persempit dengan filter **Unit**, **Status**, **Zona**, atau tanggal.',
            'Klik baris hasil untuk membuka riwayat lengkap paket itu.',
            'Klik **Reset Filter** untuk mulai pencarian baru.',
        ],
        'notes' => [
            'Mencari nomor siklus LD-… menampilkan semua paket di siklus itu — dipakai saat indikator gagal.',
            'Kartu "Koreksi Admin Terakhir" menampilkan setiap perubahan yang melompati alur normal.',
        ],
    ],

    // ================= CSSD =================
    'cssd.dashboard' => [
        'title' => 'Dashboard CSSD',
        'purpose' => 'Beban kerja CSSD saat ini: order CITO, order yang menunggu didata, jumlah alat di tiap zona, dan antrean tiap tahap. Dari sini juga bisa memindahkan alat zona kotor sekaligus.',
        'steps' => [
            'Dahulukan kartu merah **order CITO** — klik **Proses Sekarang**.',
            'Order biasa yang menunggu didata: klik **Lihat Antrian**.',
            'Di **Rincian per Tahap**, pakai tombol **Mulai Cuci**, **Cuci Selesai → Mulai Pengeringan**, atau **Pengeringan Selesai** untuk memindahkan semua alat di tahap itu sekaligus.',
            'Untuk alat yang sudah berlabel, klik **Buka Stasiun Scan**.',
        ],
        'notes' => [
            'Pemindahan massal hanya untuk zona kotor, karena label fisik belum ditempel di sana.',
            'Kartu "Kedaluwarsa Steril" berarti ada paket di gudang yang harus disterilkan ulang (menu Distribusi).',
        ],
        'next' => ['cssd.orders', 'Order Masuk'],
    ],

    'cssd.orders' => [
        'title' => 'Order Masuk',
        'purpose' => 'Daftar kiriman alat kotor dari semua unit. Order CITO selalu di atas.',
        'steps' => [
            'Pakai filter cara serah **Dijemput CSSD** sebagai daftar jemputan — lokasinya tertulis di tiap order.',
            'Klik nomor order untuk membukanya.',
            'Di halaman order, klik **Data Sekarang** saat alat sudah di depan Anda.',
        ],
        'notes' => [
            'Order IBS selalu dijemput CSSD.',
            'Order "Diantar Petugas Unit" didata saat pengantarnya tiba di CSSD.',
        ],
        'next' => ['cssd.scan', 'Stasiun Scan'],
    ],

    'cssd.orders.show' => [
        'title' => 'Detail & Pendataan Order',
        'purpose' => 'Mendata isi kiriman (hitung fisik), lalu memantau proses alat order ini di zona kotor.',
        'steps' => [
            'Klik **Isi dari deklarasi unit** untuk mengisi baris awal sesuai yang dikirim unit.',
            'Koreksi tiap baris sesuai **hitung fisik**: pilih Per Set (centang isi yang lengkap) atau Per Barang, isi jumlah.',
            'Klik **+ Tambah Baris** bila ada alat yang belum tercantum.',
            'Klik **Simpan Pendataan** — paket baru dibuat dan unit dapat notifikasi.',
            'Setelah itu pakai tombol **Mulai Cuci** / **Cuci Selesai** / **Pengeringan Selesai** di halaman ini untuk memproses order ini terpisah (mis. CITO).',
        ],
        'notes' => [
            'Jumlah N pada satu baris = N paket. Deklarasi unit hanya pembanding, yang dipakai adalah hitung fisik Anda.',
            'Lihat juga foto bukti dari unit bila jumlah atau kondisi berbeda.',
        ],
        'next' => ['cssd.scan', 'Stasiun Scan'],
    ],

    'cssd.scan' => [
        'title' => 'Stasiun Scan',
        'purpose' => 'Memindahkan paket berlabel ke tahap berikutnya dengan scan QR — dari pengemasan sampai masuk gudang steril.',
        'steps' => [
            'Pilih tahap kerja di **Tahap / Stasiun**.',
            'Untuk tahap Sterilisasi, pilih juga **Siklus Mesin Tujuan** (mulai siklusnya dulu di menu Siklus Mesin).',
            'Scan label: arahkan kamera HP (**Buka Kamera**) atau pakai scanner yang otomatis mengetik + Enter.',
            'Periksa hasilnya di **Riwayat Scan Sesi Ini**.',
        ],
        'notes' => [
            'Scan di tahap yang salah urutan ditolak — itu disengaja supaya alat kotor tidak bisa melompat jadi steril.',
            'Paket baru bisa lolos "Cek Label Steril" setelah siklus mesinnya diselesaikan.',
        ],
        'next' => ['cssd.cycles', 'Siklus Mesin'],
    ],

    'cssd.cycles' => [
        'title' => 'Siklus Mesin Sterilisasi',
        'purpose' => 'Mencatat setiap kali mesin sterilisasi dijalankan (nomor LD-…), paket yang ikut, dan hasil indikatornya. Indikator gagal = semua paket siklus itu ditarik (recall).',
        'steps' => [
            'Lihat kartu antrean per metode — Plasma/EO boleh ditunggu sampai cukup banyak, kecuali ada CITO.',
            'Di **Mulai Siklus Baru**, pilih mesin lalu klik **Mulai Siklus**.',
            'Masukkan paket lewat Stasiun Scan tahap Sterilisasi.',
            'Setelah mesin selesai, klik **Mesin Selesai**, isi suhu, tekanan, lama paparan, indikator, lalu **Simpan Hasil**.',
            'Hasil indikator biologi yang keluar belakangan: klik **BI lolos** atau **BI gagal** di Riwayat Siklus.',
        ],
        'notes' => [
            'Satu mesin hanya boleh punya satu siklus berjalan.',
            'Hasil lolos/gagal tidak bisa diubah setelah disimpan. Admin bisa menambah catatan lewat **Koreksi**.',
        ],
        'next' => ['cssd.distribution', 'Distribusi'],
    ],

    'cssd.labels' => [
        'title' => 'Cetak Label',
        'purpose' => 'Mencetak label QR untuk ditempel di kemasan saat pengemasan.',
        'steps' => [
            'Filter per order atau cari kode paket.',
            'Klik **Cetak**.',
            'Tempel label di kemasan saat tahap pengemasan.',
        ],
        'notes' => [
            'Kolom tanggal steril & ED terisi otomatis bila paket sudah masuk mesin; bila belum, tulis tangan saat masuk mesin.',
        ],
        'next' => ['cssd.scan', 'Stasiun Scan'],
    ],

    'cssd.barcode-replacement' => [
        'title' => 'Ganti Barcode',
        'purpose' => 'Merakit beberapa paket bersih menjadi satu paket baru (mis. alat lepasan menjadi satu set), dengan satu barcode baru.',
        'steps' => [
            '**1. Scan barcode lama** — scan semua paket yang akan digabung.',
            '**2. Tentukan barcode baru** — pilih set/alat hasil rakitan.',
            'Klik **Buat Barcode Baru**.',
        ],
        'notes' => [
            'Hanya untuk paket yang sudah lolos cek kebersihan dan belum dikemas.',
            'Barcode lama tidak hilang: ditandai "Barcode Diganti" dan tetap tertaut di riwayat.',
        ],
        'next' => ['cssd.labels', 'Cetak Label'],
    ],

    'cssd.distribution' => [
        'title' => 'Distribusi Alat Steril',
        'purpose' => 'Mengantar paket steril dari gudang ke unit dan memantau konfirmasi penerimaannya.',
        'steps' => [
            'Di **Siap Serah per Unit**, pilih unit tujuan dan centang paket yang akan diantar.',
            'Klik **Serahkan Alat** — nomor serah terima PU-… dibuat dan unit dapat notifikasi.',
            'Antar ke unit. Unit scan label tiap paket; serah terima selesai otomatis.',
            'Pantau yang belum dikonfirmasi di **Menunggu Konfirmasi Unit**.',
        ],
        'notes' => [
            'Paket kedaluwarsa tidak bisa diantar. Klik **Sterilisasi Ulang** untuk mengembalikannya ke pengemasan.',
            'Nomor PU lama bisa dicari di **Riwayat Distribusi**.',
        ],
        'next' => ['cssd.report', 'Rekap Bulanan'],
    ],

    'cssd.report' => [
        'title' => 'Rekap Bulanan',
        'purpose' => 'Ringkasan kerja CSSD satu bulan: order, paket didata, lolos steril, diserahkan, siklus mesin, waktu proses, dan kejadian yang perlu ditinjau (recall, kedaluwarsa, hilang). Semua angka dihitung otomatis dari jejak audit.',
        'steps' => [
            'Pilih bulan di kotak **Bulan**, atau pakai tombol **Sebelumnya** / **Berikutnya**.',
            'Periksa **Kejadian yang Perlu Ditinjau** — kartu bertanda "Perlu tinjau" dibahas di rapat mutu.',
            'Klik **Unduh Excel (CSV)** untuk mengolah angka di Excel.',
            'Klik **Cetak / Simpan PDF** untuk laporan tertulis (pilih "Simpan sebagai PDF" di jendela cetak).',
        ],
        'notes' => [
            'Bulan berjalan masih bisa bertambah sampai akhir bulan. Bulan yang sudah lewat bersifat final.',
            'Paket dihitung menurut unit pemiliknya, bukan unit pembuat order.',
            'Rekap tidak menyimpan data baru, jadi bulan lama selalu bisa dibuka ulang dengan hasil yang sama.',
        ],
    ],

    'cssd.audit' => [
        'title' => 'Telusur Alat',
        'purpose' => 'Mencari posisi terakhir dan riwayat lengkap paket, order, atau siklus mesin.',
        'steps' => [
            'Ketik kode paket (CSSD-…), nama alat, nomor order (DO-…), atau nomor siklus (LD-…).',
            'Persempit dengan filter unit, status, zona, atau tanggal.',
            'Klik baris hasil untuk membuka riwayat paket.',
        ],
        'notes' => [
            'Mencari nomor siklus menampilkan semua paket di siklus itu — dipakai saat recall.',
        ],
    ],

    // ================= UNIT =================
    'unit.dashboard' => [
        'title' => 'Dashboard Unit',
        'purpose' => 'Posisi semua alat unit Anda tanpa perlu menelepon CSSD: di zona mana, order mana yang masih berjalan, dan apa yang perlu tindakan.',
        'steps' => [
            'Banner hijau **Lihat Penerimaan** = ada alat steril sedang diantar — siapkan Scan Terima.',
            'Banner merah **Lihat Paket** = ada paket di unit yang sudah kedaluwarsa — jangan dipakai.',
            'Klik kartu zona untuk menyaring tabel **Alat Sedang Berjalan**.',
            'Klik **+ Buat Order** untuk mengirim alat kotor ke CSSD.',
        ],
        'notes' => [
            'Halaman diperbarui otomatis tiap 15 detik.',
        ],
        'next' => ['unit.orders.create', 'Buat Order'],
    ],

    'unit.orders' => [
        'title' => 'Order Saya',
        'purpose' => 'Daftar semua order kiriman alat kotor dari unit Anda beserta statusnya.',
        'steps' => [
            'Klik nomor order untuk melihat rincian dan posisi alatnya.',
            'Klik **+ Buat Order** untuk kiriman baru.',
        ],
        'notes' => [
            'Rincian paket baru muncul setelah CSSD selesai mendata.',
        ],
        'next' => ['unit.orders.create', 'Buat Order'],
    ],

    'unit.orders.create' => [
        'title' => 'Buat Order',
        'purpose' => 'Mengirim alat kotor ke CSSD. Cukup nama alat/set + jumlah — sistem otomatis mengurangi stok paket unit Anda.',
        'steps' => [
            'Pilih **Cara Serah Alat Kotor**: Diantar Petugas Unit (isi nama pengantar) atau Dijemput CSSD. IBS otomatis dijemput.',
            'Di **Deklarasi Alat yang Dikirim**, pilih Set/Barang, pilih namanya, isi jumlah. Klik **+ Tambah Baris** untuk alat lain.',
            'Isi jam kirim, jumlah box, lokasi, dan unggah **minimal 1 foto** kondisi alat.',
            'Mendesak? Centang **Urgensi Pasien CITO** dan isi jam dibutuhkan.',
            'Klik **Kirim Order**.',
        ],
        'notes' => [
            'Tidak perlu memilih paket satu per satu — labelnya sudah terbuang bersama bungkus steril.',
            'Sistem mendahulukan paket yang sudah ditandai dipakai, lalu yang ED-nya paling dekat.',
        ],
        'next' => ['unit.orders', 'Order Saya'],
    ],

    'unit.orders.show' => [
        'title' => 'Detail Order',
        'purpose' => 'Status satu order, deklarasi Anda, hasil pendataan CSSD, dan posisi tiap paketnya saat ini.',
        'steps' => [
            'Lihat **Rincian Pendataan CSSD** untuk membandingkan dengan **Deklarasi Anda Saat Kirim**.',
            'Pantau **Posisi Alat Saat Ini** dan **Riwayat Order**.',
            'Salah kirim? Klik **Batalkan Order** (wajib beri alasan) selama CSSD belum mendata.',
        ],
        'notes' => [
            'Setelah CSSD mendata, order tidak bisa dibatalkan lagi.',
        ],
        'next' => ['unit.orders', 'Order Saya'],
    ],

    'unit.pickups' => [
        'title' => 'Penerimaan Alat Steril',
        'purpose' => 'Mengonfirmasi paket steril yang diantar CSSD ke unit Anda.',
        'steps' => [
            'Saat petugas CSSD tiba, cocokkan paket dengan daftar serah terima (nomor PU-…).',
            'Klik **Diterima** untuk mengonfirmasi serah terima itu. Bisa juga lewat halaman Scan Terima dengan scan label tiap paket.',
            'Saat bungkus paket dibuka, scan labelnya di **Tandai Alat Dipakai** (opsional).',
        ],
        'notes' => [
            'Nomor serah terima (PU-…) sama dengan yang ada di notifikasi.',
            'Lihat yang sudah diterima di **Riwayat Penerimaan**.',
        ],
        'next' => ['unit.inventory', 'Pendataan Alat di Unit'],
    ],

    'unit.receipt-scan' => [
        'title' => 'Scan Konfirmasi Penerimaan',
        'purpose' => 'Mengonfirmasi penerimaan dengan scan label tiap paket yang diantar CSSD.',
        'steps' => [
            'Scan label paket dengan kamera HP atau scanner.',
            'Ulangi untuk semua paket dalam kiriman.',
            'Serah terima tertutup otomatis setelah semua paket discan.',
        ],
        'notes' => [
            'Paket dari serah terima lain atau unit lain ditolak.',
        ],
        'next' => ['unit.inventory', 'Pendataan Alat di Unit'],
    ],

    'unit.inventory' => [
        'title' => 'Pendataan Alat di Unit',
        'purpose' => 'Daftar paket steril yang ada di unit Anda, lengkap dengan tanggal kedaluwarsa (ED). Menandai pemakaian di sini opsional tapi disarankan.',
        'steps' => [
            'Buka **Daftar Alat** untuk melihat stok dan ED-nya (merah = kedaluwarsa, kuning = ≤30 hari).',
            'Saat bungkus dibuka, buka **Scan Alat** dan scan labelnya — paket jadi "Sedang Dipakai".',
            'Alat lepasan: klik **Tandai Dipakai**.',
            'Set yang dipakai sebagian: centang isi yang dipakai, lalu **Konfirmasi Pemakaian**.',
        ],
        'notes' => [
            'Paket kedaluwarsa tidak bisa ditandai dipakai — kirim balik ke CSSD lewat Buat Order.',
            'Scan saat bungkus dibuka, selagi labelnya masih ada.',
        ],
        'next' => ['unit.orders.create', 'Buat Order'],
    ],

    // ================= BERSAMA =================
    'packages.show' => [
        'title' => 'Detail Paket',
        'purpose' => 'Riwayat lengkap satu paket: status sekarang, setiap perpindahan tahap, checklist QC, siklus mesin, dan ED.',
        'steps' => [
            'Lihat status dan **Informasi Alat** di bagian atas.',
            'Bila paket ada di titik cek, isi checklist QC yang muncul.',
            'Petugas CSSD bisa memakai **Pindahkan Tahap**; metode sterilisasi bisa diganti sebelum masuk mesin.',
            'Telusuri jejaknya di **Riwayat Perpindahan**.',
        ],
        'notes' => [
            'Checklist "tidak sesuai" mengembalikan paket ke tahap sebelumnya dan memberi tahu unit asal.',
            '**Koreksi Admin** hanya untuk salah scan atau alat hilang/rusak — alasannya tercatat permanen.',
        ],
    ],

    'notifications' => [
        'title' => 'Notifikasi',
        'purpose' => 'Semua pemberitahuan untuk akun Anda: pendataan selesai, alat dikirim, alat hilang/rusak, atau recall siklus.',
        'steps' => [
            'Klik **Buka** pada notifikasi untuk menuju halaman terkait.',
            'Klik **Tandai semua dibaca** bila sudah ditindaklanjuti.',
        ],
        'notes' => [
            'Notifikasi "JANGAN DIPAKAI — siklus sterilisasi gagal" wajib ditindaklanjuti: pisahkan paketnya dan kirim balik ke CSSD.',
            'Notifikasi yang sudah dibaca otomatis dibersihkan setelah 90 hari.',
        ],
    ],
];
