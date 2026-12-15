# ERD: Aplikasi Statistik Atlet Karate

Dokumen ini menjelaskan struktur basis data untuk aplikasi pemantauan statistik atlet karate (Laravel 13 + Inertia.js + Vue 3). Database: MySQL 8.4 LTS atau lebih baru (InnoDB, `utf8mb4`).

Asumsi desain:
- Sistem siap multi-dojo (`dojo_id` pada data utama). Jika hanya satu dojo, cukup isi satu baris `dojos`.
- Indikator, norma, dan sumbu grafik laba-laba bersifat konfigurasi di database, sehingga bisa diubah dari panel admin tanpa mengubah kode.
- Satu atlet memiliki satu penilaian per bulan (`assessments`), berisi nilai mentah dan nilai ternormalisasi 0-100 per indikator.

## 1. Diagram

```mermaid
erDiagram
    DOJOS ||--o{ USERS : has
    DOJOS ||--o{ ATHLETES : has
    DOJOS ||--o{ TRAINING_SESSIONS : holds
    DOJOS ||--o{ RADAR_PROFILES : defines

    USERS ||--o{ ATHLETES : "coaches (coach_id)"
    USERS |o--o| ATHLETES : "athlete account (user_id)"
    USERS ||--o{ ATHLETE_GUARDIANS : is
    ATHLETES ||--o{ ATHLETE_GUARDIANS : has

    INDICATOR_CATEGORIES ||--o{ INDICATORS : groups
    INDICATORS ||--o{ INDICATOR_NORMS : "benchmarked by"
    RADAR_PROFILES ||--o{ RADAR_PROFILE_INDICATORS : contains
    INDICATORS ||--o{ RADAR_PROFILE_INDICATORS : "used as axis"

    ATHLETES ||--o{ ASSESSMENTS : "assessed monthly"
    USERS ||--o{ ASSESSMENTS : "assessed by"
    ASSESSMENTS ||--o{ ASSESSMENT_SCORES : contains
    INDICATORS ||--o{ ASSESSMENT_SCORES : measured
    ATHLETES ||--o{ ATHLETE_TARGETS : has
    INDICATORS ||--o{ ATHLETE_TARGETS : "target for"

    TRAINING_SESSIONS ||--o{ SESSION_ATTENDANCES : records
    ATHLETES ||--o{ SESSION_ATTENDANCES : attends
    ATHLETES ||--o{ WELLNESS_LOGS : reports
    ATHLETES ||--o{ ATHLETE_EVENTS : "context events"
    ATHLETES ||--o{ COACH_NOTES : "noted about"
    USERS ||--o{ COACH_NOTES : writes
    TRAINING_SESSIONS |o--o{ COACH_NOTES : "may relate to"
    ATHLETES ||--o{ ALERTS : triggers
    ATHLETES ||--o{ MONTHLY_REPORTS : receives

    DOJOS {
        bigint id PK
        string name
        string city
        timestamps timestamps
    }
    USERS {
        bigint id PK
        bigint dojo_id FK
        string name
        string email UK
        string password
        string phone "nullable"
        timestamps timestamps
    }
    ATHLETES {
        bigint id PK
        bigint dojo_id FK
        bigint user_id FK "nullable, akun login atlet"
        bigint coach_id FK "nullable, users.id"
        string full_name
        date birth_date
        enum gender "M, F"
        decimal weight_kg
        string belt_rank
        enum discipline "kata, kumite, both"
        enum status "active, injured, inactive"
        string photo_path "nullable"
        timestamps timestamps
    }
    ATHLETE_GUARDIANS {
        bigint id PK
        bigint athlete_id FK
        bigint user_id FK
        string relationship
    }
    INDICATOR_CATEGORIES {
        bigint id PK
        string code UK "physical, technical, tactical, mental, attendance"
        string name
        int sort_order
    }
    INDICATORS {
        bigint id PK
        bigint category_id FK
        string code UK
        string name
        string unit "detik, cm, kali, skor, persen"
        enum direction "higher_is_better, lower_is_better"
        enum input_type "measured, coach_rating, questionnaire, computed"
        enum discipline_scope "all, kata, kumite"
        decimal default_weight "bobot untuk skor total"
        boolean is_active
        timestamps timestamps
    }
    INDICATOR_NORMS {
        bigint id PK
        bigint indicator_id FK
        enum gender "M, F, ALL"
        smallint age_min
        smallint age_max
        string weight_class "nullable"
        decimal worst_value "setara skor 0"
        decimal best_value "setara skor 100"
    }
    RADAR_PROFILES {
        bigint id PK
        bigint dojo_id FK
        string name
        enum discipline "kata, kumite, both"
        boolean is_default
    }
    RADAR_PROFILE_INDICATORS {
        bigint id PK
        bigint radar_profile_id FK
        bigint indicator_id FK
        string axis_label "nullable"
        tinyint axis_order
    }
    ASSESSMENTS {
        bigint id PK
        bigint athlete_id FK
        bigint assessed_by FK "users.id"
        date period "tanggal 1 bulan penilaian"
        enum phase "general_prep, specific_prep, competition, recovery"
        enum status "draft, final"
        decimal overall_score "nullable, 0-100"
        text notes "nullable"
        timestamps timestamps
    }
    ASSESSMENT_SCORES {
        bigint id PK
        bigint assessment_id FK
        bigint indicator_id FK
        decimal raw_value
        decimal normalized_score "0-100"
        bigint norm_id FK "nullable, norma yang dipakai"
    }
    ATHLETE_TARGETS {
        bigint id PK
        bigint athlete_id FK
        bigint indicator_id FK
        date valid_from
        date valid_until "nullable"
        decimal target_score "0-100"
    }
    TRAINING_SESSIONS {
        bigint id PK
        bigint dojo_id FK
        bigint coach_id FK "users.id"
        date session_date
        string session_type "kihon, kata, kumite, conditioning"
        smallint duration_min
        text notes "nullable"
    }
    SESSION_ATTENDANCES {
        bigint id PK
        bigint training_session_id FK
        bigint athlete_id FK
        enum status "present, absent, excused, injured"
        tinyint rpe "nullable, 1-10"
        int srpe_load "nullable, durasi x rpe"
    }
    WELLNESS_LOGS {
        bigint id PK
        bigint athlete_id FK
        date log_date
        decimal sleep_hours "nullable"
        tinyint sleep_quality "1-5"
        tinyint fatigue "1-10"
        text notes "nullable"
    }
    ATHLETE_EVENTS {
        bigint id PK
        bigint athlete_id FK
        enum type "injury, competition, belt_exam, other"
        string title
        date start_date
        date end_date "nullable"
        string result "nullable"
        text notes "nullable"
    }
    COACH_NOTES {
        bigint id PK
        bigint athlete_id FK
        bigint author_id FK "users.id"
        bigint training_session_id FK "nullable"
        text body
        string video_url "nullable"
        string video_timestamp "nullable"
        timestamps timestamps
    }
    ALERTS {
        bigint id PK
        bigint athlete_id FK
        enum type "load_spike, score_decline, missing_assessment"
        enum severity "info, warning, critical"
        string message
        json context "nullable"
        timestamp read_at "nullable"
        timestamp created_at
    }
    MONTHLY_REPORTS {
        bigint id PK
        bigint athlete_id FK
        date period
        string file_path
        timestamp generated_at
    }
```

