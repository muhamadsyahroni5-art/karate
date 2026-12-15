# PRD: Aplikasi Statistik Atlet Karate

| | |
| --- | --- |
| Versi | 0.2 (draf) |
| Tanggal | 15 Desember 2026 |
| Stack | Laravel 13 + MySQL + Inertia.js + Vue 3 + Tailwind CSS |
| Dokumen terkait | `erd.md` |

## 1. Ringkasan

Aplikasi web untuk memantau perkembangan atlet karate setiap bulan. Pelatih memasukkan hasil tes dan penilaian, lalu sistem mengubahnya menjadi **grafik laba-laba (radar)** dengan skala 0-100, membandingkan bulan ini dengan bulan lalu dan target, serta menampilkan tren jangka panjang. Atlet dan orang tua dapat melihat perkembangan melalui tampilan yang interaktif dan modern.

## 2. Latar belakang dan masalah

- Perkembangan atlet biasanya dicatat di buku atau spreadsheet terpisah sehingga sulit dibandingkan antar bulan.
- Hasil tes berbeda satuan (detik, sentimeter, jumlah pengulangan, skor pelatih), sehingga tidak bisa digabung dalam satu gambaran.
- Beban latihan dan kelelahan jarang dipantau, padahal berkaitan dengan risiko cedera dan overtraining.
- Atlet dan orang tua tidak punya gambaran jelas tentang kemajuan dan area yang perlu diperbaiki.

## 3. Tujuan dan indikator keberhasilan

| Tujuan | Ukuran keberhasilan (target awal) |
| --- | --- |
| Penilaian bulanan terdokumentasi | 90% atlet aktif memiliki penilaian final setiap bulan |
| Input data cepat bagi pelatih | Input satu penilaian atlet selesai kurang dari 5 menit |
| Perkembangan mudah dipahami | Atlet dan orang tua membuka dashboard minimal sekali per bulan |
| Deteksi dini risiko | Peringatan beban latihan dan penurunan nilai muncul otomatis tanpa input tambahan |
| Laporan | Laporan PDF bulanan dibuat dengan satu klik |

Target di atas adalah usulan awal dan perlu disepakati dengan pelatih.

## 4. Pengguna dan peran

| Peran | Kebutuhan utama |
| --- | --- |
| **Admin dojo** | Mengelola akun, atlet, indikator, norma, dan profil grafik. |
| **Pelatih** | Memasukkan penilaian, kehadiran, catatan; melihat seluruh atlet binaannya; menerima peringatan. |
| **Atlet** | Melihat grafik, tren, target, dan catatan pelatih milik sendiri. |
| **Orang tua/wali** | Melihat grafik dan laporan bulanan anaknya (hanya baca). |

### Matriks hak akses

| Fitur | Admin | Pelatih | Atlet | Orang tua |
| --- | --- | --- | --- | --- |
| Kelola pengguna dan dojo | ✓ | | | |
| Kelola indikator, norma, profil radar | ✓ | | | |
| Kelola data atlet | ✓ | ✓ (atlet binaan) | | |
| Input penilaian bulanan | ✓ | ✓ | | |
| Input kehadiran dan sRPE | ✓ | ✓ | RPE sendiri | |
| Isi kuesioner wellness | | | ✓ | |
| Lihat dashboard atlet | ✓ | ✓ (binaan) | Diri sendiri | Anak sendiri |
| Catatan pelatih | Tulis/baca | Tulis/baca | Baca (yang dibagikan) | Baca (yang dibagikan) |
| Unduh laporan PDF | ✓ | ✓ | ✓ | ✓ |
| Terima peringatan | ✓ | ✓ | | |

## 5. Ruang lingkup

### MVP (rilis 1)
- Autentikasi, peran, dan manajemen atlet.
- Indikator bawaan dan konfigurasi sumbu (6 indikator) lewat panel admin.
- Input penilaian bulanan dengan normalisasi otomatis 0-100.
- Dashboard atlet: grafik laba-laba dengan perbandingan bulan ini, bulan lalu, dan target.
- Grafik tren per indikator (6-12 bulan).
- Kehadiran latihan dan beban latihan (sRPE).
- Catatan pelatih dan peristiwa konteks (cedera, kejuaraan, ujian sabuk).

### Rilis 2
- Hingga 8 sumbu, profil terpisah untuk kata dan kumite.
- Peringatan otomatis (notifikasi di aplikasi dan email).
- Laporan PDF bulanan.
- Kuesioner wellness dan mental.
- Perbandingan antar atlet dan terhadap rata-rata kategori.

