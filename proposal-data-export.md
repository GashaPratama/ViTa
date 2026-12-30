# VITA — Export Data Teknis Proposal (Tech League 2026)

> Dokumen ini dihasilkan langsung dari audit kode sumber repositori `vita-app` sebagai referensi faktual penyusunan **Proposal Teknis Tech League 2026 (GDG on Campus IPB University)** — Cabang *Software Development*. Seluruh data berasal dari implementasi aktual tanpa kredensial rahasia.

---

## 1. Identitas Produk & Masalah yang Diselesaikan

- **Nama Resmi Aplikasi:** **VITA**
- **Kepanjangan Resmi:** *Virtual Intelligent Assistant* (konsisten di `README.md`, `layouts/app.blade.php`, `landing.blade.php`, `teams/report-pdf.blade.php`, dan `public/manifest.webmanifest`)
- **URL Live Deployment:** `https://vitaagent.online` (referensi `README.md`; default lokal `.env.example`: `http://localhost:8000`)
- **Ringkasan Produk:**
  VITA adalah *AI Co-Pilot* produktivitas dan kesehatan digital berbasis *Agentic AI*, *Human-in-the-Loop*, dan *Burnout Shield* yang dibangun dengan Laravel 13 dan OpenAI API (Chat/Vision + Realtime Voice WebRTC). VITA membantu pengguna menata aktivitas kerja/kuliah, olahraga, waktu santai, menu makan harian sesuai anggaran, serta pemantauan kelelahan digital (*Digital Fatigue Score*) secara personal maupun kolaboratif dalam tim kerja—dengan seluruh perubahan jadwal kritis melalui gerbang persetujuan manusia (*Pusat Persetujuan*).

### Target Pengguna & Masalah Utama yang Ditangani
Berdasarkan fitur aktual pada kode sumber (`landing.blade.php`, `HealthProfile`, `FatigueScoreService`, `TeamController`, `VitaAgentService`):
1. **Mahasiswa, Pekerja Digital, Freelancer, & Remote Worker:**
   - **Beban layar dan risiko burnout tak terukur:** Ditangani oleh `FatigueScoreService` yang menghitung *Digital Fatigue Score* (`0–100`) dari durasi tidur, durasi layar/kerja, kerja di luar jam layar/hari libur (`off_hours_delta`), serta efek pemulihan olahraga & aktivitas santai.
   - **Penjadwalan bentrok & lembur tanpa jeda:** Ditangani oleh **Burnout Shield** (`ScheduleValidationHelper`, `ActivityToolHandler`) yang mendeteksi lembur/hari libur/fatigue ≥ 70 dan menyarankan slot aman atau otomatis menyisipkan jeda pemulihan 15 menit saat override.
   - **Pola makan tidak teratur & melebihi anggaran harian:** Ditangani oleh generator menu harian otomatis (`vita:generate-daily-meals` / `generate_budget_meal_plan`) sesuai `daily_food_budget` dan `fitness_goal`, serta *Late Meal Guard* bila makan malam terlalu dekat dengan jam tidur (≤ 2 jam).
   - **Kesulitan input jadwal dari dokumen/foto atau saat sibuk:** Ditangani oleh **ViBOT Chat** (mendukung analisis foto/dokumen via OpenAI Vision) dan **VITA Live Voice** (WebRTC Realtime Audio + *fallback* TTS).
2. **Team Lead & Tim Kerja Digital:**
   - **Kurangnya visibilitas beban & risiko burnout tim:** Ditangani oleh modul **Tim Kerja Multi-Team** (`/teams`, `/teams/{team}`) yang menampilkan rata-rata *Digital Fatigue* tim, jumlah anggota berisiko burnout (skor ≥ 70), total jam fokus mingguan, dan **Export Laporan Ringkasan Mingguan Tim (PDF)**.

---

## 2. Daftar Fitur Utama & Matriks Paket (Feature Gating)

