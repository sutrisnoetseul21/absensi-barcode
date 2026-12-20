<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Rekapitulasi Sholat Dhuha</title>
    <style>
        @page { size: A4 landscape; margin: 15mm 10mm 20mm 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 9px; color: #1a1a2e; margin: 0; padding: 0; }
        .simple-header { text-align: center; margin-bottom: 18px; font-size: 11px; font-weight: bold; line-height: 1.5; }
        .schedule-note { font-size: 8.5px; color: #92400e; font-weight: normal; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 8px; }
        .data-table thead tr th { background-color: #b45309; color: #ffffff; font-weight: bold; text-align: center; padding: 4px 2px; border: 1px solid #92400e; }
        .data-table tbody tr td { padding: 3px 2px; border: 1px solid #fde68a; vertical-align: middle; }
        .data-table tbody tr:nth-child(even) { background-color: #fffbeb; }
        .data-table tbody tr:nth-child(odd) { background-color: #ffffff; }
        .data-table td.center { text-align: center; }
        .data-table td.nama { font-weight: bold; text-align: left; padding-left: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 130px; }
        .data-table td.nisn { text-align: center; white-space: nowrap; }
        .text-hadir { color: #065f46; font-weight: bold; }
        .text-ijin { color: #1e40af; font-weight: bold; }
        .text-alpa { color: #991b1b; font-weight: bold; }
        .bg-total { background-color: #fef3c7; font-weight: bold; }
        .nm-row td { background-color: #eef2ff !important; color: #6366f1; }
        .nm-row td.nama { font-style: italic; color: #4f46e5; }
        .signature-section { margin-top: 20px; width: 100%; display: table; }
        .signature-left, .signature-right { display: table-cell; width: 50%; text-align: center; vertical-align: top; }
        .ttd-title { font-size: 9px; margin-bottom: 40px; }
        .ttd-name { font-weight: bold; text-decoration: underline; font-size: 9.5px; }
        .ttd-nip { font-size: 8.5px; color: #555; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #ccc; text-align: center; font-size: 7px; color: #888; padding: 4px 0; }
    </style>
</head>
<body>
    <div class="footer">
        Sistem Presensi Sholat Dhuha Digital &bull; Dicetak pada: {{ $generatedAt }}
    </div>

    <div class="simple-header">
        REKAPITULASI KEHADIRAN SHOLAT DHUHA<br>
        PERIODE {{ strtoupper($periodeLabel) }}<br>
        {{ strtoupper($sekolah?->school_name ?? 'SEKOLAH') }}<br>
        KELAS {{ strtoupper($kelas?->name ?? '') }} &bull; TAHUN AJARAN {{ $tahunAjaran?->name ?? '-' }}
        @if(!empty($scheduledDays))
            <div class="schedule-note">Jadwal Rutin: {{ implode(', ', $scheduledDays) }}</div>
        @endif
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 20px;">No</th>
                <th rowspan="2" style="width: 50px;">NISN</th>
                <th rowspan="2" style="width: 130px;">Nama Siswa</th>
                <th rowspan="2" style="width: 20px;">JK</th>
                @foreach($monthsList as $m)
                    <th colspan="3" style="text-align: center;">{{ $m['name'] }}</th>
                @endforeach
                <th colspan="4" style="text-align: center; background-color: #92400e;">Total Kumulatif</th>
            </tr>
            <tr>
                @foreach($monthsList as $m)
                    <th style="width: 16px;">H</th>
                    <th style="width: 16px;">I</th>
                    <th style="width: 16px;">A</th>
                @endforeach
                <th style="width: 18px; background-color: #92400e;">H</th>
                <th style="width: 18px; background-color: #92400e;">I</th>
                <th style="width: 18px; background-color: #92400e;">A</th>
                <th style="width: 24px; background-color: #92400e;">%</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse($studentsData as $st)
                @php
                    $isNonMuslim = $st['is_non_muslim'] ?? false;
                    $totH = $st['total']['hadir'] ?? 0;
                    $totI = $st['total']['ijin'] ?? 0;
                    $totA = $st['total']['tidak_hadir'] ?? 0;
                    $grandTotal = $totH + $totI + $totA;
                    $pct = (!$isNonMuslim && $grandTotal > 0) ? round(($totH / $grandTotal) * 100, 1) : 0;
                @endphp
                <tr class="{{ $isNonMuslim ? 'nm-row' : '' }}">
                    <td class="center">{{ $no++ }}</td>
                    <td class="nisn">{{ $st['nisn'] }}</td>
                    <td class="nama">{{ $st['name'] }}{{ $isNonMuslim ? ' *' : '' }}</td>
                    <td class="center" style="font-weight: bold;">{{ $st['gender'] ?? '-' }}</td>
                    @foreach($monthsList as $m)
                        @php $mStats = $st['months'][$m['key']] ?? []; @endphp
                        @if($isNonMuslim)
                            <td class="center" style="color:#818cf8;font-style:italic;">-</td>
                            <td class="center" style="color:#818cf8;font-style:italic;">-</td>
                            <td class="center" style="color:#818cf8;font-style:italic;">-</td>
                        @else
                            <td class="center text-hadir">{{ $mStats['hadir'] ?? 0 }}</td>
                            <td class="center text-ijin">{{ $mStats['ijin'] ?? 0 }}</td>
                            <td class="center text-alpa">{{ $mStats['tidak_hadir'] ?? 0 }}</td>
                        @endif
                    @endforeach
                    @if($isNonMuslim)
                        <td class="center bg-total" style="color:#818cf8;font-style:italic;">-</td>
                        <td class="center bg-total" style="color:#818cf8;font-style:italic;">-</td>
                        <td class="center bg-total" style="color:#818cf8;font-style:italic;">-</td>
                        <td class="center bg-total" style="color:#818cf8;font-style:italic;font-size:7px;">N/A</td>
                    @else
                        <td class="center bg-total text-hadir">{{ $totH }}</td>
                        <td class="center bg-total text-ijin">{{ $totI }}</td>
                        <td class="center bg-total text-alpa">{{ $totA }}</td>
                        <td class="center bg-total">{{ $pct }}%</td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 4 + (count($monthsList) * 3) + 4 }}" style="text-align:center; padding: 15px; color: #888;">
                        Tidak ada data siswa terdaftar di kelas ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="font-size:8px; color:#555; margin-top:8px; margin-bottom:12px; line-height: 1.4;">
        <strong>Keterangan:</strong>
        H = Hadir Sholat Dhuha &bull; I = Ijin / Berhalangan (Haid) &bull; A = Alpa &bull;
        <span style="color:#6366f1;">* = Non-Muslim (tidak diwajibkan sholat dhuha, tidak dihitung dalam statistik)</span>
    </div>

    <div class="signature-section">
        <div class="signature-left">
            <div class="ttd-title">
                Mengetahui,<br>Kepala {{ $sekolah?->school_name ?? 'Sekolah' }}
            </div>
            <div class="ttd-name">{{ $sekolah?->principal_name ?? '-' }}</div>
            <div class="ttd-nip">NIP. {{ $sekolah?->principal_nip ?? '-' }}</div>
        </div>
        <div class="signature-right">
            <div class="ttd-title">
                {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>Koordinator Sholat Dhuha
            </div>
            <div class="ttd-name">{{ $koordinator?->name ?? '-' }}</div>
            <div class="ttd-nip">NIP. {{ $koordinator?->nip ?? '-' }}</div>
        </div>
    </div>
</body>
</html>
