<?php

/*
 * Langkah "▶ Tur interaktif" per halaman. Kunci = nama route.
 *
 *   target  : selektor CSS, atau "text:<label persis di layar>" untuk mencari
 *             tombol/tautan/judul/label berdasarkan teksnya (awalan cocok).
 *   closest : (opsional) selektor pembungkus yang disorot, mis. '.card' —
 *             dipakai bila target berupa judul kecil di dalam kartu.
 *   title   : judul kartu penjelasan
 *   body    : "ini untuk apa"
 *
 * Langkah yang elemennya tidak ada / tersembunyi (mis. banner CITO saat tidak
 * ada order CITO) dilewati otomatis, jadi tur menyesuaikan keadaan halaman.
 * Logika tur: resources/js/page-tour.js. Teks panel: panduan-halaman.php.
 */

$panel = ['target' => '[data-tour="page-guide"]', 'title' => 'Panduan halaman', 'body' => 'Ringkasan halaman ini, langkah kerja, dan hal yang perlu diketahui. Bisa dibuka-tutup; pilihan Anda diingat.'];
$menu = ['target' => 'nav[aria-label="Menu utama"]', 'title' => 'Menu', 'body' => 'Pindah ke halaman lain. Menu yang sedang dibuka ditandai garis di kiri dan huruf tebal.'];

