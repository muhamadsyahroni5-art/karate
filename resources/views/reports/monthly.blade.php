<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Bulanan {{ $athlete->full_name }} - {{ $periodLabel }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        h1 { font-size: 18px; margin: 0 0 2px; color: #0f172a; }
        h2 { font-size: 12.5px; margin: 18px 0 8px; color: #0f766e; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .muted { color: #64748b; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .header-table td { vertical-align: top; padding: 0; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; background: #ccfbf1; color: #115e59; font-weight: bold; }
        .summary-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .summary-table td { width: 25%; border: 1px solid #e2e8f0; padding: 8px; background: #f8fafc; }
        .summary-label { font-size: 9px; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
        .summary-value { font-size: 18px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .up { color: #047857; font-weight: bold; }
        .down { color: #b91c1c; font-weight: bold; }
        .data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .data th { background: #f1f5f9; text-align: left; padding: 6px 7px; font-size: 9px; text-transform: uppercase; color: #475569; border-bottom: 1px solid #cbd5e1; }
        .data td { padding: 5px 7px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .data td.num, .data th.num { text-align: right; }
        .charts { width: 100%; border-collapse: collapse; }
        .charts td { vertical-align: top; text-align: center; }
        .chart-title { font-size: 10px; color: #475569; margin-top: 4px; font-weight: bold; }
        .legend { font-size: 9px; color: #475569; margin-top: 4px; }
        .dot { display: inline-block; width: 8px; height: 8px; border-radius: 4px; margin-right: 4px; }
        .note { border-left: 3px solid #0f766e; padding: 5px 9px; background: #f8fafc; margin-bottom: 6px; }
        .page-break { page-break-before: always; }
        ul { margin: 4px 0 0 16px; padding: 0; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <h1>Laporan Bulanan Perkembangan Atlet</h1>
                <div class="muted">{{ $athlete->dojo?->name }} &middot; {{ $periodLabel }}</div>
            </td>
            <td style="text-align: right;">
                <span class="badge">Statistik Atlet Karate</span><br>
                <span class="muted" style="font-size: 9px;">Dibuat {{ $generatedAt->copy()->locale('id')->translatedFormat('d F Y H:i') }}</span>
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Atlet</div>
                <div style="font-weight: bold; font-size: 12px; margin-top: 3px;">{{ $athlete->full_name }}</div>
                <div class="muted">{{ $athlete->gender->label() }}, {{ $athlete->age }} tahun &middot; {{ $athlete->belt_rank }} &middot; {{ $athlete->discipline->label() }}</div>
            </td>
            <td>
                <div class="summary-label">Skor Total</div>
                <div class="summary-value">{{ $radar['summary']['current_overall'] !== null ? number_format($radar['summary']['current_overall'], 1, ',', '.') : '-' }}</div>
                @if ($radar['summary']['overall_delta'] !== null)
                    <div class="{{ $radar['summary']['overall_delta'] >= 0 ? 'up' : 'down' }}">
                        {{ $radar['summary']['overall_delta'] >= 0 ? '+' : '' }}{{ number_format($radar['summary']['overall_delta'], 1, ',', '.') }} dari bulan lalu
                    </div>
                @endif
            </td>
            <td>
                <div class="summary-label">Kehadiran</div>
                <div class="summary-value">{{ number_format($attendance['percentage'], 0, ',', '.') }}%</div>
                <div class="muted">{{ $attendance['present'] }} hadir dari {{ $attendance['total'] }} sesi</div>
            </td>
            <td>
                <div class="summary-label">Pelatih</div>
                <div style="font-weight: bold; margin-top: 4px;">{{ $athlete->coach?->name ?? '-' }}</div>
                <div class="muted">Berat {{ number_format((float) $athlete->weight_kg, 0, ',', '.') }} kg</div>
            </td>
        </tr>
    </table>

    @if (! $hasCurrentAssessment)
        <p style="margin-top: 12px; padding: 8px; background: #fef3c7; color: #92400e; border-radius: 4px;">
            Belum ada penilaian final untuk {{ $periodLabel }}. Grafik menampilkan data pembanding dan target.
        </p>
    @endif

    <h2>Grafik Laba-laba (0-100)</h2>
    <table class="charts">
        <tr>
            <td width="48%">
                <img src="{{ $radarImage }}" style="width: 340px;" alt="Grafik radar">
                <div class="legend">
                    <span class="dot" style="background:#0f766e;"></span>Bulan ini
                    &nbsp;<span class="dot" style="background:#64748b;"></span>Bulan lalu
                    &nbsp;<span class="dot" style="background:#d97706;"></span>Target
                </div>
            </td>
            <td width="52%" style="text-align: left; padding-left: 10px;">
                <div class="chart-title" style="text-align: left; margin-bottom: 6px;">Perbandingan per indikator</div>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Indikator</th>
                            <th class="num">Nilai</th>
                            <th class="num">Skor</th>
                            <th class="num">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($radar['axes'] as $axis)
                            <tr>
                                <td>{{ $axis['label'] }}<br><span class="muted">{{ $axis['unit'] }}</span></td>
                                <td class="num">{{ $axis['current_raw'] !== null ? number_format($axis['current_raw'], 2, ',', '.') : '-' }}</td>
                                <td class="num">{{ $axis['current_score'] !== null ? number_format($axis['current_score'], 1, ',', '.') : '-' }}</td>
                                <td class="num {{ ($axis['delta'] ?? 0) > 0 ? 'up' : (($axis['delta'] ?? 0) < 0 ? 'down' : '') }}">
                                    @if ($axis['delta'] !== null)
                                        {{ $axis['delta'] > 0 ? '+' : '' }}{{ number_format($axis['delta'], 1, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="muted" style="margin-top: 6px; font-size: 9px;">
                    Target diambil dari target aktif atlet pada {{ $periodLabel }}. Skor total adalah rata-rata berbobot indikator.
                </div>
            </td>
        </tr>
    </table>

    <h2>Tren Skor Total (12 Bulan)</h2>
    <img src="{{ $trendImage }}" style="width: 540px;" alt="Grafik tren">
    @if ($trend['events'] !== [])
        <div class="legend" style="margin-top: 4px;">
            Peristiwa:
            @foreach ($trend['events'] as $event)
                <span style="margin-right: 10px;">
                    <span class="dot" style="background: {{ $event['type'] === 'injury' ? '#dc2626' : ($event['type'] === 'competition' ? '#2563eb' : ($event['type'] === 'belt_exam' ? '#7c3aed' : '#64748b')) }};"></span>
                    {{ $event['type_label'] }}: {{ $event['title'] }} ({{ \Illuminate\Support\Carbon::parse($event['start_date'])->locale('id')->translatedFormat('d M Y') }})
                </span>
            @endforeach
        </div>
    @endif

    <h2>Beban Latihan Mingguan (sRPE, 8 Minggu)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Minggu mulai</th>
                @foreach ($weeklyLoads as $week)
                    <th class="num">{{ $week['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Beban</td>
                @foreach ($weeklyLoads as $week)
                    <td class="num">{{ number_format($week['load'], 0, ',', '.') }}</td>
                @endforeach
            </tr>
            <tr>
                <td>Sesi</td>
                @foreach ($weeklyLoads as $week)
                    <td class="num">{{ $week['sessions'] }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>

    <h2>Catatan Pelatih</h2>
    @if ($assessment?->notes)
        <div class="note"><strong>Catatan penilaian:</strong><br>{{ $assessment->notes }}</div>
    @endif
    @forelse ($sharedNotes as $note)
        <div class="note">
            <strong>{{ $note->author?->name ?? 'Pelatih' }}</strong>
            <span class="muted">({{ $note->created_at->copy()->locale('id')->translatedFormat('d M Y') }})</span><br>
            {{ $note->body }}
            @if ($note->video_url)
                <br><span class="muted">Video: {{ $note->video_url }} {{ $note->video_timestamp ? '#'.$note->video_timestamp : '' }}</span>
            @endif
        </div>
    @empty
        @if (! $assessment?->notes)
            <p class="muted">Belum ada catatan yang dibagikan untuk bulan ini.</p>
        @endif
    @endforelse

    <h2>Peristiwa Konteks (6 Bulan Terakhir)</h2>
    @if ($events->isEmpty())
        <p class="muted">Tidak ada peristiwa tercatat.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Judul</th>
                    <th>Hasil</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td>{{ $event->start_date->copy()->locale('id')->translatedFormat('d M Y') }}{{ $event->end_date ? ' - '.$event->end_date->copy()->locale('id')->translatedFormat('d M Y') : '' }}</td>
                        <td>{{ $event->type->label() }}</td>
                        <td>{{ $event->title }}</td>
                        <td>{{ $event->result ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="muted" style="margin-top: 22px; font-size: 8.5px;">
        Laporan dihasilkan otomatis oleh aplikasi Statistik Atlet Karate. Data pribadi atlet bersifat rahasia dan hanya untuk keperluan pembinaan.
    </p>
</body>
</html>