## 2. Kamus tabel

| Tabel | Fungsi |
| --- | --- |
| `dojos` | Perguruan atau dojo. Pembatas data antar organisasi. |
| `users` | Akun login. Peran dikelola dengan Spatie Permission (`admin`, `coach`, `athlete`, `parent`). |
| `athletes` | Profil atlet. `user_id` diisi jika atlet punya akun sendiri. |
| `athlete_guardians` | Relasi orang tua/wali dengan atlet (many-to-many). Dipakai untuk hak akses orang tua. |
| `indicator_categories` | Kelompok indikator: fisik, teknik, taktik, mental, kehadiran. |
| `indicators` | Definisi indikator, satuan, arah nilai, jenis input, dan bobot. |
| `indicator_norms` | Patokan nilai terburuk (skor 0) dan terbaik (skor 100) per jenis kelamin, rentang usia, dan kelas berat. |
| `radar_profiles` | Konfigurasi grafik laba-laba, misalnya "Profil Kumite" atau "Profil Kata". |
| `radar_profile_indicators` | Daftar 6-8 indikator yang menjadi sumbu pada satu profil, beserta urutannya. |
| `assessments` | Satu sesi penilaian bulanan per atlet. |
| `assessment_scores` | Nilai mentah dan nilai ternormalisasi per indikator dalam satu penilaian. |
| `athlete_targets` | Target skor per atlet per indikator, ditampilkan sebagai lapisan ketiga di grafik. |
| `training_sessions` | Sesi latihan (tanggal, jenis, durasi). |
| `session_attendances` | Kehadiran atlet per sesi, plus RPE dan beban latihan (sRPE). |
| `wellness_logs` | Catatan tidur dan kelelahan atlet. |
| `athlete_events` | Cedera, kejuaraan, ujian sabuk. Menjadi konteks pada grafik tren. |
| `coach_notes` | Catatan pelatih, dengan tautan video dan penanda waktu. |
| `alerts` | Peringatan otomatis hasil pemeriksaan terjadwal. |
| `monthly_reports` | Arsip laporan PDF bulanan. |

