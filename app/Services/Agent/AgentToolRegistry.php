<?php

namespace App\Services\Agent;

class AgentToolRegistry
{
    /**
     * @return list<array<string, mixed>>
     */
    public function definitions(): array
    {
        $dayOfWeekProperty = [
            'type' => 'string',
            'enum' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        ];
        $scheduleProperties = [
            'days' => [
                'type' => 'array',
                'description' => 'Kode hari jadwal. Untuk "setiap hari" atau "tiap hari", isi ketujuh kode Mon sampai Sun dalam satu pemanggilan.',
                'minItems' => 1,
                'maxItems' => 7,
                'uniqueItems' => true,
                'items' => [
                    'type' => 'string',
                    'enum' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                ],
            ],
            'start_time' => ['type' => ['string', 'null'], 'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$', 'description' => 'Jam mulai HH:MM, atau null jika tidak disebutkan di perintah/foto/dokumen.'],
            'duration_minutes' => ['type' => ['integer', 'null'], 'minimum' => 15, 'maximum' => 180, 'description' => 'Durasi dalam menit, atau null jika tidak disebutkan.'],
            'workout_type' => ['type' => 'string'],
            'ai_reasoning' => ['type' => 'string', 'description' => 'Satu atau dua kalimat singkat dalam Bahasa Indonesia yang menjelaskan alasan kontekstual pemilihan waktu berdasarkan data yang tersedia.'],
        ];
        $scheduleRequired = ['days', 'workout_type', 'ai_reasoning'];

        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_user_biometrics_and_habits',
                    'description' => 'Ambil profil biometrik, kebiasaan harian, dan assessment kesehatan terbaru pengguna.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => new \stdClass,
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_pending_work_tasks',
                    'description' => 'Ambil daftar tugas kerja digital berstatus pending milik pengguna dan total estimasi jam.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => new \stdClass,
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'calculate_health_and_fatigue_metrics',
                    'description' => 'Hitung dan simpan BMI, kategori berat, durasi tidur, screen time, dan skor kelelahan dari profil pengguna.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => new \stdClass,
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'generate_budget_meal_plan',
                    'description' => 'Simpan dan ganti tepat tiga menu hari ini dengan total biaya tidak melebihi anggaran harian profil. HANYA gunakan jika pengguna secara eksplisit meminta membuat ulang/mengganti menu harian; DILARANG digunakan jika pengguna hanya bertanya menu atau jam makan yang sudah ada, atau hanya meminta saran satu waktu makan.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'meals' => [
                                'type' => 'array',
                                'minItems' => 3,
                                'maxItems' => 3,
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'meal_type' => [
                                            'type' => 'string',
                                            'enum' => ['breakfast', 'lunch', 'dinner'],
                                        ],
                                        'menu_name' => ['type' => 'string'],
                                        'calories' => ['type' => 'integer'],
                                        'estimated_cost' => ['type' => 'integer'],
                                        'nutrition_notes' => ['type' => 'string'],
                                    ],
                                    'required' => [
                                        'meal_type',
                                        'menu_name',
                                        'calories',
                                        'estimated_cost',
                                        'nutrition_notes',
                                    ],
                                    'additionalProperties' => false,
                                ],
                            ],
                        ],
                        'required' => ['meals'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_all_user_schedules',
                    'description' => 'Ambil seluruh draf pending dan jadwal aktif milik pengguna beserta ID dan detailnya.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => new \stdClass,
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'draft_gym_schedule',
                    'description' => 'Buat draf aktivitas fisik atau pemulihan tubuh (olahraga, gym, lari, peregangan, workout) untuk satu atau beberapa hari. Dilarang digunakan untuk tugas/kuliah/coding (pakai draft_work_schedule) atau aktivitas santai/ngopi/nongkrong/me-time (pakai draft_leisure_schedule). Untuk setiap hari/tiap hari, days wajib berisi Mon sampai Sun. Tidak pernah mengaktifkan jadwal.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            ...$scheduleProperties,
                            'workout_type' => [
                                'type' => 'string',
                                'description' => 'Nama aktivitas fisik atau pemulihan tubuh, bukan tugas akademik atau pekerjaan.',
                            ],
                            'focus_area' => ['type' => ['string', 'null'], 'description' => 'Fokus otot atau target jarak/tempo, hanya jika disebut pengguna.'],
                            'location' => ['type' => ['string', 'null'], 'description' => 'Nama tempat atau rute, hanya jika disebut pengguna.'],
                            'force_override' => ['type' => 'boolean', 'default' => false, 'description' => 'Set true setelah pengguna mengonfirmasi tetap membuat jadwal meski terkena peringatan Burnout Shield atau bentrok.'],
                        ],
                        'required' => $scheduleRequired,
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'reschedule_or_update_activity',
                    'description' => 'Perbarui satu draf pending atau langsung ubah jadwal aktif tanpa persetujuan. Berikan tepat satu ID dari get_all_user_schedules. Jangan mengarang fokus atau lokasi.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'recommendation_id' => ['type' => 'integer'],
                            'active_schedule_id' => ['type' => 'integer'],
                            'day_of_week' => $dayOfWeekProperty,
                            'new_day_of_week' => $dayOfWeekProperty,
                            'start_time' => $scheduleProperties['start_time'],
                            'new_start_time' => $scheduleProperties['start_time'],
                            'duration_minutes' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 180],
                            'new_duration_minutes' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 180],
                            'workout_type' => ['type' => 'string', 'description' => 'Kategori utama olahraga jika pengguna mengubahnya.'],
                            'focus_area' => ['type' => ['string', 'null'], 'description' => 'Fokus otot atau target jarak/tempo yang disebut pengguna.'],
                            'location' => ['type' => ['string', 'null'], 'description' => 'Nama tempat atau rute yang disebut pengguna.'],
                            'ai_reasoning' => ['type' => 'string'],
                            'updated_reasoning' => ['type' => 'string'],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'complete_active_schedule',
                    'description' => 'Tandai satu jadwal aktif yang sudah ditentukan selesai. Gunakan schedule_id dari daftar jadwal_aktif.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'schedule_id' => ['type' => 'integer'],
                        ],
                        'required' => ['schedule_id'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'reschedule_active_schedule',
                    'description' => 'Ubah hari/jam jadwal aktif secara langsung ATAU ubah menjadi rutin setiap minggu (recurring_weekly=true). Gunakan schedule_id dari daftar jadwal_aktif. JANGAN gunakan draft_work_schedule untuk jadwal yang sudah aktif.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'schedule_id' => ['type' => 'integer'],
                            'new_day' => $dayOfWeekProperty,
                            'new_date' => ['type' => 'string', 'format' => 'date', 'description' => 'Tanggal konkret YYYY-MM-DD jika pengguna menyebut tanggal.'],
                            'new_start_time' => $scheduleProperties['start_time'],
                            'recurring_weekly' => ['type' => 'boolean', 'description' => 'Set true untuk mengubah jadwal aktif menjadi rutin setiap minggu (bukan sekali saja).'],
                        ],
                        'required' => ['schedule_id'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'cancel_active_schedule',
                    'description' => 'Batalkan dan hapus satu jadwal aktif. Gunakan schedule_id dari daftar jadwal_aktif.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'schedule_id' => ['type' => 'integer'],
                        ],
                        'required' => ['schedule_id'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'draft_work_schedule',
                    'description' => 'Buat draf kerja atau kuliah pending untuk satu atau beberapa hari. Tool menjalankan Burnout Shield berdasarkan hari kerja, jam layar, dan fatigue_score. Peringatan harus dikonfirmasi sebelum force_override; override otomatis menambahkan jeda pemulihan 15 menit. Untuk setiap hari/tiap hari, days wajib berisi Mon sampai Sun dalam satu pemanggilan. Berikan work_task_id atau title.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'work_task_id' => ['type' => 'integer'],
                            'title' => ['type' => 'string'],
                            'days' => $scheduleProperties['days'],
                            'start_time' => $scheduleProperties['start_time'],
                            'duration_minutes' => $scheduleProperties['duration_minutes'],
                            'priority' => ['type' => 'string', 'enum' => ['low', 'medium', 'high']],
                            'workout_type' => $scheduleProperties['workout_type'],
                            'ai_reasoning' => $scheduleProperties['ai_reasoning'],
                            'force_override' => ['type' => 'boolean', 'default' => false, 'description' => 'Set true setelah pengguna mengonfirmasi tetap membuat jadwal meski terkena peringatan Burnout Shield atau bentrok.'],
                        ],
                        'required' => ['days', 'ai_reasoning'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'draft_leisure_schedule',
                    'description' => 'Buat draf Aktivitas Harian kategori santai/istirahat atau pribadi (ngopi, nongkrong, makan santai, jalan-jalan, istirahat, me-time, hobi, urusan pribadi) untuk satu atau beberapa hari ke Pusat Persetujuan. Tidak memicu Burnout Shield dan tidak pernah mengaktifkan jadwal secara otomatis.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'days' => $scheduleProperties['days'],
                            'start_time' => $scheduleProperties['start_time'],
                            'duration_minutes' => $scheduleProperties['duration_minutes'],
                            'workout_type' => [
                                'type' => 'string',
                                'description' => 'Nama aktivitas santai, misalnya "Ngopi di Soeharto" atau "Me-Time".',
                            ],
                            'location' => ['type' => ['string', 'null'], 'description' => 'Nama tempat atau lokasi jika disebut pengguna.'],
                            'ai_reasoning' => $scheduleProperties['ai_reasoning'],
                            'force_override' => ['type' => 'boolean', 'default' => false, 'description' => 'Set true setelah pengguna mengonfirmasi tetap membuat jadwal meski terkena peringatan Burnout Shield atau bentrok.'],
                        ],
                        'required' => ['days', 'start_time', 'workout_type', 'ai_reasoning'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'update_user_health_profile',
                    'description' => 'Perbarui sebagian atau seluruh pengaturan Profil Kesehatan & Kebiasaan pengguna (jam makan, jam kerja/layar, hari kerja, jam tidur/bangun, berat/tinggi badan, budget makan harian, atau target kebugaran). Hanya kirim field yang disebutkan pengguna.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'age' => ['type' => 'integer', 'minimum' => 13, 'maximum' => 120],
                            'weight_kg' => ['type' => 'number', 'minimum' => 20, 'maximum' => 300],
                            'height_cm' => ['type' => 'number', 'minimum' => 100, 'maximum' => 250],
                            'wake_time' => $scheduleProperties['start_time'],
                            'sleep_time' => $scheduleProperties['start_time'],
                            'screen_start' => $scheduleProperties['start_time'],
                            'screen_end' => $scheduleProperties['start_time'],
                            'work_days' => [
                                'type' => 'array',
                                'maxItems' => 7,
                                'uniqueItems' => true,
                                'items' => [
                                    'type' => 'string',
                                    'enum' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                                ],
                            ],
                            'breakfast_time' => $scheduleProperties['start_time'],
                            'lunch_time' => $scheduleProperties['start_time'],
                            'dinner_time' => $scheduleProperties['start_time'],
                            'daily_food_budget' => ['type' => 'integer', 'minimum' => 10000, 'maximum' => 1000000],
                            'fitness_goal' => [
                                'type' => 'string',
                                'enum' => ['weight_loss', 'weight_gain', 'maintenance', 'muscle_gain', 'burnout_recovery'],
                            ],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'approve_pending_schedules',
                    'description' => 'Setujui satu atau semua draf jadwal yang menunggu di Pusat Persetujuan HANYA saat pengguna secara eksplisit memerintahkan persetujuan/ACC.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'approve_all' => [
                                'type' => 'boolean',
                                'description' => 'Set true jika pengguna meminta menyetujui semua draf di Pusat Persetujuan.',
                            ],
                            'recommendation_id' => [
                                'type' => ['integer', 'null'],
                                'description' => 'ID draf spesifik dari draf_menunggu_persetujuan jika hanya menyetujui satu draf.',
                            ],
                            'activity_title' => [
                                'type' => ['string', 'null'],
                                'description' => 'Nama aktivitas di Pusat Persetujuan yang ingin disetujui, misal "Mengerjakan Laporan Proyek".',
                            ],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'reject_pending_schedules',
                    'description' => 'Tolak, batalkan, atau hapus satu atau semua draf jadwal yang masih menunggu di Pusat Persetujuan saat pengguna memintanya.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'reject_all' => [
                                'type' => 'boolean',
                                'description' => 'Set true jika pengguna meminta menghapus/membatalkan semua draf di Pusat Persetujuan.',
                            ],
                            'recommendation_id' => [
                                'type' => ['integer', 'null'],
                                'description' => 'ID draf spesifik dari draf_menunggu_persetujuan jika hanya membatalkan satu draf.',
                            ],
                            'activity_title' => [
                                'type' => ['string', 'null'],
                                'description' => 'Nama aktivitas di Pusat Persetujuan yang ingin dibatalkan/dihapus.',
                            ],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'delete_pending_work_tasks',
                    'description' => 'Hapus satu atau semua tugas dari Tugas & Aktivitas Pending (tugas_kerja_pending yang statusnya menunggu jadwal) saat pengguna memintanya.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'delete_all' => [
                                'type' => 'boolean',
                                'description' => 'Set true jika pengguna meminta menghapus semua tugas di Tugas & Aktivitas Pending.',
                            ],
                            'work_task_id' => [
                                'type' => ['integer', 'null'],
                                'description' => 'ID tugas spesifik dari tugas_kerja_pending.',
                            ],
                            'task_title' => [
                                'type' => ['string', 'null'],
                                'description' => 'Judul tugas kerja pending jika ID tidak disebutkan.',
                            ],
                        ],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'request_file_upload',
                    'description' => 'Buka kotak unggah (dropzone) file atau foto di dalam modal VITA Assistant saat pengguna ingin menganalisis, membaca, atau mengunggah PDF, gambar/foto, atau dokumen.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'file_type' => [
                                'type' => 'string',
                                'enum' => ['pdf', 'image', 'any'],
                                'description' => 'Jenis file yang diminta pengguna.',
                            ],
                            'purpose' => [
                                'type' => ['string', 'null'],
                                'description' => 'Tujuan singkat pengguna, misal "analisis jadwal UAS" atau "baca dokumen".',
                            ],
                        ],
                        'required' => [],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function realtimeDefinitions(): array
    {
        return array_map(
            fn (array $definition): array => [
                'type' => 'function',
                'name' => $definition['function']['name'],
                'description' => $definition['function']['description'],
                'parameters' => $definition['function']['parameters'],
            ],
            $this->definitions(),
        );
    }
}