return [

    // ================= ADMIN =================
    'admin.dashboard' => [
        ['target' => '.page-hero', 'title' => 'Dashboard Admin', 'body' => 'Ringkasan operasional seluruh rumah sakit, diperbarui otomatis.'],
        $panel,
        ['target' => 'text:Operasional', 'title' => 'Operasional', 'body' => 'Alat dilacak, order berjalan, alat hilang, dan koreksi admin. Angka merah perlu ditindaklanjuti.'],
        ['target' => 'text:Posisi Alat per Zona', 'title' => 'Posisi per zona', 'body' => 'Berapa alat di zona kotor, bersih, dan siap distribusi saat ini.'],
        ['target' => 'text:Master Data', 'title' => 'Master data', 'body' => 'Jumlah unit, jenis alat, set, dan pengguna aktif. Klik untuk mengelolanya.'],
        ['target' => '[data-tour="header-actions"]', 'title' => 'Telusur Alat', 'body' => 'Cari satu paket, order, atau siklus mesin beserta riwayat lengkapnya.'],
        $menu,
    ],

    'admin.units' => [
        $panel,
        ['target' => 'text:+ Tambah Unit', 'title' => 'Tambah unit', 'body' => 'Membuka form unit baru.'],
        ['target' => '.table-base', 'title' => 'Daftar unit', 'body' => 'Semua unit. Klik "Ubah" di baris untuk mengubah atau menonaktifkan.'],
        $menu,
    ],

    'admin.items' => [
        $panel,
        ['target' => 'text:+ Tambah Alat', 'title' => 'Tambah alat', 'body' => 'Membuka form jenis alat baru: nama, sensitivitas bahan, metode sterilisasi default.'],
        ['target' => '.table-base', 'title' => 'Katalog', 'body' => 'Semua jenis alat. Metode sterilisasi menentukan tanggal kedaluwarsa paketnya.'],
        $menu,
    ],

    'admin.instrument-sets' => [
        $panel,
        ['target' => 'text:+ Tambah Set', 'title' => 'Tambah set', 'body' => 'Membuat set baru dan menentukan isi bakunya.'],
        ['target' => '.table-base', 'title' => 'Daftar set', 'body' => 'Isi set dipakai untuk checklist kelengkapan di CSSD dan unit.'],
        $menu,
    ],

    'admin.pickup-locations' => [
        $panel,
        ['target' => 'text:+ Tambah Lokasi', 'title' => 'Tambah lokasi', 'body' => 'Menambah tempat alat kotor diletakkan di unit.'],
        ['target' => 'text:Setujui', 'title' => 'Permintaan dari unit', 'body' => 'Lokasi baru yang diketik unit. Setujui supaya muncul di pilihan berikutnya, atau tolak bila duplikat.'],
        ['target' => '.table-base', 'title' => 'Daftar lokasi', 'body' => 'Semua lokasi pengambilan per unit.'],
        $menu,
    ],

    'admin.users' => [
        $panel,
        ['target' => 'text:+ Tambah Pengguna', 'title' => 'Tambah pengguna', 'body' => 'Membuat akun. Akun nakes wajib dikaitkan ke unitnya.'],
        ['target' => '.table-base', 'title' => 'Daftar pengguna', 'body' => 'Semua akun. Nonaktifkan akun yang keluar, jangan dihapus.'],
        $menu,
    ],

    'admin.audit' => [
        $panel,
        ['target' => 'input[type="search"], input[wire\:model\.live\.debounce\.300ms="search"]', 'title' => 'Kotak cari', 'body' => 'Kode paket CSSD-…, nama alat, nomor order DO-…, atau nomor siklus LD-….'],
        ['target' => 'text:Reset Filter', 'closest' => '.card', 'title' => 'Filter', 'body' => 'Persempit menurut unit, status, zona, dan tanggal. "Reset Filter" mengosongkan semuanya.'],
        ['target' => '.table-base', 'title' => 'Hasil', 'body' => 'Klik baris untuk membuka riwayat lengkap paket.'],
        ['target' => 'text:Koreksi Admin Terakhir', 'closest' => '.card', 'title' => 'Koreksi admin', 'body' => 'Setiap perubahan yang melompati alur normal tercatat di sini.'],
    ],

    // ================= CSSD =================
    'cssd.dashboard' => [
        ['target' => '.page-hero', 'title' => 'Dashboard CSSD', 'body' => 'Beban kerja CSSD saat ini, diperbarui otomatis.'],
        $panel,
        ['target' => 'text:Proses Sekarang', 'closest' => '.card', 'title' => 'Order CITO', 'body' => 'Order mendesak. Kerjakan lebih dulu dari antrean biasa.'],
        ['target' => 'text:Lihat Antrian', 'closest' => '.card', 'title' => 'Menunggu pendataan', 'body' => 'Order yang alatnya belum didata. Unit belum bisa melihat rincian sampai Anda menyimpan pendataan.'],
        ['target' => '.hero-stats', 'title' => 'Alat per zona', 'body' => 'Jumlah alat di zona kotor, bersih, gudang, dan yang siap diserahkan.'],
        ['target' => 'text:Rincian per Tahap', 'closest' => '.card', 'title' => 'Pemindahan massal', 'body' => 'Antrean tiap tahap. Tombol di sini memindahkan semua alat zona kotor di satu tahap sekaligus.'],
        ['target' => '[data-tour="header-actions"]', 'title' => 'Cari & scan', 'body' => 'Cari alat langsung, atau buka Stasiun Scan untuk alat yang sudah berlabel.'],
        $menu,
    ],

    'cssd.orders' => [
        $panel,
        ['target' => 'select[wire\:model\.live="filterHandover"]', 'title' => 'Filter cara serah', 'body' => 'Pilih "Dijemput CSSD" untuk melihat daftar jemputan.'],
        ['target' => 'select[wire\:model\.live="filterStatus"]', 'title' => 'Filter status', 'body' => 'Mis. hanya order yang menunggu pendataan.'],
        ['target' => '.table-base', 'title' => 'Daftar order', 'body' => 'CITO selalu di atas. Klik "Data Sekarang" atau nomor order untuk membukanya.'],
        $menu,
    ],

    'cssd.orders.show' => [
        $panel,
        ['target' => 'text:Deklarasi Unit Saat Kirim', 'closest' => '.card', 'title' => 'Deklarasi unit', 'body' => 'Nama alat + jumlah menurut unit, sebagai pembanding hitung fisik.'],
        ['target' => 'text:Isi dari deklarasi unit', 'title' => 'Isi otomatis', 'body' => 'Mengisi baris pendataan sesuai deklarasi. Setelah itu koreksi sesuai hitung fisik.'],
        ['target' => 'text:Pendataan Barang', 'closest' => '.card', 'title' => 'Baris pendataan', 'body' => 'Per Set (centang isi yang lengkap) atau Per Barang, plus jumlah. Jumlah N = N paket.'],
        ['target' => 'text:Simpan Pendataan', 'title' => 'Simpan', 'body' => 'Membuat paket baru, menutup paket lama unit, dan memberi tahu unit.'],
        ['target' => 'text:Progres Zona Kotor', 'closest' => '.card', 'title' => 'Proses order ini', 'body' => 'Setelah didata: cuci dan keringkan alat order ini terpisah dari order lain.'],
    ],

    'cssd.scan' => [
        $panel,
        ['target' => '#station', 'title' => 'Tahap / Stasiun', 'body' => 'Pilih tahap kerja Anda. Scan di tahap yang salah urutan akan ditolak.'],
        ['target' => '#cycle', 'title' => 'Siklus mesin', 'body' => 'Khusus tahap Sterilisasi: paket masuk ke siklus yang dipilih. Metodenya harus sama.'],
        ['target' => '[data-tour="scan-input"]', 'title' => 'Scan label', 'body' => 'Ketik/scan kode, atau buka kamera HP. Scanner fisik otomatis mengetik + Enter.'],
        ['target' => 'text:Riwayat Scan Sesi Ini', 'closest' => '.card', 'title' => 'Riwayat scan', 'body' => 'Hasil tiap scan di sesi ini, berhasil atau ditolak beserta alasannya.'],
        ['target' => 'text:Antrian Tahap Ini', 'closest' => '.card', 'title' => 'Antrean', 'body' => 'Paket yang menunggu discan di tahap ini.'],
    ],

    'cssd.cycles' => [
        $panel,
        ['target' => 'text:Siklus Berjalan', 'closest' => '.card', 'title' => 'Siklus berjalan', 'body' => 'Mesin yang sedang jalan. Klik "Mesin Selesai" untuk mengisi hasilnya.'],
        ['target' => 'text:Mulai Siklus Baru', 'closest' => '.card', 'title' => 'Mulai siklus', 'body' => 'Pilih mesin, lalu masukkan paket lewat Stasiun Scan tahap Sterilisasi.'],
        ['target' => 'text:Riwayat Siklus', 'closest' => '.card', 'title' => 'Riwayat', 'body' => 'Semua siklus dan hasilnya. Hasil indikator biologi yang keluar belakangan dicatat di sini.'],
        ['target' => 'text:Mesin Sterilisasi', 'closest' => '.card', 'title' => 'Daftar mesin', 'body' => 'Admin menambah atau menonaktifkan mesin di sini.'],
    ],

    'cssd.labels' => [
        $panel,
        ['target' => 'text:Cetak', 'title' => 'Cetak', 'body' => 'Mencetak label yang tampil. Tempel di kemasan saat pengemasan.'],
        $menu,
    ],

    'cssd.barcode-replacement' => [
        $panel,
        ['target' => 'text:1. Scan barcode lama', 'closest' => '.card', 'title' => 'Barcode lama', 'body' => 'Scan semua paket bersih yang akan digabung.'],
        ['target' => 'text:2. Tentukan barcode baru', 'closest' => '.card', 'title' => 'Barcode baru', 'body' => 'Pilih set/alat hasil rakitan.'],
        ['target' => 'text:Buat Barcode Baru', 'title' => 'Proses', 'body' => 'Membuat satu paket baru. Paket lama ditandai "Barcode Diganti".'],
    ],

    'cssd.distribution' => [
        $panel,
        ['target' => '#unit', 'title' => 'Unit tujuan', 'body' => 'Pilih unit dulu. Daftar paket siap antar dan paket kedaluwarsa unit itu lalu muncul di bawahnya.'],
        ['target' => 'text:Siap Serah per Unit', 'closest' => '.card', 'title' => 'Siap diserahkan', 'body' => 'Paket steril di gudang per unit tujuan. Centang yang akan diantar.'],
        ['target' => 'text:Serahkan Alat', 'title' => 'Serahkan', 'body' => 'Membuat nomor serah terima PU-… dan memberi tahu unit.'],
        ['target' => 'text:Perlu Sterilisasi Ulang', 'closest' => '.card', 'title' => 'Kedaluwarsa', 'body' => 'Paket lewat ED tidak bisa diantar. Tombol ini mengembalikannya ke pengemasan.'],
        ['target' => 'text:Menunggu Konfirmasi Unit', 'closest' => '.card', 'title' => 'Menunggu konfirmasi', 'body' => 'Serah terima yang belum dikonfirmasi unit.'],
        ['target' => 'text:Riwayat Distribusi', 'closest' => '.card', 'title' => 'Riwayat', 'body' => 'Cari nomor PU lama di sini.'],
    ],

    'cssd.report' => [
        $panel,
        ['target' => '[data-tour="month-picker"]', 'title' => 'Pilih bulan', 'body' => 'Ganti bulan yang direkap. Bulan berjalan masih bisa bertambah.'],
        ['target' => '[data-tour="report-summary"]', 'title' => 'Ringkasan', 'body' => 'Order masuk, paket didata, lolos steril, dan diserahkan ke unit.'],
        ['target' => '[data-tour="report-time"]', 'title' => 'Waktu proses', 'body' => 'Rata-rata dan median lama paket dari didata sampai masuk gudang steril.'],
        ['target' => '[data-tour="report-issues"]', 'title' => 'Perlu ditinjau', 'body' => 'Recall, kedaluwarsa, hilang, dan rusak. Bahan rapat mutu bulanan.'],
        ['target' => '[data-tour="report-cycles"]', 'title' => 'Siklus mesin', 'body' => 'Jumlah siklus per metode, yang lolos dan gagal.'],
        ['target' => '[data-tour="report-units"]', 'title' => 'Per unit', 'body' => 'Beban kerja dan kejadian menurut unit pemilik alat.'],
        ['target' => '[data-tour="header-actions"]', 'title' => 'Ekspor', 'body' => 'Unduh CSV untuk Excel, atau cetak / simpan sebagai PDF.'],
    ],

    'cssd.audit' => [
        $panel,
        ['target' => 'input[type="search"]', 'title' => 'Kotak cari', 'body' => 'Kode paket CSSD-…, nama alat, nomor order DO-…, atau nomor siklus LD-….'],
        ['target' => '.table-base', 'title' => 'Hasil', 'body' => 'Klik baris untuk membuka riwayat lengkap paket.'],
    ],

    // ================= UNIT =================
    'unit.dashboard' => [
        ['target' => '.page-hero', 'title' => 'Dashboard unit', 'body' => 'Posisi alat unit Anda, diperbarui otomatis tiap 15 detik.'],
        $panel,
        ['target' => 'text:Lihat Penerimaan', 'closest' => 'div.flex', 'title' => 'Alat siap diterima', 'body' => 'CSSD sedang mengantar alat steril ke unit Anda.'],
        ['target' => 'text:Lihat Paket', 'closest' => 'div.flex', 'title' => 'Paket kedaluwarsa', 'body' => 'Paket di unit yang sudah lewat ED. Jangan dipakai, kirim balik ke CSSD.'],
        ['target' => '.hero-stats', 'title' => 'Kartu zona', 'body' => 'Klik kartu untuk menyaring tabel di bawah menurut zona.'],
        ['target' => 'text:Alat Sedang Berjalan', 'closest' => '.card', 'title' => 'Alat berjalan', 'body' => 'Setiap paket unit Anda yang sedang diproses atau ada di unit.'],
        ['target' => 'text:Order Berjalan', 'closest' => '.card', 'title' => 'Order berjalan', 'body' => 'Order yang belum selesai. Klik untuk melihat rinciannya.'],
        ['target' => '[data-tour="header-actions"]', 'title' => 'Buat order', 'body' => 'Kirim alat kotor ke CSSD.'],
        $menu,
    ],

    'unit.orders' => [
        $panel,
        ['target' => '.table-base', 'title' => 'Daftar order', 'body' => 'Semua order unit Anda dan statusnya. Klik nomor order untuk rinciannya.'],
        ['target' => '[data-tour="header-actions"]', 'title' => 'Buat order', 'body' => 'Kirim alat kotor ke CSSD.'],
        $menu,
    ],

    'unit.orders.create' => [
        $panel,
        ['target' => 'text:Cara Serah Alat Kotor', 'closest' => 'fieldset, div', 'title' => 'Cara serah', 'body' => 'Diantar petugas unit atau dijemput CSSD. IBS selalu dijemput.'],
        ['target' => 'text:Deklarasi Alat yang Dikirim', 'closest' => '.rounded-xl, .card', 'title' => 'Deklarasi', 'body' => 'Nama set/alat + jumlah saja. Sistem otomatis memilih paket unit Anda yang ikut dikirim.'],
        ['target' => 'text:+ Tambah Baris', 'title' => 'Tambah baris', 'body' => 'Satu baris per jenis alat/set.'],
        ['target' => 'input[type="file"]', 'title' => 'Foto bukti', 'body' => 'Minimal 1 foto kondisi alat — bukti bila ada selisih jumlah atau kerusakan.'],
        ['target' => 'text:Urgensi Pasien CITO', 'closest' => 'div', 'title' => 'CITO', 'body' => 'Centang bila alat dibutuhkan segera, lalu isi jam dibutuhkan.'],
        ['target' => 'text:Kirim Order', 'title' => 'Kirim', 'body' => 'Mengirim order ke CSSD.'],
        ['target' => 'text:Kenapa wajib deklarasi', 'closest' => '.card', 'title' => 'Kenapa wajib?', 'body' => 'Penjelasan singkat fungsi deklarasi dan foto.'],
    ],

    'unit.orders.show' => [
        $panel,
        ['target' => 'text:Deklarasi Anda Saat Kirim', 'closest' => '.card', 'title' => 'Deklarasi Anda', 'body' => 'Yang Anda tulis saat membuat order.'],
        ['target' => 'text:Rincian Pendataan CSSD', 'closest' => '.card', 'title' => 'Hasil pendataan', 'body' => 'Hasil hitung fisik CSSD. Muncul setelah CSSD mendata.'],
        ['target' => 'text:Posisi Alat Saat Ini', 'closest' => '.card', 'title' => 'Posisi alat', 'body' => 'Tahap tiap paket order ini sekarang.'],
        ['target' => 'text:Batalkan Order', 'title' => 'Batalkan', 'body' => 'Hanya bisa selama CSSD belum mendata. Wajib beri alasan.'],
        ['target' => 'text:Riwayat Order', 'closest' => '.card', 'title' => 'Riwayat', 'body' => 'Setiap perubahan status order ini.'],
    ],

    'unit.pickups' => [
        $panel,
        ['target' => 'text:Diterima', 'title' => 'Konfirmasi terima', 'body' => 'Klik saat paket dari serah terima ini sudah Anda terima.'],
        ['target' => 'text:Tandai Alat Dipakai', 'closest' => '.card', 'title' => 'Tandai dipakai', 'body' => 'Scan label saat bungkus dibuka (opsional).'],
        ['target' => 'text:Riwayat Penerimaan', 'closest' => '.card', 'title' => 'Riwayat', 'body' => 'Serah terima yang sudah diterima.'],
        $menu,
    ],

    'unit.receipt-scan' => [
        $panel,
        ['target' => '[data-tour="scan-input"]', 'title' => 'Scan label', 'body' => 'Scan tiap paket yang diantar. Serah terima tertutup otomatis setelah semua discan.'],
    ],

    'unit.inventory' => [
        $panel,
        ['target' => 'text:Daftar Alat', 'title' => 'Daftar alat', 'body' => 'Stok steril unit beserta ED-nya. Merah = kedaluwarsa, kuning = ≤30 hari.'],
        ['target' => 'text:Scan Alat', 'title' => 'Scan alat', 'body' => 'Scan label saat bungkus dibuka, selagi labelnya masih ada.'],
        ['target' => 'text:Tandai Dipakai', 'title' => 'Tandai dipakai', 'body' => 'Untuk alat lepasan.'],
        ['target' => 'text:Konfirmasi Pemakaian', 'title' => 'Set dipakai sebagian', 'body' => 'Centang isi set yang dipakai, lalu konfirmasi.'],
        $menu,
    ],

    // ================= BERSAMA =================
    'packages.show' => [
        $panel,
        ['target' => 'text:Informasi Alat', 'closest' => '.card', 'title' => 'Informasi alat', 'body' => 'Unit asal, metode sterilisasi, siklus mesin, tanggal steril, dan ED.'],
        ['target' => 'text:Pindahkan Tahap', 'closest' => '.card', 'title' => 'Pindahkan tahap', 'body' => 'Petugas CSSD memindahkan paket secara manual dari sini.'],
        ['target' => 'text:Riwayat Perpindahan', 'closest' => '.card', 'title' => 'Jejak audit', 'body' => 'Setiap perpindahan: dari, ke, siapa, kapan, cara input. Tidak bisa diubah.'],
        ['target' => 'text:Koreksi Admin', 'title' => 'Koreksi admin', 'body' => 'Hanya untuk salah scan atau alat hilang/rusak. Alasan wajib.'],
    ],

    'notifications' => [
        $panel,
        ['target' => 'text:Tandai semua dibaca', 'title' => 'Tandai dibaca', 'body' => 'Menandai semua notifikasi sudah dibaca.'],
        ['target' => 'text:Buka', 'title' => 'Buka', 'body' => 'Menuju halaman yang terkait dengan notifikasi.'],
        $menu,
    ],
];