### Di luar lingkup awal
- Aplikasi mobile native (antarmuka web dibuat responsif).
- Integrasi sensor atau wearable.
- Analisis video otomatis.
- Pembayaran dan manajemen keanggotaan.

## 6. Indikator

Grafik laba-laba memakai 6-8 sumbu. Setiap indikator memiliki cara ukur yang dapat diulang setiap bulan.

| Kategori | Indikator | Cara ukur | Jenis input |
| --- | --- | --- | --- |
| Fisik | Kecepatan | Sprint 10 m, waktu reaksi, pukulan gyaku-zuki 10 detik | Terukur |
| Fisik | Kekuatan dan daya ledak | Lompat vertikal atau jauh, push-up 1 menit, plank | Terukur |
| Fisik | Daya tahan | Yo-Yo test atau lari 1,6 km, pemulihan detak jantung | Terukur |
| Fisik | Kelincahan dan fleksibilitas | T-test, sit-and-reach, tinggi tendangan | Terukur |
| Teknik | Teknik dasar (kihon) | Rubrik pelatih skala 1-10 | Penilaian pelatih |
| Teknik/Taktik | Kata: skor teknis dan atletik (kriteria WKF) | Penilaian pelatih | Penilaian pelatih |
| Taktik | Kumite: rasio poin, akurasi serangan, maai | Data sparring dan penilaian pelatih | Terukur + penilaian pelatih |
| Mental | Ketenangan, konsentrasi, percaya diri | Kuesioner 5-10 pertanyaan (skala 1-5) | Kuesioner |
| Konsistensi | Kehadiran latihan | Persentase hadir per bulan | Dihitung otomatis |

**Profil bawaan**
- Profil MVP (6 sumbu): Kecepatan, Kekuatan/Daya Ledak, Daya Tahan, Teknik Dasar, Mental, Kehadiran.
- Profil lengkap (8 sumbu): tambahkan Kelincahan/Fleksibilitas dan Taktik (kumite) atau Kata.

Indikator dan sumbu dapat diubah admin tanpa mengubah kode.

### Normalisasi
```
skor = clamp( (nilai_mentah - worst) / (best - worst) x 100, 0, 100 )
```
- `worst` dan `best` diambil dari norma yang sesuai jenis kelamin, usia, dan kelas berat.
- Rumus bekerja untuk indikator "semakin besar semakin baik" maupun "semakin kecil semakin baik".
- Nilai norma awal ditetapkan bersama pelatih kepala, bukan oleh sistem.

## 7. Kebutuhan fungsional

Prioritas: **P0** = wajib MVP, **P1** = rilis 2.

### 7.1 Autentikasi dan pengguna
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-01 | Login dan logout dengan email dan kata sandi (Laravel Breeze/Fortify). | P0 |
| F-02 | Peran admin, pelatih, atlet, orang tua dengan Spatie Permission. | P0 |
| F-03 | Pengguna hanya melihat data sesuai perannya dan dojo-nya. | P0 |
| F-04 | Pengaturan ulang kata sandi lewat email. | P0 |

### 7.2 Manajemen atlet
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-10 | CRUD atlet: nama, tanggal lahir, jenis kelamin, berat badan, sabuk, disiplin (kata/kumite/keduanya), status. | P0 |
| F-11 | Menghubungkan atlet dengan pelatih, akun atlet, dan orang tua/wali. | P0 |
| F-12 | Pencarian, filter (sabuk, disiplin, status), dan pengurutan daftar atlet. | P0 |
| F-13 | Unggah foto profil. | P1 |

### 7.3 Indikator dan norma
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-20 | Admin mengelola indikator: nama, satuan, arah nilai, jenis input, bobot, aktif/nonaktif. | P0 |
| F-21 | Admin mengelola norma (worst/best) per jenis kelamin, rentang usia, kelas berat. | P0 |
| F-22 | Admin mengelola profil radar: memilih 6-8 indikator dan urutan sumbu. | P0 |
| F-23 | Indikator yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan. | P0 |

