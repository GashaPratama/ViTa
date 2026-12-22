# VITA — Virtual Interactive Time Assistant

> **AI Co-Pilot Produktivitas & Kesehatan Digital berbasis *Agentic AI*, *Human-in-the-Loop*, dan *Burnout Shield* untuk membantu talenta ekonomi digital menata aktivitas harian, fokus, dan pemulihan secara seimbang.**

Dibangun untuk kompetisi **Tech League 2026 (GDG on Campus IPB University)** — Cabang *Software Development* dengan tema ***"Agentic Era: Human-AI Collaboration in the Digital Economy"***.

### Tautan Cepat
- 🌐 **Live Deployment:** [https://vitaagent.online](https://vitaagent.online)
- 👀 **Preview Hub:** [https://vitaagent.online/preview](https://vitaagent.online/preview)
- 🎬 **Video Demonstrasi:** `[Masukkan URL Video Demonstrasi di sini — misal YouTube / Google Drive]`

---

## 1. Key Features

### 1.1 Agen AI Otonom Berbasis *Tool Calling* (Arsitektur Modular)
VITA tidak sekadar menjawab obrolan teks, melainkan bertindak sebagai agen otonom yang terhubung langsung dengan 17 *agentic tools* untuk membaca profil kesehatan, mengecek jadwal aktif dan draf, menyusun jadwal aktivitas/olahraga/santai, menghitung skor kelelahan, hingga memperbarui menu makan harian sesuai anggaran.

Orkestrasi agen dipecah secara modular di bawah `app/Services/Agent/`:
- `app/Services/VitaAgentService.php` — *Orchestrator* utama untuk *tool-calling loop* (hingga 8 iterasi), sesi *Realtime Voice*, dan pencatatan audit `AgentLog`.
- `app/Services/Agent/AgentPromptBuilder.php` — Pembangun *system prompt*, konteks personalisasi pengguna, kesadaran jam tidur (WIB), dan aturan perilaku per kanal (`voice`, `chat`, `whatsapp`, `profile_update`).
- `app/Services/Agent/AgentToolRegistry.php` — Registrasi skema definisi seluruh *tools* untuk OpenAI Chat Completions maupun OpenAI Realtime API.
- `app/Services/Agent/Tools/` — *Handler* eksekusi per domain:
  - `ActivityToolHandler.php` (Aktivitas Harian, tugas pending, *reschedule*, pembatalan, penyelesaian, dan unggah file)
  - `WorkoutToolHandler.php` (draf Jadwal Olahraga & kelengkapan detail fokus/lokasi)
  - `ApprovalToolHandler.php` (persetujuan dan penolakan draf di Pusat Persetujuan)
  - `ProfileToolHandler.php` (biometrik, *Digital Fatigue*, profil kesehatan, dan menu makan sesuai budget)
  - `ScheduleValidationHelper.php` (validasi bentrok jadwal, jendela bangun/tidur, dan evaluasi *Burnout Shield*)

### 1.2 *Risk-Based Human-in-the-Loop* (Pusat Persetujuan)
VITA menerapkan mekanisme kendali manusia (*Human-in-the-Loop*) agar keputusan AI tetap transparan dan dapat diaudit (*Explainable AI*):
- Setiap rekomendasi jadwal baru dari AI disertai **Alasan Keputusan VITA & Dampak Energi** dan masuk ke **Pusat Persetujuan** sebelum aktif di kalender pengguna (terutama wajib pada interaksi suara *VITA Assistant* serta saat terdeteksi bentrok atau risiko *Burnout Shield* pada kanal teks ViBOT & WhatsApp).
- Pengguna dapat meninjau, mengedit hari/jam, menyetujui, atau menolak draf secara satuan maupun massal—baik melalui UI web maupun perintah eksplisit lewat suara/chat.

### 1.3 *Burnout Shield* & Pemantauan *Digital Fatigue Score*
- **Digital Fatigue Score (`FatigueScoreService`):** Menghitung skor kelelahan harian secara dinamis berdasarkan profil tidur, beban aktivitas layar harian (sadar hari kerja vs hari libur), lembur di luar jam kerja, serta sesi pemulihan (olahraga dan istirahat) yang diselesaikan.
- **Burnout Shield:** Otomatis mendeteksi apabila pengguna menjadwalkan aktivitas kerja/belajar di luar jam layar normal, pada hari libur, atau saat skor kelelahan tinggi (≥ 70/100). VITA menawarkan pemindahan ke slot jam kerja aman terdekat, atau tetap menjadwalkan dengan **jeda pemulihan 15 menit** otomatis bila pengguna mengonfirmasi urgensi.
- **Late Meal Guard:** Memberi peringatan ramah saat jadwal makan malam terlalu dekat dengan jam tidur (≤ 2 jam).

### 1.4 Integrasi *Omnichannel* WhatsApp 2-Arah (Fonnte)
- **Verifikasi OTP Nomor WhatsApp:** Pengguna dapat menghubungkan dan memverifikasi nomor WhatsApp di halaman Profil melalui kode OTP 6 digit berbasis *Cache* (berlaku 5 menit) dengan popup modal interaktif.
- **Bot 2-Arah dengan Memori Konteks (`POST /api/webhooks/whatsapp`):** Dilindungi validasi *webhook secret token* (`hash_equals`) dan *rate limiting* (`throttle:20,1`). Terhubung penuh ke `VitaAgentService` dengan memori percakapan tersimpan di sesi `"WhatsApp Bot"`, sehingga pengguna dapat mengecek jadwal, membuat draf, menyetujui/menolak Pusat Persetujuan, atau menandai kegiatan selesai langsung dari WhatsApp.
- **Pengingat Jadwal Otomatis Setiap 15 Menit (`vita:send-wa-reminders`):** Dijalankan melalui Laravel Scheduler (`everyMinute()`), mengirim notifikasi berformat khusus pada **H-30 menit**, **H-15 menit**, dan **H-0 (waktu mulai)** dengan opsi cepat untuk **Ubah jadwal** atau **Batalkan** tanpa pernah membatalkan/menyelesaikan kegiatan secara sepihak.

### 1.5 Dukungan Analisis Dokumen & Gambar (*Multimodal*)
- Pengguna dapat mengunggah atau *drag-and-drop* foto (`jpg`, `jpeg`, `png`, `webp`) maupun dokumen (`pdf`, `txt`, `csv`, `ics`, maks. 5 MB) melalui **ViBOT** maupun *voice-triggered dropzone* di **VITA Assistant**.
- VITA mampu mengekstrak daftar jadwal (misalnya jadwal kuliah, jadwal UAS, atau daftar tugas bertanggal) dan otomatis mengarahkannya ke kategori **Aktivitas Harian** atau **Jadwal Olahraga**, dengan dukungan jam mulai dan durasi opsional.

---

## 2. Tech Stack

| Lapisan | Teknologi & Versi |
| :--- | :--- |
| **Backend** | PHP `^8.3`, Laravel Framework `^13.17`, Laravel Tinker `^3.0` |
| **Frontend** | Blade Templates, Vanilla JavaScript (WebRTC Realtime Audio & Drag-and-Drop), Tailwind CSS `^4.0.0` (`@tailwindcss/vite`), Bootstrap 5, Vite `^8.0.0`, `laravel-vite-plugin ^3.1` |
| **Database** | MySQL 8.0+ (produksi) / SQLite (dukungan pengembangan lokal) |
| **AI & Voice API** | OpenAI API — Chat & Multimodal (`gpt-4.1-mini`), Realtime Voice WebRTC (`gpt-realtime-mini`), Text-to-Speech (`gpt-4o-mini-tts`) |
| **Messaging API** | Fonnte WhatsApp REST API (`https://api.fonnte.com/send` & Webhook 2-arah) |
| **Hosting & Deployment** | Hostinger (Production Hosting di `https://vitaagent.online`) |

---

## 3. System Prerequisites

Pastikan lingkungan pengembangan lokal memenuhi kebutuhan minimal berikut:
- **PHP** `>= 8.3` (dengan ekstensi standar Laravel: `mbstring`, `pdo_mysql`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`, `fileinfo`)
- **Composer** `>= 2.6`
- **Node.js** `>= 20.x` & **NPM** `>= 10.x`
- **MySQL** `>= 8.0` (atau MariaDB `>= 10.6` / SQLite untuk uji cepat)
- **Akun & API Key OpenAI** (untuk fitur VITA Assistant, ViBOT, dan personalisasi)
- **Akun & Device Token Fonnte** (untuk fitur OTP WhatsApp, bot 2-arah, dan pengingat otomatis)
- **Opsional:** `ngrok` atau Cloudflare Tunnel untuk meneruskan *webhook* Fonnte ke `localhost` saat pengujian lokal

---

## 4. Environment Variables

Salin `.env.example` menjadi `.env`, lalu sesuaikan variabel berikut. **Jangan pernah mengunggah token atau *secret* asli ke repositori.**

| Variabel | Keterangan | Contoh / Default |
| :--- | :--- | :--- |
| `APP_NAME` | Nama aplikasi | `VITA` |
| `APP_ENV` | Lingkungan aplikasi | `local` / `production` |
| `APP_KEY` | Kunci enkripsi Laravel (diisi via `artisan key:generate`) | `base64:...` |
| `APP_URL` | URL utama aplikasi | `http://localhost:8000` |
| `DB_CONNECTION` | Driver database (`mysql` atau `sqlite`) | `mysql` |
| `DB_HOST` | Host server database | `127.0.0.1` |
| `DB_PORT` | Port database | `3306` |
| `DB_DATABASE` | Nama database | `vita_db` |
| `DB_USERNAME` | Username database | `root` |
| `DB_PASSWORD` | Password database | *(kosongkan / isi sesuai lokal)* |
| `OPENAI_API_KEY` | API Key OpenAI untuk chat, multimodal, dan voice | `sk-...` |
| `OPENAI_BASE_URL` | Base URL OpenAI API (opsional) | `https://api.openai.com/v1` |
| `OPENAI_MODEL` | Model utama untuk *tool calling* & analisis dokumen | `gpt-4.1-mini` |
| `OPENAI_CONVERSATION_MODEL` | Model percakapan teks | `gpt-4.1-mini` |
| `OPENAI_REALTIME_MODEL` | Model WebRTC Realtime Voice | `gpt-realtime-mini` |
| `OPENAI_TTS_MODEL` | Model *fallback* Text-to-Speech | `gpt-4o-mini-tts` |
| `OPENAI_TTS_VOICE` | Karakter suara TTS | `echo` |
| `VITA_REALTIME_ENABLED` | Aktifkan/nonaktifkan jalur Realtime WebRTC | `true` |
| `FONNTE_TOKEN` | Device Token dari dashboard Fonnte | *(token Fonnte Anda)* |
| `FONNTE_API_URL` | Endpoint kirim pesan Fonnte | `https://api.fonnte.com/send` |
| `FONNTE_WEBHOOK_SECRET` | Token rahasia query `?token=...` untuk validasi *webhook* | *(string acak rahasia)* |

Contoh blok konfigurasi tambahan di `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vita_db
DB_USERNAME=root
DB_PASSWORD=

OPENAI_API_KEY=your_openai_api_key_here
OPENAI_MODEL=gpt-4.1-mini
OPENAI_CONVERSATION_MODEL=gpt-4.1-mini
OPENAI_REALTIME_MODEL=gpt-realtime-mini
OPENAI_TTS_MODEL=gpt-4o-mini-tts
OPENAI_TTS_VOICE=echo
VITA_REALTIME_ENABLED=true

FONNTE_TOKEN=your_fonnte_device_token_here
FONNTE_API_URL=https://api.fonnte.com/send
FONNTE_WEBHOOK_SECRET=your_random_webhook_secret_here
```

> **Catatan Webhook Fonnte:** Atur URL *webhook* pada dashboard Fonnte ke:
> `https://domain-anda/api/webhooks/whatsapp?token=ISI_FONNTE_WEBHOOK_SECRET`

---

## 5. Getting Started

Ikuti langkah berurutan berikut untuk menjalankan VITA secara lokal:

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

3. **Siapkan file environment & application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Buka `.env` lalu lengkapi kredensial database, `OPENAI_API_KEY`, `FONNTE_TOKEN`, dan `FONNTE_WEBHOOK_SECRET`.

4. **Buat symlink storage & jalankan migrasi database**
   ```bash
   php artisan storage:link
   php artisan migrate
   ```

5. **Build asset frontend**
   ```bash
   npm run build
   ```
   *(Atau gunakan `npm run dev` untuk mode pengembangan dengan HMR).*

6. **Jalankan server aplikasi**
   ```bash
   php artisan serve
   ```
   Aplikasi dapat diakses di `http://localhost:8000`.

7. **Jalankan Laravel Scheduler (wajib untuk pengingat WhatsApp otomatis)**
   Buka terminal terpisah dan jalankan:
   ```bash
   php artisan schedule:work
   ```
   *(Pada server produksi, daftarkan cron `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`).*

---

## 6. Usage Example

Berikut alur penggunaan *end-to-end* yang dapat diuji langsung:

### Skenario A — Interaksi Teks (ViBOT / WhatsApp) & *Burnout Shield*
1. Buka **ViBOT** di aplikasi web (atau kirim pesan ke nomor WhatsApp bot VITA setelah verifikasi OTP di halaman **Profil**).
2. Ketik: `"Cek skor Digital Fatigue dan jadwal saya hari ini dong."` — VITA memanggil tool `get_all_user_schedules` serta membaca skor *Digital Fatigue* terbaru.
3. Ketik: `"Buatkan jadwal belajar coding malam ini jam 22:30 selama 30 menit."`
4. Karena pukul `22:30` berada di luar jam layar profil, **Burnout Shield** aktif dan menawarkan pemindahan ke slot jam kerja aman esok pagi atau tetap membuat dengan jeda pemulihan 15 menit.
5. Balas `"Buat saja"` — VITA mengeksekusi *override* dengan menyisipkan draf aktivitas **belajar coding** beserta **Jeda Pemulihan Burnout Shield (15 Menit)** ke Pusat Persetujuan.

### Skenario B — Interaksi Suara (*VITA Assistant*) ke Pusat Persetujuan
1. Klik tombol melayang **VITA Assistant** di pojok kanan bawah dan aktifkan **VITA Voice**.
2. Ucapkan: `"Tolong buatkan jadwal jogging besok jam 4 sore selama 30 menit di taman kota."`
3. VITA memanggil `draft_gym_schedule`, menyimpan draf ke **Pusat Persetujuan** lengkap dengan alasan keputusan dan dampak energi, lalu merespons secara lisan agar pengguna meninjau di Pusat Persetujuan.
4. Buka menu **Pusat Persetujuan** (atau perintahkan lewat suara: *"Setujui jadwal jogging tadi"*) untuk mengaktifkan jadwal ke agenda.

### Skenario C — Menerima & Merespons Pengingat WhatsApp 15 Menit
1. Saat sebuah jadwal aktif mendekati waktu mulai (**H-30**, **H-15**, dan **H-0**), scheduler `vita:send-wa-reminders` mengirim notifikasi khusus berheader `🔔 *PENGINGAT JADWAL VITA*`.
2. Pengguna dapat membalas langsung di WhatsApp:
   - `"Geser jadi 15 menit lagi"` → VITA langsung memindahkan jadwal aktif.
   - `"Batalkan saja"` → VITA membatalkan jadwal aktif.
   - `"Sudah selesai"` → VITA menandai jadwal selesai (dapat dilakukan kapan saja, termasuk sebelum waktu mulai tiba).
   - Jika tidak dibalas, jadwal tetap berjalan normal tanpa dibatalkan otomatis.

---

## 7. Demo Credentials

Untuk mempermudah Dewan Juri melakukan *smoke test* secara langsung pada deployment produksi di **[https://vitaagent.online](https://vitaagent.online)**, gunakan akun demo sintetis berikut:

| Field | Nilai |
| :--- | :--- |
| **URL Login** | `https://vitaagent.online/login` |
| **Email Demo** | `[demo@vitaagent.online — ganti dengan email akun demo produksi]` |
| **Password Demo** | `[VitaDemo2026! — ganti dengan password akun demo produksi]` |
| **Status Data** | Data sintetis (*dummy*) profil kesehatan, sampel aktivitas harian, dan draf persetujuan |

> **Catatan:** Jangan menyimpan data pribadi sensitif pada akun demo. Pengguna juga dapat mendaftar akun baru secara mandiri melalui halaman registrasi atau meninjau ringkasan interaktif di **[https://vitaagent.online/preview](https://vitaagent.online/preview)**.

---

## 8. License & Acknowledgments

### Lisensi
Proyek ini dirilis di bawah lisensi **[MIT License](https://opensource.org/licenses/MIT)**.

### Pustaka & Layanan Pihak Ketiga
- **[Laravel Framework](https://laravel.com)** — *Backend web framework* PHP.
- **[OpenAI API](https://platform.openai.com)** — Layanan *Large Language Model*, *Tool Calling*, *Multimodal Vision/Document*, *Realtime Voice (WebRTC)*, dan *Text-to-Speech*.
- **[Fonnte](https://fonnte.com)** — Gateway WhatsApp API untuk OTP, *webhook* 2-arah, dan notifikasi jadwal.
- **[Tailwind CSS](https://tailwindcss.com)**, **[Bootstrap 5](https://getbootstrap.com)**, & **[Vite](https://vite.dev)** — *Styling* dan *asset bundler* frontend.

### Deklarasi Penggunaan Alat Bantu AI
Sesuai ketentuan orisinalitas kompetisi **Tech League 2026**, tim pengembang menyatakan bahwa alat bantu AI (*AI coding assistant*) digunakan secara bertanggung jawab sebagai pendamping dalam proses *refactoring*, penulisan dokumentasi, dan percepatan implementasi kode, sementara arsitektur sistem, perancangan fitur, integrasi *tool calling*, pengujian alur bisnis, serta validasi keamanan sepenuhnya dirancang, ditinjau, dan diverifikasi oleh tim pengembang.
