<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rekap Presensi Sholat Dhuha Harian - {{ $selectedDateFormatted }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm 8mm 14mm 8mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5px; color: #1e293b; margin: 0; padding: 0; line-height: 1.3; }
        .header { text-align: center; border-bottom: 2px solid #92400e; padding-bottom: 6px; margin-bottom: 10px; }
        .school-name { font-size: 14px; font-weight: 900; color: #b45309; text-transform: uppercase; margin: 0; }
        .report-title { font-size: 11px; font-weight: bold; color: #0f172a; margin: 3px 0 1px 0; text-transform: uppercase; }
        .report-sub { font-size: 8px; color: #475569; margin: 0; }
        .summary-grid { width: 100%; border-collapse: separate; border-spacing: 6px; margin-bottom: 8px; }
        .summary-box { border: 1px solid #fde68a; background-color: #fffbeb; padding: 6px 8px; text-align: center; border-radius: 4px; }
        .summary-val { font-size: 14px; font-weight: 900; color: #b45309; }
        .summary-lbl { font-size: 7.5px; color: #64748b; text-transform: uppercase; font-weight: bold; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 8px; margin-bottom: 10px; }
        .data-table thead th { background-color: #b45309; color: #ffffff; padding: 5px 3px; border: 1px solid #92400e; text-align: center; }
        .data-table tbody td { padding: 4px 3px; border: 1px solid #e2e8f0; }
        .data-table tbody tr:nth-child(even) { background-color: #fffbeb; }
        .center { text-align: center; }
        .total-row td { background-color: #fef3c7 !important; font-weight: bold; border-top: 2px solid #92400e; }
        .signature-section { margin-top: 14px; width: 100%; display: table; }
        .signature-col { display: table-cell; width: 50%; text-align: center; vertical-align: top; }
        .ttd-title { font-size: 8.5px; margin-bottom: 36px; }
        .ttd-name { font-weight: bold; text-decoration: underline; font-size: 9px; }
        .ttd-nip { font-size: 8px; color: #475569; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #cbd5e1; text-align: center; font-size: 7px; color: #64748b; padding: 3px 0; }
    </style>
</head>
<body>
    <div class="footer">
        Rekap Harian Sholat Dhuha &bull; Dicetak pada: {{ $generatedAt }}
    </div>

    <div class="header">
        <div class="school-name">{{ $sekolah?->school_name ?? 'SEKOLAH' }}</div>
        <div class="report-title">LAPORAN REKAPITULASI HARIAN PRESENSI SHOLAT DHUHA</div>
        <div class="report-sub">
            {{ $selectedDateFormatted }} &bull; Tahun Ajaran {{ $tahunAjaran?->name ?? '-' }}
            @if(!empty($scheduledDays)) &bull; Jadwal Rutin: {{ implode(', ', $scheduledDays) }} @endif
        </div>
        @if(!empty($isHoliday))
            <div style="margin-top:4px; font-size:8px; font-weight:bold; color:#92400e;">
                Catatan: {{ $holidayDesc ?: 'Bukan jadwal rutin Sholat Dhuha' }}
            </div>
        @endif
    </div>

    <table class="summary-grid">
        <tr>
            <td class="summary-box">
                <div class="summary-lbl">Wajib Sholat</div>
                <div class="summary-val">{{ $stats['muslim_total'] ?? 0 }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-lbl">Hadir</div>
                <div class="summary-val" style="color:#047857;">{{ $stats['hadir'] ?? 0 }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-lbl">Ijin / Haid</div>
                <div class="summary-val" style="color:#1d4ed8;">{{ $stats['ijin'] ?? 0 }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-lbl">Alpa</div>
                <div class="summary-val" style="color:#be123c;">{{ $stats['tidak_hadir'] ?? 0 }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-lbl">Belum Absen</div>
                <div class="summary-val" style="color:#d97706;">{{ $stats['belum'] ?? 0 }}</div>
            </td>
            <td class="summary-box">
                <div class="summary-lbl">% Kehadiran</div>
                <div class="summary-val">{{ $stats['persen'] ?? 0 }}%</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width:24px;">No</th>
                <th>Kelas</th>
                <th>Wali Kelas</th>
                <th>Total</th>
                <th>Non-Muslim</th>
                <th>Wajib Sholat</th>
                <th>Hadir</th>
                <th>Ijin / Haid</th>
                <th>Alpa</th>
                <th>Belum</th>
                <th>% Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse($classesSummary as $row)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td class="center"><strong>{{ $row['name'] }}</strong></td>
                    <td>{{ $row['wali_kelas'] }}</td>
                    <td class="center">{{ $row['total'] }}</td>
                    <td class="center">{{ $row['non_muslim_total'] }}</td>
                    <td class="center"><strong>{{ $row['muslim_total'] }}</strong></td>
                    <td class="center" style="color:#047857;font-weight:bold;">{{ $row['hadir'] }}</td>
                    <td class="center" style="color:#1d4ed8;">{{ $row['ijin'] }}</td>
                    <td class="center" style="color:#be123c;">{{ $row['tidak_hadir'] }}</td>
                    <td class="center" style="color:#d97706;">{{ $row['belum'] }}</td>
                    <td class="center"><strong>{{ $row['persen'] }}%</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="center" style="padding:12px;">Belum ada data kelas.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" style="text-align:right;padding-right:8px;">TOTAL SEKOLAH</td>
                <td class="center">{{ $stats['total_students'] ?? 0 }}</td>
                <td class="center">{{ $stats['non_muslim_total'] ?? 0 }}</td>
                <td class="center">{{ $stats['muslim_total'] ?? 0 }}</td>
                <td class="center">{{ $stats['hadir'] ?? 0 }}</td>
                <td class="center">{{ $stats['ijin'] ?? 0 }}</td>
                <td class="center">{{ $stats['tidak_hadir'] ?? 0 }}</td>
                <td class="center">{{ $stats['belum'] ?? 0 }}</td>
                <td class="center">{{ $stats['persen'] ?? 0 }}%</td>
            </tr>
        </tbody>
    </table>

    <div class="signature-section">
        <div class="signature-col">
            <div class="ttd-title">Mengetahui,<br>Kepala {{ $sekolah?->school_name ?? 'Sekolah' }}</div>
            <div class="ttd-name">{{ $sekolah?->principal_name ?? '-' }}</div>
            <div class="ttd-nip">NIP. {{ $sekolah?->principal_nip ?? '-' }}</div>
        </div>
        <div class="signature-col">
            <div class="ttd-title">{{ $selectedDateFormatted }}<br>Koordinator Sholat Dhuha</div>
            <div class="ttd-name">{{ $koordinator?->name ?? '-' }}</div>
            <div class="ttd-nip">NIP. {{ $koordinator?->nip ?? '-' }}</div>
        </div>
    </div>
</body>
</html>