### 7.4 Penilaian bulanan
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-30 | Pelatih membuat penilaian untuk atlet pada bulan tertentu; satu penilaian per atlet per bulan. | P0 |
| F-31 | Form input menampilkan semua indikator profil radar atlet, dengan satuan dan petunjuk cara ukur. | P0 |
| F-32 | Sistem menghitung skor 0-100 saat nilai diisi dan menampilkannya langsung (pratinjau). | P0 |
| F-33 | Status draf dan final; penilaian final menghitung skor total berbobot. Final hanya dapat diubah oleh admin. | P0 |
| F-34 | Menandai fase latihan (persiapan umum, khusus, pertandingan, pemulihan). | P1 |
| F-35 | Input massal: satu tabel untuk beberapa atlet sekaligus pada satu indikator. | P1 |
| F-36 | Impor nilai dari CSV. | P1 |

### 7.5 Dashboard dan grafik
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-40 | Grafik laba-laba dengan tiga lapisan: bulan ini, bulan lalu, target. | P0 |
| F-41 | Pemilih bulan untuk membandingkan dua periode mana pun. | P0 |
| F-42 | Tooltip pada setiap sumbu menampilkan nilai mentah, skor, dan selisih dari periode pembanding. | P0 |
| F-43 | Grafik garis tren per indikator selama 6-12 bulan, dengan penanda peristiwa (cedera, kejuaraan, ujian sabuk). | P0 |
| F-44 | Kartu ringkasan: skor total, indikator naik terbanyak, indikator turun terbanyak. | P0 |
| F-45 | Mode gelap dan terang. | P1 |
| F-46 | Perbandingan atlet dengan rata-rata kategori usia/berat di dojo. | P1 |
| F-47 | Ekspor grafik sebagai gambar. | P1 |

### 7.6 Latihan, kehadiran, dan beban
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-50 | Pelatih membuat sesi latihan (tanggal, jenis, durasi) dan mencatat kehadiran. | P0 |
| F-51 | Pelatih atau atlet mengisi RPE (1-10) setelah sesi; sistem menghitung sRPE = durasi x RPE. | P0 |
| F-52 | Grafik beban latihan mingguan per atlet. | P0 |
| F-53 | Persentase kehadiran bulanan dihitung otomatis dan menjadi nilai indikator kehadiran. | P0 |
| F-54 | Kuesioner tidur dan kelelahan. | P1 |

### 7.7 Catatan dan konteks
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-60 | Catatan pelatih per atlet, opsional terkait sesi, dengan opsi dibagikan ke atlet/orang tua. | P0 |
| F-61 | Peristiwa konteks: cedera, kejuaraan, ujian sabuk, beserta tanggal dan hasil. | P0 |
| F-62 | Tautan video latihan dengan penanda waktu pada catatan. | P1 |

### 7.8 Peringatan dan laporan
| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| F-70 | Peringatan beban naik: beban mingguan melebihi rata-rata 4 minggu terakhir lebih dari 30% (ambang dapat diatur). | P1 |
| F-71 | Peringatan penurunan: skor indikator atau skor total turun dua bulan berturut-turut. | P1 |
| F-72 | Peringatan penilaian bulanan belum diisi hingga tanggal tertentu. | P1 |
| F-73 | Daftar peringatan di aplikasi dan notifikasi email; peringatan dapat ditandai sudah dibaca. | P1 |
| F-74 | Laporan PDF bulanan per atlet (grafik radar, tren, catatan), dibuat dengan satu klik dan diarsipkan. | P1 |

Ambang pada F-70 dan F-71 adalah nilai awal yang umum dipakai dan perlu ditinjau bersama pelatih.

## 8. Kebutuhan non-fungsional

| Area | Kebutuhan |
| --- | --- |
| Kinerja | Dashboard atlet termuat kurang dari 2 detik pada koneksi seluler normal; grafik dirender di sisi klien. |
| Responsif | Seluruh halaman nyaman dipakai di ponsel (360 px) hingga desktop. Input penilaian dapat dilakukan dari ponsel di dojo. |
| Keamanan | Hash kata sandi, proteksi permintaan lintas situs (`PreventRequestForgery`), otorisasi lewat Policy per model, pembatasan data per dojo dan per peran. |
| Privasi | Data atlet termasuk anak-anak. Akses orang tua dan atlet dibatasi pada data sendiri; catatan pelatih bersifat privat kecuali dibagikan. Perlu persetujuan orang tua untuk atlet di bawah umur. |
| Ketersediaan data | Cadangan basis data MySQL harian dengan uji pemulihan berkala; soft delete untuk atlet, penilaian, dan pengguna. |
| Aksesibilitas | Kontras warna memadai, grafik dilengkapi tabel data alternatif, dapat dioperasikan dengan keyboard. |
| Bahasa | Antarmuka berbahasa Indonesia; teks disimpan di berkas terjemahan agar mudah ditambah bahasa lain. |
| Kualitas | Pengujian otomatis (Pest/PHPUnit) untuk rumus normalisasi, skor total, kehadiran, sRPE, dan aturan peringatan. |

