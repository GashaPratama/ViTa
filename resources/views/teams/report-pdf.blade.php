<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Mingguan Tim · {{ $team->name }} · VITA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --rep-bg: #FAF9F6;
            --rep-surface: #FFFFFF;
            --rep-ink: #111315;
            --rep-soft: #44403C;
            --rep-muted: #78716C;
            --rep-border: #E7E5E4;
            --rep-divider: #F5F5F4;
            --rep-red: #E42313;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--rep-bg);
            color: var(--rep-ink);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-variant-numeric: tabular-nums;
        }

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(250, 249, 246, 0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--rep-border);
            padding: 12px 24px;
        }

        .print-toolbar-inner {
            max-width: 860px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 9px;
            background: #FFFFFF;
            border: 1px solid #D6D3D1;
            color: #111315;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 9px;
            border: 1px solid var(--rep-red);
            background: var(--rep-red);
            color: #FFFFFF;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-print:hover {
            background: #C81D0F;
            border-color: #C81D0F;
        }

        .report-sheet {
            max-width: 860px;
            margin: 28px auto 48px;
            background: var(--rep-surface);
            border: 1px solid var(--rep-border);
            border-radius: 16px;
            padding: 36px 40px;
            box-shadow: 0 2px 12px rgba(28, 25, 23, 0.05);
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            padding-bottom: 22px;
            border-bottom: 1px solid var(--rep-border);
            margin-bottom: 24px;
        }

        .brand-row {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 800;
            font-size: 1.05rem;
            letter-spacing: -0.03em;
            color: var(--rep-ink);
            margin-bottom: 10px;
        }

        .report-title {
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin: 0 0 6px;
            line-height: 1.2;
        }

        .report-sub {
            font-size: 0.86rem;
            color: var(--rep-muted);
            margin: 0;
        }

        .meta-grid {
            text-align: right;
            font-size: 0.78rem;
            color: var(--rep-soft);
            line-height: 1.7;
            white-space: nowrap;
        }

        .meta-label {
            color: var(--rep-muted);
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 26px;
        }

        .kpi-box {
            padding: 16px 18px;
            border: 1px solid var(--rep-border);
            border-radius: 12px;
            background: var(--rep-bg);
        }

        .kpi-label {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--rep-muted);
        }

        .kpi-value {
            font-size: 1.38rem;
            font-weight: 700;
            color: var(--rep-ink);
            margin: 8px 0 6px;
            letter-spacing: -0.02em;
        }

        .kpi-note {
            font-size: 0.74rem;
            color: var(--rep-muted);
        }

        .pill {
            display: inline-flex;
            align-items: center;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 600;
            border: 1px solid var(--rep-border);
            background: #FFFFFF;
            color: var(--rep-soft);
        }

        .pill-aman { background: #ECFDF5; color: #047857; border-color: #A7F3D0; }
        .pill-waspada { background: #FFFBEB; color: #92400E; border-color: #FDE68A; }
        .pill-kritis { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
        .pill-lead { background: #111315; color: #FFFFFF; border-color: #111315; }

        .section-heading {
            font-size: 0.96rem;
            font-weight: 700;
            letter-spacing: -0.015em;
            color: var(--rep-ink);
            margin: 0 0 12px;
        }

        table.member-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            border: 1px solid var(--rep-border);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 24px;
        }

        table.member-table thead th {
            padding: 10px 12px;
            text-align: left;
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--rep-muted);
            background: var(--rep-bg);
            border-bottom: 1px solid var(--rep-border);
        }

        table.member-table tbody td {
            padding: 11px 12px;
            border-bottom: 1px solid var(--rep-divider);
            vertical-align: middle;
        }

        table.member-table tbody tr:last-child td {
            border-bottom: none;
        }

        .text-right { text-align: right; }

        .notes-box {
            padding: 16px 20px;
            border-radius: 12px;
            background: var(--rep-bg);
            border: 1px solid var(--rep-border);
            border-left: 3px solid var(--rep-red);
            margin-bottom: 24px;
        }

        .notes-box ul {
            margin: 8px 0 0;
            padding-left: 18px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 0.82rem;
            color: var(--rep-soft);
            line-height: 1.5;
        }

        .report-footer {
            padding-top: 14px;
            border-top: 1px solid var(--rep-divider);
            display: flex;
            justify-content: space-between;
            gap: 16px;
            font-size: 0.72rem;
            color: var(--rep-muted);
        }

        @page {
            size: A4;
            margin: 14mm;
        }

        @media print {
            body { background: #FFFFFF; }
            .no-print { display: none !important; }
            .report-sheet {
                max-width: 100%;
                margin: 0;
                padding: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar no-print">
        <div class="print-toolbar-inner">
            <a href="{{ route('teams.show', $team) }}" class="btn-back">← Kembali ke Detail Tim</a>
            <button type="button" class="btn-print" onclick="window.print()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                <span>Simpan PDF / Cetak</span>
            </button>
        </div>
    </div>

    <article class="report-sheet">
        <header class="report-header">
            <div>
                <div class="brand-row">
                    <svg width="20" height="20" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                        <path d="M32 56.5C32 56.5 7 40.8 7 22.8C7 14.3 13.7 8 21.6 8C26.4 8 30.2 10.4 32 13.7C33.8 10.4 37.6 8 42.4 8C50.3 8 57 14.3 57 22.8C57 40.8 32 56.5 32 56.5Z" fill="#E42313"/>
                        <path d="M7 31H19.5L23.5 38.5L30.5 18.5L37.5 41.5L42.5 31H57" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>VITA · Laporan Ringkasan Mingguan Tim</span>
                </div>
                <h1 class="report-title">{{ $team->name }}</h1>
                <p class="report-sub">{{ $team->category ?: 'Umum' }} · Team Lead: <strong>{{ $teamLeadName }}</strong></p>
            </div>
            <div class="meta-grid">
                <div><span class="meta-label">Periode:</span> <span class="mono">{{ $periodLabel }}</span></div>
                <div><span class="meta-label">Dicetak:</span> <span class="mono">{{ $printedAtLabel }}</span></div>
                <div><span class="meta-label">Anggota:</span> <span class="mono">{{ $team->members->count() }} orang</span></div>
            </div>
        </header>

        <section class="kpi-grid" aria-label="Ringkasan eksekutif tim">
            <div class="kpi-box">
                <div class="kpi-label">Rata-rata Digital Fatigue</div>
                <div class="kpi-value mono">{{ $avgFatigue === null ? '—' : $avgFatigue.'/100' }}</div>
                <span class="pill {{ $fatigueStatus === 'Kritis' ? 'pill-kritis' : ($fatigueStatus === 'Waspada' ? 'pill-waspada' : ($fatigueStatus === 'Aman' ? 'pill-aman' : '')) }}">
                    {{ $fatigueStatus }}
                </span>
            </div>

            <div class="kpi-box">
                <div class="kpi-label">Total Jam Fokus Minggu Ini</div>
                <div class="kpi-value mono">{{ number_format($totalFocusHours, 1, ',', '.') }} jam</div>
                <div class="kpi-note">Risiko lembur: <span class="mono">{{ number_format($overtimeRiskHours, 1, ',', '.') }} jam</span></div>
            </div>

            <div class="kpi-box">
                <div class="kpi-label">Anggota Berisiko Burnout</div>
                <div class="kpi-value mono" style="{{ $burnoutRiskCount > 0 ? 'color: #E42313;' : '' }}">{{ $burnoutRiskCount }} anggota</div>
                <div class="kpi-note">Skor fatigue <span class="mono">≥ 70/100</span></div>
            </div>
        </section>

        <section aria-label="Daftar anggota tim">
            <h2 class="section-heading">Daftar Anggota &amp; Beban Kerja Mingguan</h2>
            <table class="member-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Peran</th>
                        <th>Email</th>
                        <th class="text-right">Digital Fatigue</th>
                        <th class="text-right">Jam Fokus</th>
                        <th>Status Risiko</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($team->members as $member)
                        @continue($member->user === null)
                        @php
                            $metrics = $memberMetrics[$member->id] ?? ['fatigue' => null, 'focus_hours' => 0];
                            $score = $metrics['fatigue'];
                            $riskLabel = match (true) {
                                $score === null => 'Belum ada data',
                                $score >= 70 => 'Kritis',
                                $score >= 45 => 'Waspada',
                                default => 'Aman',
                            };
                            $riskClass = match ($riskLabel) {
                                'Kritis' => 'pill-kritis',
                                'Waspada' => 'pill-waspada',
                                'Aman' => 'pill-aman',
                                default => '',
                            };
                        @endphp
                        <tr>
                            <td style="font-weight: 600;">{{ $member->user->name }}</td>
                            <td>
                                <span class="pill {{ $member->role === 'leader' ? 'pill-lead' : '' }}">
                                    {{ $member->role === 'leader' ? 'Team Lead' : 'Anggota' }}
                                </span>
                            </td>
                            <td style="color: var(--rep-muted);">{{ $member->user->email }}</td>
                            <td class="text-right mono" style="font-weight: 600;">{{ $score === null ? '—' : $score.'/100' }}</td>
                            <td class="text-right mono">{{ number_format($metrics['focus_hours'], 1, ',', '.') }} jam</td>
                            <td><span class="pill {{ $riskClass }}">{{ $riskLabel }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="notes-box" aria-label="Catatan dan rekomendasi VITA">
            <h2 class="section-heading" style="margin-bottom: 4px;">Catatan &amp; Rekomendasi VITA</h2>
            <ul>
                @foreach ($recommendations as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        </section>

        <footer class="report-footer">
            <span>VITA · Virtual Intelligent Assistant</span>
            <span>Indikator kebiasaan kerja digital, bukan diagnosis medis.</span>
        </footer>
    </article>
</body>
</html>