## 3. Aturan dan batasan data

**Unik**
- `assessments`: `UNIQUE (athlete_id, period)`.
- `assessment_scores`: `UNIQUE (assessment_id, indicator_id)`.
- `session_attendances`: `UNIQUE (training_session_id, athlete_id)`.
- `radar_profile_indicators`: `UNIQUE (radar_profile_id, indicator_id)` dan `UNIQUE (radar_profile_id, axis_order)`.
- `athlete_guardians`: `UNIQUE (athlete_id, user_id)`.
- `indicators.code` dan `users.email` unik.

**Check constraint**
- `normalized_score`, `target_score`, `overall_score` berada pada rentang 0-100.
- `rpe` pada 1-10, `sleep_quality` pada 1-5, `fatigue` pada 1-10.
- `indicator_norms.best_value <> worst_value`.
- Jumlah indikator aktif pada satu `radar_profile` dibatasi 6-8 (divalidasi di aplikasi).

**Indeks yang disarankan**
- `assessments (athlete_id, period DESC)` untuk tren dan perbandingan bulanan.
- `assessment_scores (indicator_id, assessment_id)` untuk grafik tren per indikator.
- `session_attendances (athlete_id, training_session_id)` dan `training_sessions (dojo_id, session_date)` untuk kehadiran dan beban latihan.
- `alerts (athlete_id, read_at)` untuk daftar peringatan belum dibaca.
- `athlete_events (athlete_id, start_date)`.

**Penghapusan**
- Gunakan `softDeletes` pada `athletes`, `assessments`, dan `users` supaya riwayat tidak hilang.
- `ON DELETE CASCADE` untuk tabel anak yang tidak bermakna tanpa induknya (`assessment_scores`, `radar_profile_indicators`).
- `ON DELETE RESTRICT` untuk `indicators` yang sudah dipakai di `assessment_scores`. Nonaktifkan lewat `is_active`, jangan dihapus.

## 4. Rumus yang tersimpan di data

**Normalisasi nilai mentah ke skor 0-100** memakai norma yang cocok dengan jenis kelamin, usia, dan kelas berat atlet:

```
skor = clamp( (nilai_mentah - worst_value) / (best_value - worst_value) x 100, 0, 100 )
```

Rumus ini berlaku untuk dua arah nilai. Pada sprint (semakin kecil semakin baik), `worst_value` lebih besar dari `best_value`, sehingga hasilnya tetap benar tanpa percabangan.

**Skor total** adalah rata-rata berbobot dari `assessment_scores.normalized_score` dengan `indicators.default_weight`, disimpan di `assessments.overall_score` saat status menjadi `final`.

**Beban latihan (sRPE)**: `srpe_load = training_sessions.duration_min x session_attendances.rpe`. Beban mingguan adalah jumlah `srpe_load` dalam 7 hari.

**Persentase kehadiran** pada bulan tertentu: sesi dengan status `present` dibagi total sesi yang dijadwalkan untuk atlet itu. Nilainya dihitung saat penilaian dibuat dan disimpan sebagai `assessment_scores` untuk indikator kehadiran (`input_type = computed`).

## 5. Urutan migrasi Laravel

1. `dojos`
2. `users` (tambah `dojo_id`) dan tabel Spatie Permission
3. `athletes`, `athlete_guardians`
4. `indicator_categories`, `indicators`, `indicator_norms`
5. `radar_profiles`, `radar_profile_indicators`
6. `assessments`, `assessment_scores`, `athlete_targets`
7. `training_sessions`, `session_attendances`, `wellness_logs`
8. `athlete_events`, `coach_notes`
9. `alerts`, `monthly_reports`

Seeder awal: kategori indikator, indikator bawaan karate (lihat `prd.md`, bagian 6), norma contoh, dan satu profil radar bawaan untuk kumite serta satu untuk kata.
