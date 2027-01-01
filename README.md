# VITA (Virtual Intelligent Assistant)

**Platform Agen AI untuk Optimalisasi Fokus dan Kesehatan Kerja Tim**

VITA adalah platform *AI Co-Pilot* produktivitas dan kesehatan digital yang dirancang dengan arsitektur ***agentic tool calling*** dan ***human-in-the-loop (HITL)***. Alih-alih langsung memodifikasi jadwal pengguna secara sepihak, agen AI VITA membaca konteks biometrik, kebiasaan layar, daftar tugas, dan beban kerja tim melalui *tool* terstruktur, lalu menempatkan setiap usulan jadwal baru sebagai draf yang wajib ditinjau dan disetujui manusia—dilengkapi proteksi **Burnout Shield** untuk mencegah kelelahan digital.

- 🌐 **Live Deployment:** [https://vitaagent.online](https://vitaagent.online)
- 🏆 **Kompetisi:** Tech League 2026 — GDG on Campus IPB University (*Software Development*)
- 👥 **Tim:** **Sukadi Sukada** — Telkom University Kampus Purwokerto

---

## 1. Key Features

- **ViBOT Chat & VITA Live Voice (WebRTC & Vision):**
  - Percakapan teks kontekstual (`/vibot`) lengkap dengan riwayat (*pin*, *rename*, hapus) dan ringkasan *tool* yang dieksekusi agen.
  - Interaksi suara *real-time* berbasis **OpenAI Realtime API (WebRTC)** beserta *fallback* Text-to-Speech (`/vita/speak`).
  - **Analisis Foto & Dokumen Jadwal (Vision)** untuk mengekstrak daftar jadwal dari gambar (`jpg`, `png`, `webp`), `pdf`, `txt`, `csv`, atau `ics` menjadi draf terstruktur (tersedia di paket Pro & Ultra).
- **Burnout Shield & Digital Fatigue Score (0–100):**
  - Menghitung skor *Digital Fatigue* secara dinamis (`FatigueScoreService`) berdasarkan durasi tidur, jam layar aktif, beban kerja harian (`deep_work`), aktivitas di luar jam kerja/hari libur, serta sesi pemulihan olahraga dan santai.
  - **Burnout Shield** otomatis mendeteksi usulan kerja di luar jam layar normal, pada hari libur, atau saat skor kelelahan tinggi (≥ 70/100), menawarkan pemindahan ke slot aman atau penyisipan **Jeda Pemulihan 15 Menit**, ditambah **Late Meal Guard** bila makan malam terlalu dekat dengan jam tidur (≤ 2 jam).
- **Pusat Persetujuan (*Human-in-the-Loop Approval Gate*):**
  - Seluruh usulan jadwal baru dari AI (`draft_work_schedule`, `draft_gym_schedule`, `draft_leisure_schedule`) disimpan terlebih dahulu di tabel `gym_recommendations` berstatus `pending` disertai *AI reasoning* dan deteksi bentrok.
  - Pengguna memegang kendali penuh di `/approvals` untuk mengedit, menyetujui (satuan maupun *batch*), atau menolak sebelum jadwal masuk ke `active_schedules` dan ekspor kalender `.ics`.
- **Rekomendasi Menu Harian & Pengingat WhatsApp (H-30, H-15, H-0):**
  - Penyusunan otomatis 3 menu harian (sarapan, makan siang, makan malam) sesuai *fitness goal* dan batas anggaran makan harian (`daily_food_budget`) melalui *command* `vita:generate-daily-meals`.
  - Pengingat otomatis WhatsApp pada **H-30, H-15, dan H-0** sebelum jadwal dimulai (`vita:send-wa-reminders`) serta bot WhatsApp interaktif 2-arah via *webhook* Fonnte (`POST /api/webhooks/whatsapp`) untuk menggeser atau membatalkan jadwal langsung dari chat.
- **Manajemen Tim Kerja & Ekspor Laporan PDF:**
  - Kolaborasi *multi-team* (`/teams` & `/teams/{team}`) dengan kode/tautan undangan, manajemen peran (`Team Lead` & `Anggota`), pemantauan rata-rata *Digital Fatigue Score*, jumlah anggota berisiko burnout, dan estimasi jam fokus/lembur tim.
  - Ekspor **Laporan Ringkasan Mingguan Tim (PDF)** (`/teams/{team}/report/pdf`) untuk paket Pro & Ultra, ditambah dukungan **Progressive Web App (PWA)** dan **Admin Panel** (`/admin`) untuk monitoring token serta kuota AI.

---

## 2. Tech Stack

| Komponen | Teknologi & Versi Aktual | Keterangan |
| :--- | :--- | :--- |
| **Backend** | PHP `^8.3`, Laravel Framework `^13.17`, Laravel Tinker `^3.0` | Arsitektur MVC + modular Agent Services (`app/Services/Agent/`) |
| **Frontend** | Blade Templates, Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, Tailwind CSS `^4.0.0`, Vite `^8.0.0`, `laravel-vite-plugin` `^3.1` | Tipografi Plus Jakarta Sans & IBM Plex Mono, Vanilla JS (WebRTC & multimodal upload) |
| **Visualisasi & PWA** | Chart.js `4.4.7`, Web App Manifest (`public/manifest.webmanifest`), Service Worker (`public/sw.js`) | Grafik alokasi waktu harian, *fatigue breakdown*, dan instalasi aplikasi (PWA) |
| **Database** | MySQL 8.0+ / MariaDB 10.6+ (Produksi) & SQLite (Pengembangan/Testing) | Eloquent ORM dengan 40+ migrasi terstruktur |
| **AI & Voice Engine** | OpenAI API (`gpt-4.1-mini`, `gpt-realtime-mini`, `gpt-4o-mini-tts`) | *Agentic tool calling*, multimodal Vision/PDF, WebRTC Realtime Voice, & TTS |
| **Messaging Gateway** | Fonnte WhatsApp API (`https://api.fonnte.com/send` & Webhook 2-arah) | Verifikasi OTP nomor WA, pengingat jadwal otomatis, dan bot chat 2-arah |
| **Testing & Tooling** | PHPUnit `^12.5.12`, Laravel Pint `^1.27`, Concurrently `^10.0.3` | Pengujian otomatis dan standar gaya kode PHP |

---

## 3. System Prerequisites

Pastikan lingkungan pengembangan lokal memenuhi persyaratan berikut sebelum instalasi:

- **PHP** `>= 8.3` dengan ekstensi aktif: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `tokenizer`, `xml`
- **Composer** `>= 2.6`
- **Node.js** `>= 20.x` & **NPM** `>= 10.x`
- **Database:** MySQL `>= 8.0` / MariaDB `>= 10.6` (atau SQLite 3 untuk pengujian lokal cepat)
- **Akun & API Key Pihak Ketiga:**
  - **OpenAI API Key** (wajib untuk ViBOT Chat, VITA Live Voice, analisis file/foto, dan rekomendasi menu harian)
  - **Fonnte Device Token** (opsional di lokal; dibutuhkan untuk OTP WhatsApp, pengingat H-30/H-15/H-0, dan *webhook* 2-arah)
  - **SMTP Mail Server** (opsional di lokal; dapat menggunakan `MAIL_MAILER=log` untuk melihat OTP verifikasi email di `storage/logs/laravel.log`)

---

## 4. Environment Variables

Salin `.env.example` menjadi `.env`, lalu sesuaikan variabel berikut. **Jangan pernah menuliskan atau mengunggah API key/password asli ke repositori.**

| Variabel | Wajib | Default / Contoh Placeholder | Keterangan |
| :--- | :---: | :--- | :--- |
| `APP_NAME` | Ya | `VITA` | Nama aplikasi yang ditampilkan di UI & email |
| `APP_ENV` | Ya | `local` / `production` | Lingkungan eksekusi aplikasi |
| `APP_KEY` | Ya | *(dihasilkan `key:generate`)* | Kunci enkripsi aplikasi Laravel |
| `APP_DEBUG` | Ya | `true` (lokal) / `false` (prod) | Mode debug Laravel |
| `APP_URL` | Ya | `http://localhost:8000` | URL dasar aplikasi (untuk tautan & aset storage) |
| `DB_CONNECTION` | Ya | `sqlite` atau `mysql` | Driver database aktif |
| `DB_HOST` | Opsional* | `127.0.0.1` | Host server MySQL (*wajib jika `mysql`*) |
| `DB_PORT` | Opsional* | `3306` | Port server MySQL |
| `DB_DATABASE` | Opsional* | `vita_db` | Nama database MySQL |
| `DB_USERNAME` | Opsional* | `root` | Username database MySQL |
| `DB_PASSWORD` | Opsional* | `<DB_PASSWORD_ANDA>` | Password database MySQL |
| `SESSION_DRIVER` | Ya | `database` | Penyimpanan sesi pengguna |
| `CACHE_STORE` | Ya | `database` | Penyimpanan cache & lock scheduler |
| `QUEUE_CONNECTION` | Ya | `database` (atau `sync` di shared hosting) | Driver antrean pekerjaan |
| `MAIL_MAILER` | Ya | `log` / `smtp` | Driver pengiriman email OTP verifikasi & reset password |
| `MAIL_HOST` / `MAIL_PORT` | Opsional | `smtp.example.com` / `587` | Host & port SMTP |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | Opsional | `<SMTP_USER>` / `<SMTP_APP_PASSWORD>` | Kredensial akun SMTP |
| `MAIL_FROM_ADDRESS` | Opsional | `noreply@vitaagent.online` | Alamat pengirim email |
| `OPENAI_API_KEY` | Ya | `<OPENAI_API_KEY_ANDA>` | API Key OpenAI untuk chat, vision, dan voice |
| `OPENAI_BASE_URL` | Opsional | `https://api.openai.com/v1` | Endpoint dasar OpenAI API |
| `OPENAI_MODEL` | Opsional | `gpt-4.1-mini` | Model utama *tool calling* & multimodal |
| `OPENAI_CONVERSATION_MODEL` | Opsional | `gpt-4.1-mini` | Model percakapan teks |
| `OPENAI_REALTIME_MODEL` | Opsional | `gpt-realtime-mini` | Model OpenAI Realtime Voice (WebRTC) |
| `OPENAI_TTS_MODEL` | Opsional | `gpt-4o-mini-tts` | Model Text-to-Speech |
| `OPENAI_TTS_VOICE` | Opsional | `echo` | Profil suara TTS & Realtime Voice |
| `VITA_REALTIME_ENABLED` | Opsional | `true` | Mengaktifkan sesi WebRTC VITA Live Voice |
| `FONNTE_TOKEN` | Opsional | `<FONNTE_DEVICE_TOKEN_ANDA>` | Device token dari dashboard Fonnte |
| `FONNTE_API_URL` | Opsional | `https://api.fonnte.com/send` | Endpoint pengiriman pesan WhatsApp Fonnte |
| `FONNTE_WEBHOOK_SECRET` | Opsional | `<STRING_ACAK_RAHASIA>` | Token verifikasi *query* `?token=...` pada webhook Fonnte |
| `VITA_ADMIN_WHATSAPP` | Opsional | `628xxxxxxxxxx` | Nomor WhatsApp admin default (tanpa tanda `+`) |
| `VITA_FREE_AI_DAILY_TOKENS` | Opsional | `60000` | Batas dasar kredit AI paket Free (`1×`) sebelum override dari Admin Panel |
| `ALLOW_SIMULATED_CHECKOUT` | Opsional | `false` | Aktifkan (`true`) hanya pada mode demo untuk mengizinkan konfirmasi simulasi checkout paket internal |

> **Catatan Webhook Fonnte:** Arahkan URL webhook di dashboard Fonnte ke `https://domain-anda/api/webhooks/whatsapp?token=<FONNTE_WEBHOOK_SECRET>`.

---

## 5. Getting Started

Ikuti langkah berikut untuk menjalankan VITA di lingkungan lokal:

1. **Clone repositori**
   ```bash
   git clone https://github.com/GashaPratama/ViTa.git
   cd ViTa
   ```
   *(Jika struktur folder berada di dalam subdirektori `vita-app`, masuk ke `cd vita-app`.)*

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Salin konfigurasi environment & buat application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Buka file `.env`, lalu isi konfigurasi database (`DB_*`), `OPENAI_API_KEY`, serta `FONNTE_*` bila ingin menguji integrasi WhatsApp.

4. **Jalankan migrasi database & buat symlink storage**
   ```bash
   php artisan migrate
   php artisan storage:link
   ```
   *(Jika menggunakan `DB_CONNECTION=sqlite`, pastikan file `database/database.sqlite` sudah tersedia sebelum menjalankan migrasi.)*

5. **Build aset frontend & jalankan server lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Aplikasi dapat diakses di `http://localhost:8000`. Untuk mode pengembangan dengan *hot reload*, jalankan `npm run dev` di terminal terpisah.

6. **Menjalankan Scheduler (Pengingat WA & Menu Harian Otomatis)**
   Proyek ini mendaftarkan dua tugas terjadwal di `routes/console.php`:
   - `vita:generate-daily-meals` — dijalankan setiap jam untuk membuat menu harian pengguna yang belum tersedia hari itu.
   - `vita:send-wa-reminders` — dijalankan setiap menit untuk mengirim pengingat WhatsApp pada **H-30, H-15, dan H-0**.

   Untuk menjalankan scheduler di lokal:
   ```bash
   php artisan schedule:work
   ```
   Sedangkan di server produksi (misalnya Hostinger Cron Jobs), daftarkan cron per menit berikut:
   ```cron
   * * * * * php /path/to/project/artisan schedule:run >> /dev/null 2>&1
   ```

7. **Perintah Tambahan yang Berguna (Opsional)**
   ```bash
   # Mengubah paket pengguna (free, pro, ultra) via Artisan CLI
   php artisan vita:set-plan user@example.com pro --days=30

   # Menjalankan test suite PHPUnit
   php artisan test
   ```

---

## 6. Usage Example

Berikut contoh alur kolaborasi **Manusia + Agen AI** di VITA yang memperlihatkan *agentic tool calling*, *Burnout Shield*, dan *Human-in-the-Loop*:

1. **Pengguna mengirim prompt di ViBOT (`/vibot`) atau VITA Live Voice:**
   > *"Tolong jadwalkan coding fitur pembayaran malam ini jam 22:30 selama 60 menit."*
2. **Agen AI menjalankan *tool calling* secara berantai (`VitaAgentService`):**
   - Memanggil `get_all_user_schedules` untuk memeriksa jadwal aktif dan draf pending.
   - Memanggil `draft_work_schedule` yang menjalankan validasi di `ScheduleValidationHelper` & `FatigueScoreService`.
3. **Burnout Shield mengevaluasi risiko:**
   - Karena jam `22:30` berada di luar jam kerja layar normal (atau skor *Digital Fatigue* ≥ 70/100), agen **menahan pembuatan jadwal** dan memunculkan dialog **Peringatan Burnout Shield** dengan dua pilihan:
     - **Pindah ke Jam Kerja Aman** (slot bebas terdekat di hari kerja berikutnya), atau
     - **Tetap Buat + Jeda 15 Menit** (membuat draf kerja sekaligus menyisipkan draf `Jeda Pemulihan Burnout Shield (15 Menit)` setelahnya).
4. **Draf masuk ke Pusat Persetujuan (`/approvals`) — *Human-in-the-Loop*:**
   - Jadwal belum langsung aktif di kalender dan belum memengaruhi metrik kerja aktif.
   - Pengguna meninjau **Alasan Penjadwalan VITA**, lalu memilih **Setujui (ACC)** (atau **Tolak**) secara satuan maupun *batch*.
5. **Aktivasi & Pengingat Otomatis:**
   - Setelah di-ACC, draf berpindah ke `active_schedules`, tampil di `/schedules/work`, dapat diekspor ke `.ics`, dan (untuk pengguna Pro/Ultra dengan nomor WA terverifikasi) akan menerima pengingat otomatis di WhatsApp pada **H-30, H-15, dan H-0**.

---

## 7. Demo Credentials

Untuk keperluan pengujian *smoke test* juri pada *live deployment*:

- **URL:** [https://vitaagent.online](https://vitaagent.online)
- **Email:** `[ISI_EMAIL_AKUN_DEMO_DUMMY]`
- **Password:** `[ISI_PASSWORD_AKUN_DEMO]`

> **Catatan:** Akun demo di atas berisi data sintetis (*dummy*) berupa profil kesehatan, contoh jadwal aktivitas/olahraga, dan tim kerja sehingga dapat langsung digunakan untuk menguji alur ViBOT, Burnout Shield, Pusat Persetujuan, dan analitik tim tanpa perlu registrasi ulang.

---

## 8. License & Acknowledgments

### Lisensi
Proyek ini dilisensikan di bawah **[MIT License](https://opensource.org/licenses/MIT)** (sesuai `composer.json`).

### Atribusi Pustaka & API Pihak Ketiga
- **[Laravel Framework](https://laravel.com)** — *Backend web framework* PHP.
- **[OpenAI API](https://platform.openai.com)** — *LLM Tool Calling*, *Multimodal Vision*, *Realtime Voice (WebRTC)*, dan *Text-to-Speech*.
- **[Fonnte](https://fonnte.com)** — Gateway WhatsApp API untuk OTP, *webhook* interaktif 2-arah, dan notifikasi jadwal.
- **[Tailwind CSS](https://tailwindcss.com)**, **[Bootstrap 5](https://getbootstrap.com)**, & **[Vite](https://vite.dev)** — *UI styling* dan *frontend build tool*.
- **[Chart.js](https://www.chartjs.org)** — Visualisasi data alokasi waktu dan metrik kesehatan digital.

### Tim Pengembang — Sukadi Sukada (Telkom University Kampus Purwokerto)
- **Gasha Pratama Mahardika**
- **Ataya Fatih Aqila**
- **Dwi Yanti Faradila Rahmadani**
- **Alfian Fakhri Maulana**