## 9. Arsitektur dan teknologi

| Lapisan | Pilihan |
| --- | --- |
| Backend | Laravel 13 (rilis 17 Maret 2026), PHP 8.3-8.5 (minimum 8.3) |
| Frontend | Inertia.js + Vue 3 (Composition API, `<script setup>`), Vite |
| UI | Tailwind CSS + shadcn-vue atau komponen headless sejenis |
| Grafik | ApexCharts (radar, garis, batang). ECharts sebagai alternatif bila perlu tampilan lebih kaya. |
| Autentikasi | Starter kit resmi Laravel untuk Inertia + Vue, atau Laravel Fortify |
| Peran | spatie/laravel-permission (pastikan memakai versi yang kompatibel dengan Laravel 13) |
| Database | MySQL 8.4 LTS atau lebih baru (InnoDB, `utf8mb4`) |
| Antrean dan jadwal | Laravel Queue dengan driver `database` + Scheduler (peringatan, pembuatan PDF); `Queue::route()` untuk memisahkan antrean PDF dan notifikasi |
| PDF | Browsershot (grafik dirender sebagai gambar) atau DomPDF |
| Pengujian | Pest atau PHPUnit |

Pola umum: controller Laravel mengembalikan `Inertia::render()` dengan data siap pakai; perhitungan normalisasi dan skor total berada di service class sehingga mudah diuji.

### Catatan Laravel 13

- Laravel 13 mewajibkan PHP 8.3 atau lebih baru dan mendukung hingga PHP 8.5. Server pengembangan dan produksi harus memenuhi syarat ini.
- Dukungan perbaikan bug Laravel 13 berlaku hingga Q3 2027 dan perbaikan keamanan hingga 17 Maret 2028, sehingga cukup untuk masa pengembangan MVP dan rilis 2.
- Otorisasi controller memakai atribut `#[Authorize]` dan `#[Middleware]` yang tersedia di Laravel 13, sehingga aturan akses per peran terlihat langsung pada method terkait.
- Perlindungan permintaan lintas situs memakai middleware `PreventRequestForgery` bawaan; tidak perlu konfigurasi tambahan untuk form Inertia.
- Fitur AI bawaan Laravel 13 (Laravel AI SDK) tidak dipakai pada MVP.
- Sebelum memulai, periksa kompatibilitas Laravel 13 untuk setiap paket pihak ketiga (Spatie Permission, Browsershot atau DomPDF, starter kit) pada saat proyek diinisialisasi.

### Catatan MySQL

- Gunakan mesin InnoDB dan charset `utf8mb4` agar relasi (foreign key) dan karakter nama atlet tersimpan dengan benar.
- Nilai ukur disimpan sebagai `DECIMAL`, bukan `FLOAT`, agar skor ternormalisasi akurat (misalnya `DECIMAL(8,2)` untuk nilai mentah dan `DECIMAL(5,2)` untuk skor 0-100).
- Batasan rentang (skor 0-100, RPE 1-10, kualitas tidur 1-5) ditegakkan sebagai `CHECK` constraint, yang dijalankan MySQL mulai versi 8.0.16, dan divalidasi juga di aplikasi.
- Kolom `alerts.context` memakai tipe `JSON`.
- Kolom `period` pada penilaian bertipe `DATE` (tanggal 1 bulan penilaian), bukan timestamp, agar tidak terpengaruh zona waktu.
- Keunikan `(athlete_id, period)` pada `assessments` dapat bentrok dengan baris yang sudah di-soft delete. Pulihkan (restore) penilaian yang terhapus alih-alih membuat baru, dan validasi hal ini di aplikasi.
- Indeks mengikuti `erd.md`; seluruh foreign key dibuat dengan `foreignId()->constrained()` pada migrasi.
- Cadangan: dump MySQL atau snapshot server setiap hari, dengan uji pemulihan berkala.

## 10. Halaman utama

