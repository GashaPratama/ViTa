# VITA — Virtual Interactive Time Assistant

> **AI Co-Pilot Produktivitas & Kesehatan Digital berbasis *Agentic AI*, *Human-in-the-Loop*, dan *Burnout Shield* untuk membantu talenta ekonomi digital menata aktivitas harian, fokus, kolaborasi tim, dan pemulihan secara seimbang.**

Dibangun untuk kompetisi **Tech League 2026 (GDG on Campus IPB University)** — Cabang *Software Development* dengan tema ***"Agentic Era: Human-AI Collaboration in the Digital Economy"***.

### Tautan Cepat
- 🌐 **Live Deployment:** [https://vitaagent.online](https://vitaagent.online)
- 🎬 **Video Demonstrasi:** `[Masukkan URL Video Demonstrasi di sini — misal YouTube / Google Drive]`

### Identitas Tim
| Nama Anggota | Peran | Institusi |
| :--- | :--- | :--- |
| `[Nama Anggota 1]` | Fullstack / AI Agent Engineer | `[Nama Universitas]` |
| `[Nama Anggota 2]` | Frontend / UI-UX Designer | `[Nama Universitas]` |
| `[Nama Anggota 3]` | Backend / Product & QA | `[Nama Universitas]` |

*(Silakan lengkapi tabel identitas tim di atas sesuai data pendaftaran resmi tim).*

---

## 1. Fitur Utama

### 1.1 ViBOT Chat & VITA Live Voice (Terbuka di Semua Paket)
VITA bertindak sebagai agen AI otonom yang terhubung langsung ke *agentic tools* untuk membaca profil kesehatan, memeriksa jadwal aktif & draf, menyusun jadwal aktivitas/olahraga/santai, menghitung skor *Digital Fatigue*, hingga memperbarui menu makan harian sesuai anggaran.

- **ViBOT Chat (`/vibot`):** Ruang obrolan teks dengan riwayat percakapan (*pin*, *rename*, hapus), ringkasan aksi agen, serta *voice-to-text* dan *text-to-speech*.
- **VITA Live Voice:** Asisten suara interaktif berbasis OpenAI Realtime API (WebRTC) dengan *fallback* STT/TTS.
- **Arsitektur Modular (`app/Services/Agent/`):**
  - `app/Services/VitaAgentService.php` — *Orchestrator* utama untuk *tool-calling loop*, bypass sapaan murni (0 kredit), pembatasan riwayat percakapan, sesi *Realtime Voice*, dan audit `AgentLog`.
  - `app/Services/Agent/AgentPromptBuilder.php` — Pembangun *system prompt*, konteks personalisasi pengguna, dan kesadaran jam tidur (`Asia/Jakarta`).
  - `app/Services/Agent/AgentToolRegistry.php` — Registrasi skema *tools* untuk OpenAI Chat Completions dan Realtime API.
  - `app/Services/Agent/Tools/` — *Handler* eksekusi per domain (`ActivityToolHandler`, `WorkoutToolHandler`, `ApprovalToolHandler`, `ProfileToolHandler`, dan `ScheduleValidationHelper`).

### 1.2 *Burnout Shield*, *Digital Fatigue Score*, & *Human-in-the-Loop*
- **Pusat Persetujuan (`/approvals`):** Setiap rekomendasi jadwal baru dari AI disertai **Alasan Penjadwalan VITA** dan masuk sebagai draf sebelum aktif di kalender. Pengguna dapat meninjau, mengedit, menyetujui, atau menolak secara satuan maupun massal.
- **Aktivitas Harian (`/schedules/work`) & Jadwal Olahraga (`/schedules/sport`):** Dilengkapi input jadwal manual (**Tambah Kegiatan** & **Tambah Olahraga** *unlimited* di semua paket), arsip otomatis jadwal terlewat (`ArchiveMissedSchedules`), serta ekspor kalender `.ics`.
- **Burnout Shield & Late Meal Guard:** Otomatis mendeteksi jadwal kerja di luar jam layar normal, pada hari libur, atau saat *Digital Fatigue Score* tinggi (≥ 70/100) dengan tawaran pemindahan slot aman atau **jeda pemulihan 15 menit**, serta peringatan ramah bila makan malam terlalu dekat dengan jam tidur (≤ 2 jam).

### 1.3 Manajemen Tim Kerja (*Multi-Team*)
- **Daftar Tim (`/teams`):** Menampilkan grid kartu seluruh tim yang diikuti/dimiliki pengguna lengkap dengan peran (`Team Lead` / `Anggota`), divisi, jumlah anggota, rata-rata *Digital Fatigue*, dan badge kuota tim sesuai paket.
- **Detail Tim (`/teams/{team}`):** Menampilkan ringkasan departemen, kapasitas anggota, **Rata-rata Digital Fatigue**, **Anggota Berisiko Burnout**, **Total Jam Fokus Tim Minggu Ini**, **Daftar Anggota** (dengan avatar/inisial, email, *promote*, dan keluar/keluarkan anggota), **Kode & Tautan Undangan** (`/teams?undangan=KODE` yang otomatis membuka modal Gabung Tim), serta **Export Laporan Ringkasan Mingguan Tim (PDF)** (`/teams/{team}/report/pdf`) khusus paket **Pro & Ultra**.
- **Kapasitas Tim per Paket:** **Free** maks. `1 tim`, **Pro** maks. `5 tim`, **Ultra** `Unlimited`.

### 1.4 Sistem Paket & Kredit AI (`/plans`)
VITA menggunakan **1 pool kredit AI gabungan** (*ViBOT Chat* + *VITA Live Voice*) dengan **reset otomatis setiap tanggal 1 pukul 07:00 WIB (`Asia/Jakarta`)** tanpa memerlukan cron job. Batas dasar paket **Free (`1×`)** diatur dinamis oleh admin dan otomatis dikalikan **`5×` (Pro)** serta **`10×` (Ultra)**.

| Fitur | Free (`1×`) | Pro (`5×`) | Ultra (`10×`) |
| :--- | :---: | :---: | :---: |
| **Harga** | `Rp 0 / bulan` | `Rp 49.000 / bulan` | `Rp 89.000 / bulan` |
| **Kuota Kredit AI / Siklus** | `1×` *(dinamis dari Admin)* | `5×` *(dinamis dari Admin)* | `10×` *(dinamis dari Admin)* |
| **ViBOT Chat & VITA Live Voice** | ✓ | ✓ | ✓ |
| **Analisis Foto Jadwal (Vision)** | — | ✓ | ✓ |
| **Siklus Reset** | Tgl 1, 07:00 WIB | Tgl 1, 07:00 WIB | Tgl 1, 07:00 WIB |
| **Tambah Jadwal & Olahraga Manual** | Unlimited | Unlimited | Unlimited |
| **Burnout Shield & Pusat Persetujuan** | ✓ | ✓ | ✓ |
| **Pengingat & Bot WhatsApp (-30 mnt)** | — | ✓ | ✓ |
| **Kapasitas Tim Kerja** | Maks. 1 tim | Maks. 5 tim | Unlimited |
| **Export Laporan Tim (PDF)** | — | ✓ | ✓ |
| **Bantuan via WhatsApp** | Standar | Prioritas | Prioritas Utama |

> **Catatan WhatsApp & Akun:** Verifikasi nomor WhatsApp dan pengiriman kode OTP di halaman **Profil & Kebiasaan (`/health-profile`)** tetap terbuka untuk **semua paket** (termasuk Free). *Feature gating* `canUseWhatsappBot()` hanya membatasi pengingat jadwal otomatis (`vita:send-wa-reminders`) dan balasan chat interaktif 2-arah pada webhook WhatsApp (`POST /api/webhooks/whatsapp`). Halaman `/health-profile` dan `/plans` juga menggunakan layout fokus tanpa sidebar untuk pengalaman pengaturan akun yang lebih bersih.

### 1.5 Admin Panel (`/admin`)
Akun dengan `role = 'admin'` diarahkan langsung ke Admin Panel khusus (dengan navigasi terpisah `MENU ADMIN` tanpa elemen user biasa):
- **Admin Dashboard (`/admin`):** Ringkasan total pengguna, distribusi paket (`Free / Pro / Ultra`), total token hari ini, prospek upgrade (Free ≥ 80% kuota siklus), ringkasan token 7 hari terakhir, 5 pengguna terbaru, dan kartu **Konfigurasi Sistem** dengan popup edit cepat.
- **Monitoring Token & Estimasi Biaya API (`/admin/tokens`):** Grafik harian **ViBOT vs VITA Live Voice** (`7 / 14 / 30 Hari`), kalkulasi **Total Estimasi Biaya OpenAI API** dalam **USD & IDR** berdasarkan token API riil, serta tabel **Pengguna Token Tertinggi**.
- **Manajemen Pengguna & Plan (`/admin/users`):** Pencarian nama/email, filter (`Semua`, `Free`, `Pro`, `Ultra`, `Admin`), ubah role (dengan proteksi *self-demote*), ubah plan beserta masa aktif (30 hari / permanen / tanggal kustom), dan tombol **Reset Kuota** untuk siklus berjalan.
- **Pengaturan Sistem (`/admin/settings`):** Mengatur batas dasar kuota Free (dengan preview otomatis `Pro 5×` & `Ultra 10×`), nomor WhatsApp Admin, asumsi kurs & tarif API per 1 juta token, serta sakelar darurat **Jeda AI Sementara (Maintenance AI)**.

### 1.6 Progressive Web App (Installable Web App)
VITA mendukung instalasi langsung ke layar utama perangkat (**PWA**) melalui `public/manifest.webmanifest` dan Service Worker (`public/sw.js`):
- **Android / Chrome / Edge:** Menampilkan banner **"Pasang Aplikasi VITA"** secara otomatis saat memenuhi syarat PWA (mode `standalone`), dengan strategi *Network-First* untuk navigasi HTML agar sesi login & data dashboard selalu aktual, serta *Cache-First* untuk aset statis lokal (`/build/*`, `/icons/*`).
- **iOS Safari:** Dilengkapi `apple-touch-icon.png` (`180×180`), meta tag `apple-mobile-web-app-*`, dan panduan pemasangan ringkas 1 baris (*Share → Tambah ke Layar Utama*) yang otomatis tersembunyi saat sudah dijalankan dalam mode `standalone`.

---

## 2. Tech Stack

| Lapisan | Teknologi & Versi |
| :--- | :--- |
| **Backend** | PHP `^8.3`, Laravel Framework `^13.17`, Laravel Tinker `^3.0` |
| **Frontend** | Blade Templates, Vanilla JavaScript (WebRTC Realtime Audio & Drag-and-Drop), Bootstrap 5, Tailwind CSS `^4.0.0`, Vite `^8.0.0`, Tipografi **Plus Jakarta Sans** & **IBM Plex Mono** |
| **Database** | MySQL 8.0+ (produksi) / SQLite (pengembangan & pengujian PHPUnit) |
| **AI & Voice API** | OpenAI API — Chat & Vision (`gpt-4.1-mini`), Realtime Voice WebRTC (`gpt-realtime-mini`), Text-to-Speech (`gpt-4o-mini-tts`) |
| **Messaging API** | Fonnte WhatsApp REST API (`https://api.fonnte.com/send` & Webhook 2-arah) |
| **Hosting & Deployment** | Hostinger (`https://vitaagent.online`) |

---

## 3. Prasyarat Sistem

Pastikan lingkungan lokal memenuhi kebutuhan berikut:
- **PHP** `>= 8.3` (ekstensi: `mbstring`, `pdo_mysql`, `pdo_sqlite`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`, `fileinfo`)
- **Composer** `>= 2.6`
- **Node.js** `>= 20.x` & **NPM** `>= 10.x`
- **MySQL** `>= 8.0` / MariaDB `>= 10.6` (atau SQLite untuk uji cepat)
- **API Key OpenAI** (`OPENAI_API_KEY`) untuk fitur ViBOT, VITA Live Voice, dan analisis foto/dokumen
- **Device Token Fonnte** (`FONNTE_TOKEN`) *(opsional, dibutuhkan untuk OTP WhatsApp, bot 2-arah, dan pengingat otomatis)*

---

## 4. Variabel Lingkungan (`.env`)

Salin `.env.example` menjadi `.env`, lalu sesuaikan variabel utama berikut (**jangan pernah mengunggah token/secret asli ke repositori**):

| Variabel | Keterangan | Contoh / Default |
| :--- | :--- | :--- |
| `APP_NAME` | Nama aplikasi | `VITA` |
| `APP_URL` | URL utama aplikasi | `http://localhost:8000` |
| `DB_CONNECTION` | Driver database (`mysql` atau `sqlite`) | `mysql` |
| `DB_HOST` / `DB_PORT` | Host & port database | `127.0.0.1` / `3306` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Kredensial database lokal | `vita_db` / `root` / *(kosong)* |
| `OPENAI_API_KEY` | API Key OpenAI untuk chat, vision, dan voice | `sk-...` |
| `OPENAI_MODEL` | Model utama *tool calling* & multimodal | `gpt-4.1-mini` |
| `OPENAI_CONVERSATION_MODEL` | Model percakapan teks | `gpt-4.1-mini` |
| `OPENAI_REALTIME_MODEL` | Model WebRTC Realtime Voice | `gpt-realtime-mini` |
| `OPENAI_TTS_MODEL` / `OPENAI_TTS_VOICE` | Model & suara *fallback* TTS | `gpt-4o-mini-tts` / `echo` |
| `VITA_REALTIME_ENABLED` | Aktifkan jalur Realtime WebRTC | `true` |
| `VITA_ADMIN_WHATSAPP` | Nomor WA admin default untuk tombol upgrade (tanpa `+`) | `628xxxxxxxxxx` |
| `VITA_FREE_AI_DAILY_TOKENS` | Batas default dasar paket Free sebelum override DB `settings` | `60000` |
| `FONNTE_TOKEN` | Device Token dari dashboard Fonnte | *(token Fonnte Anda)* |
| `FONNTE_API_URL` | Endpoint kirim pesan Fonnte | `https://api.fonnte.com/send` |
| `FONNTE_WEBHOOK_SECRET` | Secret query `?token=...` untuk validasi *webhook* | *(string acak rahasia)* |

> **Catatan Webhook Fonnte:** Arahkan URL webhook di dashboard Fonnte ke:
> `https://domain-anda/api/webhooks/whatsapp?token=ISI_FONNTE_WEBHOOK_SECRET`

---

## 5. Panduan Instalasi & Menjalankan Secara Lokal

1. **Clone repositori**
   ```bash
   git clone <URL_REPOSITORI_ANDA>
   cd vita-app
   ```

2. **Install dependency backend & frontend**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment & application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Lengkapi `.env` dengan kredensial database, `OPENAI_API_KEY`, `VITA_ADMIN_WHATSAPP`, serta kredensial Fonnte bila menguji integrasi WhatsApp.

4. **Buat symlink storage & jalankan migrasi (+ seeder)**
   ```bash
   php artisan storage:link
   php artisan migrate --seed
   ```

5. **Jalankan asset bundler & server lokal**
   Buka dua terminal terpisah:
   ```bash
   # Terminal 1 — Server Laravel (http://localhost:8000)
   php artisan serve

   # Terminal 2 — Vite dev server (atau gunakan `npm run build` untuk produksi)
   npm run dev
   ```

6. **Jalankan Laravel Scheduler (opsional untuk pengingat WA & menu harian otomatis)**
   ```bash
   php artisan schedule:work
   ```
   *(Di server produksi, daftarkan cron `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`).*

7. **Menjalankan pengujian otomatis (PHPUnit)**
   ```bash
   php artisan test
   ```

---

## 6. Akun Demo & Pengujian Tier

Demi keamanan, `DatabaseSeeder` sengaja **tidak** membuat akun `admin` secara otomatis (seluruh akun baru otomatis ber-role `user` dan paket `free`). Untuk pengujian lokal maupun penjurian, akun dapat disiapkan dengan cara berikut:

### A. Pengujian di Deployment Produksi (`https://vitaagent.online/login`)
| Tier / Role | Email | Password | Catatan Pengujian |
| :--- | :--- | :--- | :--- |
| **User Free (`1×`)** | `[demo-free@vitaagent.online]` | `[VitaDemo2026!]` | Uji ViBOT/Voice, batas maks. 1 tim, & *gate* Vision/WA Bot |
| **User Pro / Ultra (`5×` / `10×`)** | `[demo-pro@vitaagent.online]` | `[VitaDemo2026!]` | Uji Analisis Foto Jadwal, Multi-Tim, & Bot/Pengingat WA |
| **Admin** | `[admin@vitaagent.online]` | `[VitaAdmin2026!]` | Uji `/admin`, `/admin/tokens`, `/admin/users`, & `/admin/settings` |

*(Ganti kredensial dalam tanda kurung dengan akun demo sintetis aktif pada server produksi; jangan gunakan data pribadi sensitif).*

### B. Mengatur Role Admin & Paket Tier di Lokal
1. Daftar akun melalui halaman `/register` dan selesaikan verifikasi email OTP.
2. Untuk menjadikan akun sebagai **Admin**, ubah kolom `role` pada tabel `users` menjadi `'admin'` melalui phpMyAdmin / SQL client.
3. Untuk mengubah paket user (`free`, `pro`, atau `ultra`) secara cepat lewat Artisan CLI (atau lewat `/admin/users`):
   ```bash
   php artisan vita:set-plan user@example.com pro --days=30
   php artisan vita:set-plan user@example.com ultra
   php artisan vita:set-plan user@example.com free
   ```

---

## 7. Contoh Alur Pengujian (*Usage Scenarios*)

- **ViBOT Chat & *Burnout Shield*:** Masuk ke `/vibot`, ketik *"Buatkan jadwal belajar coding malam ini jam 22:30 selama 30 menit"*. Burnout Shield akan mendeteksi jam larut, menawarkan pemindahan slot aman atau *override* dengan **Jeda Pemulihan 15 Menit** ke `/approvals`.
- **Analisis Foto Jadwal (Pro & Ultra):** Di `/vibot`, klik tombol lampiran (bertanda `PRO` untuk user Free) lalu unggah foto/PDF jadwal kuliah/UAS — VITA otomatis mengekstrak seluruh jadwal menjadi draf di `/approvals`.
- **Multi-Tim & Pemantauan Burnout:** Buka `/teams`, buat beberapa tim (sesuai batas paket), klik kartu tim untuk membuka `/teams/{team}`, dan bagikan tautan undangan `/teams?undangan=KODE`.
- **Monitoring Biaya & Mode Darurat Admin:** Login sebagai admin (otomatis masuk ke `/admin`), ubah batas dasar Free di `/admin/settings` dan cek perubahan otomatis pada `/plans`, pantau estimasi biaya USD/IDR di `/admin/tokens`, atau aktifkan sakelar **Jeda AI Sementara** untuk menguji mode pemeliharaan AI.

---

## 8. Lisensi & Pernyataan

### Lisensi
Proyek ini dirilis di bawah lisensi **[MIT License](https://opensource.org/licenses/MIT)**.

### Pustaka & Layanan Pihak Ketiga
- **[Laravel Framework](https://laravel.com)** — *Backend web framework* PHP.
- **[OpenAI API](https://platform.openai.com)** — *LLM Tool Calling*, *Multimodal Vision*, *Realtime Voice (WebRTC)*, dan *Text-to-Speech*.
- **[Fonnte](https://fonnte.com)** — Gateway WhatsApp API untuk OTP, *webhook* 2-arah, dan notifikasi jadwal.
- **[Bootstrap 5](https://getbootstrap.com)**, **[Tailwind CSS](https://tailwindcss.com)**, & **[Vite](https://vite.dev)** — *Styling* dan *asset bundler* frontend.

### Deklarasi Penggunaan Alat Bantu AI
Sesuai ketentuan orisinalitas kompetisi **Tech League 2026**, tim pengembang menyatakan bahwa alat bantu AI (*AI coding assistant*) digunakan secara bertanggung jawab sebagai pendamping dalam proses *refactoring*, penulisan dokumentasi, dan percepatan implementasi kode, sementara arsitektur sistem, perancangan fitur, integrasi *tool calling*, pengujian alur bisnis, serta validasi keamanan sepenuhnya dirancang, ditinjau, dan diverifikasi oleh tim pengembang.