### Daftar Fitur Inti
1. **ViBOT Chat (`/vibot`):** Obrolan teks *agentic* dengan riwayat percakapan (*pin*, *rename*, hapus), ringkasan aksi *tool calling*, serta *Text-to-Speech* (`/vita/speak`).
2. **VITA Live Voice (`partials/assistant.blade.php`):** Percakapan suara *real-time* via OpenAI Realtime WebRTC (`/vita/realtime/session` & `/vita/realtime/tool`), *fallback* STT/TTS, dan *voice-triggered file upload* (`request_file_upload`).
3. **Analisis Foto & Dokumen Jadwal (Vision):** Unggah foto/dokumen di ViBOT & Assistant (`/vita/analyze-file`) untuk mengekstrak jadwal ke draf secara otomatis (*Pro & Ultra*).
4. **Burnout Shield & Digital Fatigue Score (`FatigueScoreService`):** Perhitungan kelelahan dinamis harian + perlindungan otomatis terhadap lembur dan kelelahan tinggi.
5. **Pusat Persetujuan — Human-in-the-Loop (`/approvals`):** Meninjau, menyunting parameter, menyetujui, atau menolak draf jadwal AI secara satuan maupun massal (*batch approve/reject*) disertai *Alasan Penjadwalan VITA*.
6. **Manajemen Aktivitas Harian, Olahraga, & Santai (`/schedules/work`, `/schedules/sport`, `/schedules/leisure`):** Penjadwalan AI maupun input manual *unlimited*, arsip otomatis jadwal terlewat (`ArchiveMissedSchedules`), dan ekspor kalender `.ics`.
7. **Bot & Pengingat WhatsApp 2-Arah (`WhatsAppWebhookController`, `SendWaReminders`):** Verifikasi nomor via OTP terbuka untuk semua paket; pengingat otomatis H-30, H-15, dan H-0 serta chat AI 2-arah via Fonnte aktif untuk *Pro & Ultra*.
8. **Manajemen Tim Kerja Multi-Team & Export Laporan PDF (`/teams`, `/teams/{team}`, `/teams/{team}/report/pdf`):** Pembuatan & gabung tim via kode/tautan undangan, manajemen peran (`Team Lead` / `Anggota`), analitik fatigue tim, dan halaman laporan mingguan siap cetak PDF (*Pro & Ultra*).
9. **Progressive Web App / PWA (`manifest.webmanifest`, `sw.js`, `x-pwa-install-prompt`):** Dapat dipasang di Android/Chrome/Edge dan iOS Safari (mode `standalone`, *Network-First* untuk HTML, *Cache-First* untuk aset lokal).
10. **Sistem Paket, Kredit AI Bulanan, & Simulasi Checkout Internal (`/plans`, `/plans/checkout/{invoice}`):** 1 pool kredit AI gabungan (ViBOT + Voice) yang reset otomatis setiap tanggal 1 pukul `07:00 WIB` (`Asia/Jakarta`), dilengkapi alur checkout internal (QRIS, VA BCA, VA Mandiri, e-Wallet) untuk simulasi upgrade 30 hari.
11. **Admin Panel Khusus (`/admin`, `/admin/tokens`, `/admin/users`, `/admin/settings`):** Ringkasan eksekutif, monitoring token harian + estimasi biaya OpenAI API (USD & IDR), manajemen user/role/plan/reset kuota, pengaturan batas dasar Free secara dinamis, dan tombol darurat **Pause AI**.

### Matriks Perbandingan Paket (Sumber: `config/vita.php`, `User.php`, `AiQuotaService.php`, `PlanController.php`, `PlanCheckoutController.php`)

