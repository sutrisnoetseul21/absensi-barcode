<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rekap Presensi Sholat Dhuha Per Kelas - {{ $selectedDateFormatted }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm 8mm 14mm 8mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5px; color: #1e293b; margin: 0; padding: 0; line-height: 1.3; }
        .header { text-align: center; border-bottom: 2px solid #92400e; padding-bottom: 6px; margin-bottom: 10px; }
        .school-name { font-size: 14px; font-weight: 900; color: #b45309; text-transform: uppercase; margin: 0; }
        .report-title { font-size: 11px; font-weight: bold; color: #0f172a; margin: 3px 0 1px 0; text-transform: uppercase; }
        .report-sub { font-size: 8px; color: #475569; margin: 0; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 7.5px; margin-bottom: 10px; }
        .data-table thead th { background-color: #b45309; color: #ffffff; padding: 4px 2px; border: 1px solid #92400e; text-align: center; }
        .data-table tbody td { padding: 3px 2px; border: 1px solid #e2e8f0; }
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
        Rekap Sholat Dhuha Per Kelas &bull; Dicetak pada: {{ $generatedAt }}
    </div>

    <div class="header">
        <div class="school-name">{{ $sekolah?->school_name ?? 'SEKOLAH' }}</div>
        <div class="report-title">LAPORAN REKAPITULASI PRESENSI SHOLAT DHUHA PER KELAS (L/P)</div>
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

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width:20px;">No</th>
                <th rowspan="2">Kelas</th>
                <th rowspan="2">Wali Kelas</th>
                <th colspan="2">Total</th>
                <th colspan="2">Non-Muslim</th>
                <th colspan="2">Hadir</th>
                <th colspan="2">Ijin / Haid</th>
                <th colspan="2">Alpa</th>
                <th colspan="2">Belum</th>
                <th colspan="2">% Hadir</th>
                <th rowspan="2" style="width:65px;">Paraf</th>
            </tr>
            <tr>
                <th>L</th><th>P</th>
                <th>L</th><th>P</th>
                <th>L</th><th>P</th>
                <th>L</th><th>P</th>
                <th>L</th><th>P</th>
                <th>L</th><th>P</th>
                <th>L</th><th>P</th>
            </tr>
        </thead>
        <tbody>
            @forelse($classesSummary as $row)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td class="center"><strong>{{ $row['name'] }}</strong></td>
                    <td>{{ $row['wali_kelas'] }}</td>
                    <td class="center">{{ $row['total_l'] }}</td>
                    <td class="center">{{ $row['total_p'] }}</td>
                    <td class="center">{{ $row['non_muslim_l'] }}</td>
                    <td class="center">{{ $row['non_muslim_p'] }}</td>
                    <td class="center" style="color:#047857;font-weight:bold;">{{ $row['hadir_l'] }}</td>
                    <td class="center" style="color:#047857;font-weight:bold;">{{ $row['hadir_p'] }}</td>
                    <td class="center" style="color:#1d4ed8;">{{ $row['ijin_l'] }}</td>
                    <td class="center" style="color:#1d4ed8;">{{ $row['ijin_p'] }}</td>
                    <td class="center" style="color:#be123c;">{{ $row['tidak_hadir_l'] }}</td>
                    <td class="center" style="color:#be123c;">{{ $row['tidak_hadir_p'] }}</td>
                    <td class="center" style="color:#d97706;">{{ $row['belum_l'] }}</td>
                    <td class="center" style="color:#d97706;">{{ $row['belum_p'] }}</td>
                    <td class="center"><strong>{{ $row['persen_l'] }}%</strong></td>
                    <td class="center"><strong>{{ $row['persen_p'] }}%</strong></td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="18" class="center" style="padding:12px;">Belum ada data kelas.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" style="text-align:right;padding-right:6px;">TOTAL SEKOLAH</td>
                <td class="center">{{ $stats['total_l'] ?? 0 }}</td>
                <td class="center">{{ $stats['total_p'] ?? 0 }}</td>
                <td class="center">{{ $stats['non_muslim_l'] ?? 0 }}</td>
                <td class="center">{{ $stats['non_muslim_p'] ?? 0 }}</td>
                <td class="center">{{ $stats['hadir_l'] ?? 0 }}</td>
                <td class="center">{{ $stats['hadir_p'] ?? 0 }}</td>
                <td class="center">{{ $stats['ijin_l'] ?? 0 }}</td>
                <td class="center">{{ $stats['ijin_p'] ?? 0 }}</td>
                <td class="center">{{ $stats['tidak_hadir_l'] ?? 0 }}</td>
                <td class="center">{{ $stats['tidak_hadir_p'] ?? 0 }}</td>
                <td class="center">{{ $stats['belum_l'] ?? 0 }}</td>
                <td class="center">{{ $stats['belum_p'] ?? 0 }}</td>
                <td class="center">{{ $stats['persen_l'] ?? 0 }}%</td>
                <td class="center">{{ $stats['persen_p'] ?? 0 }}%</td>
                <td></td>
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