| Halaman | Isi |
| --- | --- |
| Dashboard pelatih | Ringkasan atlet binaan, peringatan, penilaian yang belum diisi bulan ini. |
| Daftar atlet | Tabel dengan pencarian, filter, dan skor total terakhir. |
| Profil atlet | Tab: Ringkasan (radar + kartu), Tren, Latihan, Catatan, Peristiwa, Laporan. |
| Form penilaian | Input per indikator, pratinjau skor, simpan draf atau finalkan. |
| Sesi latihan | Daftar sesi, input kehadiran dan RPE. |
| Admin: Indikator | Indikator, norma, dan profil radar. |
| Admin: Pengguna | Akun, peran, relasi orang tua dan atlet. |
| Dashboard atlet / orang tua | Tampilan baca saja: radar, tren, target, laporan. |

## 11. Alur utama

1. Pelatih membuka profil atlet dan memilih **Buat penilaian** untuk bulan berjalan.
2. Pelatih mengisi nilai tes; sistem menampilkan skor 0-100 secara langsung.
3. Pelatih menyimpan sebagai draf, lalu memfinalkan.
4. Sistem menghitung skor total dan memperbarui grafik laba-laba serta tren.
5. Atlet atau orang tua membuka dashboard dan membandingkan bulan ini dengan bulan lalu dan target.
6. Pada akhir bulan, sistem membuat laporan PDF dan mengirim peringatan bila ada beban naik atau penurunan nilai.

## 12. Tahapan pengerjaan (usulan)

| Tahap | Isi | Perkiraan |
| --- | --- | --- |
| 0. Persiapan | Finalisasi indikator, norma awal, dan profil bersama pelatih; desain antarmuka | 1-2 minggu |
| 1. Fondasi | Proyek Laravel 13 + MySQL + Inertia + Vue, autentikasi, peran, CRUD atlet, migrasi dan seeder | 2 minggu |
| 2. Inti penilaian | Indikator, norma, form penilaian, normalisasi, skor total | 2-3 minggu |
| 3. Dashboard | Radar tiga lapisan, tren, kartu ringkasan, pemilih bulan | 2 minggu |
| 4. Latihan | Sesi, kehadiran, sRPE, catatan dan peristiwa | 2 minggu |
| 5. Uji dan rilis MVP | Pengujian, uji coba dengan 1 kelompok latihan, perbaikan | 2 minggu |
| 6. Rilis 2 | Peringatan, laporan PDF, wellness, perbandingan kategori | 4 minggu |

Perkiraan waktu bersifat kasar untuk satu pengembang penuh waktu dan akan bergeser sesuai ukuran tim.

## 13. Risiko dan mitigasi

| Risiko | Mitigasi |
| --- | --- |
| Pelatih enggan memasukkan data setiap bulan | Mulai dari 6 sumbu dengan tes sederhana; input dari ponsel; input massal di rilis 2. |
| Norma tidak sesuai kondisi atlet lokal | Norma dapat diubah admin; mulai dari patokan pelatih kepala dan sesuaikan setelah 2-3 bulan data. |
| Penilaian pelatih subjektif | Rubrik tertulis per skala, dan penilai yang sama untuk satu atlet. |
| Data anak-anak sensitif | Pembatasan akses per peran, persetujuan orang tua, cadangan dan enkripsi koneksi (HTTPS). |
| Grafik radar menyesatkan bila indikator terlalu banyak | Batasi 6-8 sumbu; sediakan grafik tren sebagai pelengkap. |
| Paket pihak ketiga belum kompatibel dengan Laravel 13 | Periksa kompatibilitas di tahap 0; siapkan alternatif (misalnya Policy dan Gate bawaan sebagai pengganti paket peran). |
| Hosting belum mendukung PHP 8.3+ atau MySQL 8.4 | Pastikan spesifikasi server atau hosting di tahap 0 sebelum pengembangan dimulai. |

## 14. Pertanyaan terbuka

1. Aplikasi untuk satu dojo atau beberapa dojo? Desain basis data sudah siap multi-dojo, tetapi antarmuka admin lintas dojo hanya dibuat bila diperlukan.
2. Fokus awal pada atlet kata, kumite, atau keduanya?
3. Siapa yang menetapkan norma awal (worst/best) untuk tiap indikator dan kategori usia?
4. Apakah atlet mengisi RPE dan kuesioner sendiri, atau pelatih yang memasukkannya?
5. Apakah perlu bahasa Inggris untuk kejuaraan atau pelatih asing?
6. Bagaimana penyimpanan video latihan: tautan eksternal (YouTube/Drive) atau unggah langsung?