| Fitur / Kapasitas | Free (`1×`) | Pro (`5×`) | Ultra (`10×`) | Sumber Kode |
| :--- | :---: | :---: | :---: | :--- |
| **Harga per 30 Hari** | `Rp 0` | `Rp 49.000` | `Rp 89.000` | `PlanCheckoutController::PLAN_PRICES` |
| **Pengali Kredit AI** | `1×` (default `60.000`)* | `5×` (default `300.000`)* | `10×` (default `600.000`)* | `AiQuotaService::PLAN_MULTIPLIERS`, `config/vita.php` |
| **Siklus Reset Kuota** | Tgl 1, 07:00 WIB | Tgl 1, 07:00 WIB | Tgl 1, 07:00 WIB | `AiQuotaService::getCurrentCycleRange()` |
| **ViBOT Chat & VITA Live Voice** | Aktif (sesuai kuota) | Aktif (sesuai kuota) | Aktif (sesuai kuota) | `AiQuotaService::canUseVibot()` / `canUseVoice()` |
| **Analisis Foto Jadwal (Vision)** | Tidak (`false`) | Aktif (`true`) | Aktif (`true`) | `User::canUseVisionUpload()` |
| **Pengingat (-30/-15/0 mnt) & Bot WA** | Tidak (`false`)** | Aktif (`true`) | Aktif (`true`) | `User::canUseWhatsappBot()` |
| **Kapasitas Tim Kerja** | Maks. `1` tim | Maks. `5` tim | Unlimited (`null`) | `User::getMaxTeams()` |
| **Export Laporan Tim (PDF)** | Tidak (`false`) | Aktif (`true`) | Aktif (`true`) | `User::canExportTeamReport()` |
| **Input Jadwal & Olahraga Manual** | Unlimited | Unlimited | Unlimited | `ActiveScheduleController::storeManual()` |

*\*Batas dasar Free (`free_ai_daily_tokens`, default `60000`) dapat diubah dinamis oleh admin melalui tabel `settings` (`/admin/settings`), dan kuota Pro/Ultra otomatis mengikuti pengali `5×` dan `10×`.*
*\*\*Verifikasi nomor WhatsApp & OTP di `/health-profile` tetap terbuka untuk semua paket.*

---

## 3. Implementasi Agentic AI & Human-in-the-Loop

### Model & API AI (`config/services.php`, `.env.example`, `VitaAgentService.php`)
- **Provider:** OpenAI REST API (`https://api.openai.com/v1`) via Laravel HTTP Client (`Illuminate\Support\Facades\Http`).
- **Model Chat, Tool Calling & Multimodal Vision:** `gpt-4.1-mini` (`OPENAI_MODEL` / `OPENAI_CONVERSATION_MODEL`).
- **Model Realtime Voice (WebRTC):** `gpt-realtime-mini` (`OPENAI_REALTIME_MODEL`, aktif bila `VITA_REALTIME_ENABLED=true`).
- **Model Fallback Text-to-Speech (TTS):** `gpt-4o-mini-tts` dengan voice default `echo` (`OPENAI_TTS_MODEL`, `OPENAI_TTS_VOICE`).

### Daftar Lengkap Tool Calling (`app/Services/Agent/AgentToolRegistry.php` — 16 Tools)
Seluruh 16 *tool* di bawah terdaftar untuk OpenAI Chat Completions (`definitions()`) maupun Realtime Voice (`realtimeDefinitions()`):

