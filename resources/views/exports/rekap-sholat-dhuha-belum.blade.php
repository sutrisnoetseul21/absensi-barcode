<table>
    <thead>
        <tr>
            <th colspan="7" style="font-weight: bold; font-size: 14px; text-align: center;">
                DAFTAR SISWA MUSLIM BELUM PRESENSI SHOLAT DHUHA
            </th>
        </tr>
        <tr>
            <th colspan="7" style="font-weight: bold; font-size: 12px; text-align: center;">
                {{ strtoupper($sekolah?->school_name ?? 'SEKOLAH') }}
            </th>
        </tr>
        <tr>
            <th colspan="7" style="font-size: 10px; text-align: center; color: #475569;">
                Hari / Tanggal: {{ $selectedDateFormatted }} | Tahun Ajaran {{ strtoupper($tahunAjaran?->name ?? '-') }}
            </th>
        </tr>
        <tr></tr>
        <tr>
            <th style="font-weight: bold; background-color: #b45309; color: #ffffff; text-align: center; vertical-align: middle; border: 1px solid #000000;">No</th>
            <th style="font-weight: bold; background-color: #b45309; color: #ffffff; text-align: left; vertical-align: middle; border: 1px solid #000000;">Nama Siswa</th>
            <th style="font-weight: bold; background-color: #b45309; color: #ffffff; text-align: center; vertical-align: middle; border: 1px solid #000000;">Kelas</th>
            <th style="font-weight: bold; background-color: #b45309; color: #ffffff; text-align: center; vertical-align: middle; border: 1px solid #000000;">NISN</th>
            <th style="font-weight: bold; background-color: #b45309; color: #ffffff; text-align: center; vertical-align: middle; border: 1px solid #000000;">Status</th>
            <th style="font-weight: bold; background-color: #b45309; color: #ffffff; text-align: center; vertical-align: middle; border: 1px solid #000000;">No HP Orang Tua / Wali</th>
            <th style="font-weight: bold; background-color: #b45309; color: #ffffff; text-align: left; vertical-align: middle; border: 1px solid #000000;">Catatan / Tindak Lanjut</th>
        </tr>
    </thead>
    <tbody>
        @forelse($unattendedStudents as $index => $st)
            <tr>
                <td style="text-align: center; border: 1px solid #000000;">{{ $index + 1 }}</td>
                <td style="font-weight: bold; border: 1px solid #000000;">{{ $st['name'] }}</td>
                <td style="text-align: center; font-weight: bold; border: 1px solid #000000;">Kelas {{ $st['class_name'] }}</td>
                <td style="text-align: center; border: 1px solid #000000;">{{ $st['nisn'] ?? '-' }}</td>
                <td style="text-align: center; font-weight: bold; color: #92400e; background-color: #fef3c7; border: 1px solid #000000;">Belum Absen Dhuha</td>
                <td style="text-align: center; border: 1px solid #000000;">{{ $st['phone'] ?: '-' }}</td>
                <td style="border: 1px solid #000000;"></td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align: center; padding: 10px; font-weight: bold; color: #166534; border: 1px solid #000000;">
                    Alhamdulillah, tidak ada siswa Muslim yang belum terdata Sholat Dhuha pada tanggal ini.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr></tr>
        <tr>
            <td colspan="2" style="text-align: center;">Mengetahui,</td>
            <td colspan="3"></td>
            <td colspan="2" style="text-align: center;">{{ $selectedDateFormatted }}</td>
        </tr>
        <tr>
            <td colspan="2" style="text-align: center; font-weight: bold;">Kepala {{ $sekolah?->school_name ?? 'Sekolah' }}</td>
            <td colspan="3"></td>
            <td colspan="2" style="text-align: center; font-weight: bold;">Koordinator Sholat Dhuha</td>
        </tr>
        <tr></tr>
        <tr></tr>
        <tr></tr>
        <tr>
            <td colspan="2" style="text-align: center; font-weight: bold; text-decoration: underline;">{{ $sekolah?->principal_name ?? '-' }}</td>
            <td colspan="3"></td>
            <td colspan="2" style="text-align: center; font-weight: bold; text-decoration: underline;">{{ $koordinator?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td colspan="2" style="text-align: center;">NIP. {{ $sekolah?->principal_nip ?? '-' }}</td>
            <td colspan="3"></td>
            <td colspan="2" style="text-align: center;">NIP. {{ $koordinator?->nip ?? '-' }}</td>
        </tr>
    </tfoot>
</table>