| # | Nama Tool | Parameter Utama | Aksi pada Database / Layanan |
| :---: | :--- | :--- | :--- |
| 1 | `get_user_biometrics_and_habits` | *(tanpa parameter)* | Membaca `HealthProfile` & `HealthAssessment` terbaru pengguna. |
| 2 | `get_pending_work_tasks` | *(tanpa parameter)* | Mengambil daftar `WorkTask` berstatus `pending` & total estimasi jam. |
| 3 | `calculate_health_and_fatigue_metrics` | *(tanpa parameter)* | Menghitung & menyimpan `HealthAssessment` (BMI, tidur, screen time, skor kelelahan). |
| 4 | `generate_budget_meal_plan` | `meals[3]` (`meal_type`, `menu_name`, `calories`, `estimated_cost`, `nutrition_notes`) | Menyimpan/mengganti 3 menu harian (`MealPlan`) sesuai `daily_food_budget`. |
| 5 | `get_all_user_schedules` | *(tanpa parameter)* | Mengambil seluruh draf `GymRecommendation` (`pending`) dan `ActiveSchedule` aktif. |
| 6 | `draft_gym_schedule` | `days[]`, `start_time`, `duration_minutes`, `workout_type`, `focus_area`, `location`, `ai_reasoning`, `force_override` | Membuat draf olahraga (`GymRecommendation` status `pending`, kategori `gym`). |
| 7 | `draft_work_schedule` | `work_task_id`/`title`, `days[]`, `start_time`, `duration_minutes`, `priority`, `ai_reasoning`, `force_override` | Membuat draf kerja/kuliah (`pending`) + mengevaluasi **Burnout Shield**; override menambah jeda pemulihan 15 menit. |
| 8 | `draft_leisure_schedule` | `days[]`, `start_time`, `duration_minutes`, `workout_type`, `location`, `ai_reasoning`, `force_override` | Membuat draf aktivitas santai/pribadi (`pending`, kategori `leisure`). |
| 9 | `reschedule_or_update_activity` | `recommendation_id` / `active_schedule_id`, hari, jam, durasi, tipe, fokus, lokasi, alasan | Memperbarui draf pending atau mengubah jadwal aktif yang dirujuk. |
| 10 | `complete_active_schedule` | `schedule_id` | Menandai 1 `ActiveSchedule` selesai (`is_completed = true`, `completed_at`). |
| 11 | `reschedule_active_schedule` | `schedule_id`, `new_day`/`new_date`, `new_start_time`, `recurring_weekly` | Mengubah hari/tanggal/jam jadwal aktif atau menjadikannya rutin mingguan. |
| 12 | `cancel_active_schedule` | `schedule_id` | Membatalkan & menghapus 1 `ActiveSchedule`. |
| 13 | `update_user_health_profile` | `age`, `weight_kg`, `height_cm`, `wake_time`, `sleep_time`, `screen_start/end`, `work_days`, jam makan, `daily_food_budget`, `fitness_goal` | Memperbarui `HealthProfile` secara parsial & menyegarkan metrik. |
| 14 | `approve_pending_schedules` | `approve_all`, `recommendation_id`, `activity_title` | Menyetujui draf di Pusat Persetujuan ke `ActiveSchedule` (hanya atas perintah eksplisit user). |
| 15 | `reject_pending_schedules` | `reject_all`, `recommendation_id`, `activity_title` | Menolak/membatalkan draf `pending` di Pusat Persetujuan. |
| 16 | `delete_pending_work_tasks` | `delete_all`, `work_task_id`, `task_title` | Menghapus tugas kerja berstatus `pending` (`WorkTask`). |
| 17* | `request_file_upload` | `file_type` (`pdf`/`image`/`any`), `purpose` | Mengembalikan sinyal UI (`file_upload_prompt`) untuk membuka dropzone unggah di modal Assistant. |

*(Total 17 definisi fungsi aktif di `AgentToolRegistry::definitions()`).*

### Reasoning & Task Decomposition (`VitaAgentService.php` & `AgentPromptBuilder.php`)
- **Multi-Round Agentic Loop (`MAX_TOOL_ROUNDS = 8`):** Dalam 1 interaksi (`VitaAgentService::interact()`), agen dapat melakukan hingga 8 putaran pemanggilan *tool* berantai (misalnya membaca biometrik → memeriksa jadwal aktif → menghitung beban/konflik → membuat draf jadwal → menyusun ringkasan akhir).
- **Anti-Stall Guard:** Jika model berhenti pada kalimat pengantar (*"aku cek dulu"*, *"sebentar ya"*) tanpa memanggil *tool*, `VitaAgentService` menyuntikkan pesan sistem korektif agar model langsung mengeksekusi *tool* di putaran berikutnya.
- **Efisiensi Konteks & Kredit:** Riwayat percakapan dipangkas maksimal **6 pesan terakhir** (maks. 800 karakter/pesan), sapaan murni (*pure greeting*) diproses lokal dengan **0 kredit AI** sambil tetap menerapkan kesadaran jam tidur (`sleepScheduleAwareness`), dan semua interaksi dicatat ke tabel audit `agent_logs`.
- **Dekomposisi Handler Modular:** Eksekusi *tool* dipisah per domain pada `ActivityToolHandler`, `WorkoutToolHandler`, `ApprovalToolHandler`, `ProfileToolHandler`, dan `ScheduleValidationHelper`.

### Human-in-the-Loop (Approval Gate)
1. **Gerbang Pusat Persetujuan (`GymApprovalController`, `ApprovalToolHandler`):**
   - Tool `draft_work_schedule`, `draft_gym_schedule`, dan `draft_leisure_schedule` **tidak pernah langsung mengaktifkan jadwal**; seluruhnya masuk sebagai `GymRecommendation` berstatus `pending` lengkap dengan `ai_reasoning`.
   - Pengguna dapat meninjau di `/approvals`, menyunting hari/jam/durasi/lokasi sebelum menyetujui (`POST /gym-approvals/{rec}/approve`), menolak (`POST /gym-approvals/{rec}/reject`), atau memproses massal (`batchApprove` / `batchReject`) dengan `DB::transaction` + `lockForUpdate()`.
2. **Gerbang Konfirmasi Burnout Shield (`ScheduleValidationHelper`, `AgentController::burnoutOverride`, `VitaAgentService`):**
   - Saat jadwal kerja melanggar jam layar normal, jatuh pada hari libur, atau *fatigue score* tinggi, sistem menahan pembuatan draf dan menampilkan peringatan + alternatif jam aman (`burnout_shield_prompt`).
   - Draf hanya dibuat bila pengguna mengonfirmasi *override* (`force_override = true` melalui modal UI atau konfirmasi eksplisit di chat), dan sistem otomatis menambahkan draf **jeda pemulihan 15 menit** (`eye_break`).

---

## 4. Tech Stack, Versi & Library Utama

### Backend (`composer.json`)
| Package / Runtime | Versi | Fungsi |
| :--- | :--- | :--- |
| **PHP** | `^8.3` | Runtime bahasa server |
| **Laravel Framework** | `^13.17` | Framework utama (Routing, Eloquent ORM, Queue, Scheduler, HTTP Client, Validation) |
| **Laravel Tinker** | `^3.0` | REPL interaktif untuk debugging & manajemen |
| **PHPUnit** | `^12.5.12` *(dev)* | Pengujian fitur & unit otomatis |
| **Laravel Pint** | `^1.27` *(dev)* | Formatter gaya kode PHP |
| **Laravel Pail / Boost / Collision / Mockery / Faker** | *(dev)* | Logging lokal, guideline agent, error reporting, & mocking test |

*Catatan: Export Laporan Tim PDF menggunakan halaman Blade siap cetak (`resources/views/teams/report-pdf.blade.php` dengan `@media print` & `window.print()`), sehingga tidak bergantung pada library PDF eksternal seperti DomPDF.*

### Frontend (`package.json` & `resources/views/layouts/app.blade.php`)
| Package / Library | Versi | Fungsi |
| :--- | :--- | :--- |
| **Vite** | `^8.0.0` | Asset bundler produksi (`npm run build`) |
| **Tailwind CSS & `@tailwindcss/vite`** | `^4.0.0` | Utility-first CSS framework |
| **laravel-vite-plugin** | `^3.1` | Integrasi Vite dengan Laravel Blade |
| **Bootstrap & Bootstrap Icons (CDN)** | `5.3.3` / `1.11.3` | Grid, modal, offcanvas, dan komponen UI |
| **Chart.js (CDN)** | `4.4.7` | Grafik alokasi aktivitas pada Dashboard & grafik token di Admin |
| **Tipografi (Google Fonts)** | — | `Plus Jakarta Sans` (UI) & `IBM Plex Mono` (metrik/invoice) |

### Database, Scheduler & Integrasi Eksternal
- **Database:** MySQL 8.0+ (produksi) & SQLite (pengembangan lokal & pengujian `RefreshDatabase`).
- **Session, Cache, Queue (`.env.example`):** Driver `database` (`sessions`, `cache`, `jobs`).
- **Scheduler (`routes/console.php`):**
  - `vita:generate-daily-meals` — dijalankan **setiap jam** (`hourly()->withoutOverlapping()->runInBackground()`) untuk melengkapi menu harian pengguna terverifikasi.
  - `vita:send-wa-reminders` — dijalankan **setiap menit** (`everyMinute()->withoutOverlapping()`) untuk mengirim pengingat WA H-30, H-15, dan H-0.
- **Artisan Command Tambahan (`app/Console/Commands/`):** `vita:set-plan {email} {plan}` (`SetVitaPlanCommand.php`) untuk pengaturan plan manual via CLI.
- **Integrasi Eksternal:**
  - **OpenAI API:** Chat Completions (`gpt-4.1-mini`), Realtime Voice WebRTC (`gpt-realtime-mini`), TTS (`gpt-4o-mini-tts`).
  - **Fonnte WhatsApp API (`WhatsAppService`):** Kirim OTP, pengingat jadwal otomatis, dan webhook bot 2-arah (`https://api.fonnte.com/send`).

---

## 5. Arsitektur Database & Daftar Route Penting

### Ringkasan Tabel Utama (Dasar ERD — `database/migrations/` & `app/Models/`)

| Tabel | Kolom Kunci | Relasi Utama |
| :--- | :--- | :--- |
| `users` | `id`, `name`, `email`, `role` (`user`/`admin`), `avatar_path`, `plan` (`free`/`pro`/`ultra`), `plan_expires_at`, `phone_number`, `phone_verified_at`, `email_verified_at` | Induk hampir seluruh entitas |
| `health_profiles` | `id`, `user_id`, `age`, `weight_kg`, `height_cm`, `wake_time`, `sleep_time`, `screen_start`, `screen_end`, `work_days` (JSON), `breakfast_time`, `lunch_time`, `dinner_time`, `daily_food_budget`, `fitness_goal` | `1:1` dengan `users` |
| `health_assessments` | `id`, `user_id`, `bmi_value`, `bmi_status`, `sleep_hours`, `screen_hours`, `fatigue_score`, `meal_pattern_status`, `recommended_calories`, `ai_summary` | `N:1` ke `users` |
| `work_tasks` | `id`, `user_id`, `title`, `estimated_hours`, `economic_value`, `priority`, `deadline_date`, `deadline_time`, `status` | `N:1` ke `users` |
| `gym_recommendations` | `id`, `user_id`, `work_task_id`, `replaces_active_schedule_id`, `day_of_week`, `start_time`, `duration_minutes`, `workout_type`, `focus_area`, `location`, `activity_category` (`deep_work`/`gym`/`leisure`/`eye_break`/`meal_reminder`), `ai_reasoning`, `status` (`pending`/`approved`/`rejected`), `reviewed_at` | Draf HITL; `N:1` ke `users`, opsional ke `work_tasks` & `active_schedules` |
| `active_schedules` | `id`, `user_id`, `gym_recommendation_id`, `title`, `focus_area`, `location`, `day_of_week`, `start_time`, `duration_minutes`, `category`, `is_completed`, `completed_at`, `missed_at`, `scheduled_at`, `wa_notified_at`, `health_note` | Jadwal aktif; `N:1` ke `users` |
| `meal_plans` | `id`, `user_id`, `plan_date`, `meal_type`, `menu_name`, `calories`, `estimated_cost`, `nutrition_notes` | `N:1` ke `users` |
| `vibot_conversations` & `vibot_messages` | `user_id`, `title`, `is_pinned`; `conversation_id`, `role`, `content`, `attachments` (JSON), `tool_action_summary` (JSON) | Riwayat chat ViBOT & WA Bot |
| `agent_logs` | `id`, `user_id`, `trigger_source`, `user_prompt`, `tools_called` (JSON), `agent_response`, `execution_status` | Audit trail aksi AI |
| `ai_token_usages` | `id`, `user_id`, `date` (unique per user), `vibot_tokens`, `vibot_api_tokens`, `voice_tokens` | Kuota user & kalkulasi biaya admin |
| `teams` & `team_members` | `id`, `name`, `category`, `invite_code`, `max_members`, `owner_id`; `team_id`, `user_id`, `role`, `joined_at` | Relasi `M:N` multi-tim |
| `payment_transactions` | `id`, `user_id`, `invoice_number` (unique), `plan`, `amount`, `payment_method`, `status` (`pending`/`paid`), `paid_at` | Riwayat checkout internal |
| `settings` | `id`, `key` (unique), `value` | Konfigurasi dinamis admin (kuota Free, WA admin, kurs, `ai_paused`) |
| `email_verification_codes` | `id`, `user_id`, `code`, `expires_at` | Verifikasi OTP email |

### Daftar Route Utama (`routes/web.php` — catatan: `routes/api.php` tidak digunakan, webhook WA terdaftar di `routes/web.php`)
- **AI Chat, Voice, Vision & HITL (`auth`, `EnsureEmailIsVerified`):**
  - `GET /vibot` (`vibot.index`), `POST /vibot/send` (`vibot.send`, throttle `20/min`)
  - `POST /agent/interact` (`agent.interact`), `POST /agent/personalize` (`agent.personalize`), `POST /agent/daily-meal-plan` (`agent.daily-meal-plan`)
  - `POST /vita/burnout-override` (`vita.burnout-override`), `GET|POST /vita/speak` (`vita.speak`)
  - `POST /vita/realtime/session` (`vita.realtime.session`), `POST /vita/realtime/tool` (`vita.realtime.tool`)
  - `POST /vita/analyze-file` (`vita.analyze-file`), `POST /assistant/usage` (`assistant.usage`)
  - `GET /approvals` (`approvals.index`), `POST /gym-approvals/{rec}/approve`, `POST /gym-approvals/{rec}/reject`, `POST /approvals/batch-approve`, `POST /approvals/batch-reject`
- **Tim Kerja & Export PDF:**
  - `GET /teams` (`teams.index`), `POST /teams` (`teams.store`), `POST /teams/join` (`teams.join`)
  - `GET /teams/{team}` (`teams.show`), `GET /teams/{team}/report/pdf` (`teams.report.pdf`)
  - `POST /teams/{team}/regenerate-code`, `PATCH /teams/{team}/members/{member}/promote`, `DELETE /teams/{team}/members/{member}`
- **Paket & Simulasi Checkout Internal:**
  - `GET /plans` (`plans.index`)
  - `POST /plans/checkout` (`plans.checkout`)
  - `GET /plans/checkout/{invoice}` (`plans.checkout.show`)
  - `POST /plans/checkout/{invoice}/pay` (`plans.checkout.pay`)
- **Admin Panel (`auth`, `admin`):**
  - `GET /admin` (`admin.dashboard`), `GET /admin/tokens` (`admin.tokens`), `GET /admin/users` (`admin.users`), `GET /admin/settings` (`admin.settings`), `POST /admin/settings` (`admin.settings.update`)
  - `POST /admin/users/{user}/plan`, `POST /admin/users/{user}/reset-quota`, `POST /admin/users/{user}/role`
- **Webhook Eksternal:**
  - `POST /api/webhooks/whatsapp` (`webhooks.whatsapp`, throttle `20/min`, validasi `?token=FONNTE_WEBHOOK_SECRET`)

---

## 6. Alur Pengerjaan & Batasan Teknis Saat Ini

### Ringkasan Riwayat Commit Utama (`git log --oneline -n 20`)
1. **Fondasi Agen AI & Voice (`76ed15d` → `fe259a7`, `d3a6371`):** Pengembangan awal VITA Assistant, pembaruan OpenAI API, dan perbaikan *live TTS*.
2. **Kemampuan Multimodal Vision (`b624d20` → `f07a78d`):** Penambahan pembacaan gambar/file jadwal di ViBOT dan VITA Assistant.
3. **Refaktorisasi Arsitektur & Dashboard (`8108bf8` → `5acc1a6`):** Pemisahan `VitaAgentService` menjadi arsitektur modular (`AgentPromptBuilder`, `AgentToolRegistry`, dan *tool handlers*), penyempurnaan dashboard, dan perbaikan bug AI.
4. **Redesign UI & Pembaruan Fitur Besar (`e067408` → `bebcc42`):** Penyatuan sistem desain *Warm Paper + Charcoal + VITA Red*, sistem paket 3-tier (`Free/Pro/Ultra`), *feature gating*, Admin Panel 4 halaman, multi-tim, laporan PDF tim, serta simulasi checkout internal.
5. **Dokumentasi & PWA (`89419da` → `bbd2e7a`):** Pembaruan `README.md` dan implementasi *Progressive Web App* (`manifest.webmanifest`, `sw.js`, ikon PNG, dan prompt instalasi Android/iOS).

### Batasan Teknis Saat Ini (Bahan Bab Kesimpulan & Saran)
1. **Simulasi Checkout Pembayaran Internal:** Alur pembayaran `/plans/checkout/{invoice}` saat ini berjalan dalam mode simulasi demo tanpa integrasi *payment gateway* produksi (QRIS/VA/e-Wallet aktual), sehingga belum memproses transaksi finansial riil.
2. **Export Laporan Tim Berbasis Print-to-PDF Browser:** Halaman `/teams/{team}/report/pdf` merender tampilan HTML siap cetak (`@media print`) dan belum men-generate berkas `.pdf` biner langsung di sisi server.
3. **Ketergantungan Layanan Eksternal (OpenAI & Fonnte):** Fitur AI Chat/Vision/Voice memerlukan koneksi internet & kredit aktif OpenAI API, sementara OTP & Bot WhatsApp bergantung pada perangkat aktif Fonnte.
4. **Dukungan Offline Terbatas pada Aset Statis:** Service Worker (`sw.js`) menggunakan strategi *Network-First* untuk halaman HTML demi menjaga konsistensi sesi login dan data jadwal, sehingga operasi tulis data secara *offline* (Background Sync) belum diterapkan.
5. **Bukan Perangkat Medis:** Perhitungan BMI, kalori, dan *Digital Fatigue Score* bersifat panduan produktivitas/kebugaran umum dan tidak menggantikan diagnosis medis profesional.

---

## 7. Potongan Kode Pendek untuk Lampiran (Maks. 10 Baris/Blok)

### 7.1 Definisi Tool Calling (`app/Services/Agent/AgentToolRegistry.php`)
```php
[
    'type' => 'function',
    'function' => [
        'name' => 'draft_work_schedule',
        'description' => 'Buat draf kerja atau kuliah pending. Tool menjalankan Burnout Shield.',
        'parameters' => ['type' => 'object', 'required' => ['days', 'ai_reasoning'], 'properties' => [
            'days' => $scheduleProperties['days'], 'force_override' => ['type' => 'boolean'],
        ]],
    ],
]
```

### 7.2 Human-in-the-Loop — Gerbang Persetujuan Massal (`app/Http/Controllers/GymApprovalController.php`)
```php
public function batchApprove(Request $request, VitaAgentService $agent): JsonResponse|RedirectResponse
{
    $ids = $this->validatedBatchIds($request);
    DB::transaction(function () use ($request, $ids, $agent): void {
        foreach ($this->lockedPendingRecommendations($request, $ids) as $recommendation) {
            $agent->approveGymRecommendation($recommendation);
        }
    });
    return $this->decisionResponse($request, count($ids).' rekomendasi disetujui.');
}
```

### 7.3 Feature Gating & Siklus Reset Kuota Bulanan (`app/Services/AiQuotaService.php`)
```php
public function getCurrentCycleRange(?CarbonInterface $reference = null): array
{
    $now = $reference ? Carbon::instance($reference)->setTimezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
    $firstOfMonthAt7 = $now->copy()->startOfMonth()->setTime(7, 0, 0);
    $cycleStart = $now->lessThan($firstOfMonthAt7) ? $firstOfMonthAt7->copy()->subMonth() : $firstOfMonthAt7;
    return [
        'cycle_start' => $cycleStart,
        'next_reset' => $cycleStart->copy()->addMonth(),
    ];
}
```

### 7.4 Aktivasi Paket & Perpanjangan 30 Hari pada Checkout Internal (`app/Http/Controllers/PlanCheckoutController.php`)
```php
if ($transaction->status === PaymentTransaction::STATUS_PENDING) {
    $transaction->forceFill([
        'payment_method' => $validated['payment_method'],
        'status' => PaymentTransaction::STATUS_PAID,
        'paid_at' => now(),
    ])->save();
    $newExpiresAt = ($user->plan === $transaction->plan && $user->plan_expires_at?->isFuture())
        ? $user->plan_expires_at->copy()->addDays(30) : now()->addDays(30);
    $user->forceFill(['plan' => $transaction->plan, 'plan_expires_at' => $newExpiresAt])->save();
}
```
