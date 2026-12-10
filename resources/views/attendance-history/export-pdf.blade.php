<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Riwayat Kehadiran Pegawai</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            color: #333;
            line-height: 1.15;
        }
        @page {
            margin: 1.2cm 1cm;
        }
        h2 {
            text-align: center;
            margin-bottom: 2px;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .subtitle {
            text-align: center;
            margin-bottom: 15px;
            font-size: 9px;
            color: #555;
        }
        table {
            width: 100%;
            border-spacing: 0;
            border-top: 0.5px solid #888;
            border-left: 0.5px solid #888;
            margin-bottom: 20px;
            table-layout: fixed; /* Speeds up column layout calculation */
        }
        thead {
            display: table-header-group; /* Repeat headers natively on each page */
        }
        tr {
            page-break-inside: avoid; /* Prevent row splitting across pages */
        }
        th, td {
            border-right: 0.5px solid #888;
            border-bottom: 0.5px solid #888;
            padding: 3px 4px;
            vertical-align: middle;
        }
        th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: left;
            font-size: 8.5px;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        
        .cell-hadir { color: #047857; background-color: #ecfdf5; font-weight: bold; text-align: center; }
        .cell-terlambat { color: #b45309; background-color: #fffbeb; font-weight: bold; text-align: center; }
        .cell-terlambat-izin { color: #0284c7; background-color: #f0f9ff; font-weight: bold; text-align: center; }
        .cell-mengkhawatirkan { color: #be123c; background-color: #fff1f2; font-weight: bold; text-align: center; }
        .cell-alfa { color: #be123c; background-color: #fff1f2; font-weight: bold; text-align: center; }
        .cell-sakit { color: #b91c1c; background-color: #fef2f2; font-weight: bold; text-align: center; }
        .cell-izin { color: #c2410c; background-color: #fff7ed; font-weight: bold; text-align: center; }
        .cell-cuti { color: #1d4ed8; background-color: #eff6ff; font-weight: bold; text-align: center; }
        .cell-dinas { color: #4338ca; background-color: #e0e7ff; font-weight: bold; text-align: center; }
        .cell-off { color: #64748b; background-color: #f8fafc; text-align: center; }
        .cell-libur { color: #4b5563; background-color: #f3f4f6; text-align: center; }
        .cell-pending { color: #9ca3af; background-color: #fafafa; text-align: center; }

        .text-muted {
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>REKAPITULASI RIWAYAT KEHADIRAN PEGAWAI</h2>
        Periode Laporan: {{ $periodeStr }} <br>
        Dicetak pada: {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB
    </div>

    @if(count($historyList) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">No</th>
                    <th style="width: 31%;">Nama Pegawai</th>
                    <th style="width: 18%;">Hari & Tanggal</th>
                    <th style="width: 15%;">Jadwal Kerja</th>
                    <th style="width: 10%; text-align: center;">Waktu Masuk</th>
                    <th style="width: 10%; text-align: center;">Waktu Pulang</th>
                    <th style="width: 8%; text-align: center;">Status</th>
                    <th style="width: 14%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historyList as $index => $row)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>
                            <strong class="font-bold">{{ $row['employee_name'] }}</strong>
                            @if($row['employee_nip'])
                                <br><span style="font-size: 7px; color: #666; font-family: monospace;">NIP/NUPTK: {{ $row['employee_nip'] }}</span>
                            @endif
                            <br><span style="font-size: 7.5px; color: #555;">{{ $row['unit_name'] }} - {{ $row['position'] }}</span>
                        </td>
                        <td>{{ $row['date_formatted'] }}</td>
                        <td>
                            @if($row['shift_name'] === '-')
                                <span>-</span>
                            @else
                                <strong class="font-bold" style="font-size: 8px;">{{ $row['shift_name'] }}</strong>
                                @if($row['shift_start'])
                                    <br><span style="font-size: 7px; color: #666;">{{ $row['shift_start'] }} - {{ $row['shift_end'] }}</span>
                                @else
                                    <br><span style="font-size: 7px; color: #666;">Libur</span>
                                @endif
                            @endif
                        </td>
                        @php
                            $isApprovedLate = ($row['status'] === 'Terlambat' && !empty($row['leave_status']) && $row['leave_status'] === 'Approved');
                            $checkInColor = match($row['status']) {
                                'Tepat waktu', 'Hadir' => 'color: #059669;',
                                'Terlambat' => $isApprovedLate ? 'color: #0284c7;' : 'color: #d97706;',
                                'Mengkhawatirkan' => 'color: #e11d48;',
                                default => 'color: #1e293b;',
                            };
                        @endphp
                        <td class="text-center font-bold" style="font-family: monospace; {{ $row['check_in'] ? $checkInColor : '' }}">{{ $row['check_in'] ?: '-' }}</td>
                        <td class="text-center font-bold" style="font-family: monospace;">{{ $row['check_out'] ?: '-' }}</td>
                        @php
                            $cellClass = match($row['status']) {
                                'Tepat waktu', 'Hadir' => 'cell-hadir',
                                'Terlambat' => $isApprovedLate ? 'cell-terlambat-izin' : 'cell-terlambat',
                                'Mengkhawatirkan' => 'cell-mengkhawatirkan',
                                'Alpa', 'Alfa' => 'cell-alfa',
                                'Sakit' => 'cell-sakit',
                                'Izin' => 'cell-izin',
                                'Cuti' => 'cell-cuti',
                                'Dinas' => 'cell-dinas',
                                'Off' => 'cell-off',
                                'Libur' => 'cell-libur',
                                'Pending' => 'cell-pending',
                                default => 'cell-off',
                            };
                        @endphp
                        <td class="{{ $cellClass }}">
                            {{ $row['status'] === 'Libur' ? 'OFF' : (in_array($row['status'], ['Alfa', 'Alpha'], true) ? 'Alpa' : $row['status']) }}
                            @if(($row['status'] === 'Terlambat' || $row['status'] === 'Mengkhawatirkan') && $row['late_minutes'] > 0)
                                <br><span style="font-size: 7px; font-weight: bold;">+{{ $row['late_minutes'] }} mnt</span>
                            @endif
                            @if(!empty($row['leave_status']) && in_array($row['status'], ['Izin', 'Sakit', 'Cuti', 'Dinas', 'Terlambat', 'Mengkhawatirkan', 'Tepat waktu']))
                                <br><span style="font-size: 7px; font-weight: bold; color: {{ $row['leave_status'] === 'Approved' ? '#059669' : '#d97706' }};">({{ $row['leave_status'] === 'Approved' ? 'Disetujui' : 'Pending' }})</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($row['notes']) && $row['notes'] !== '-')
                                <span>{{ $row['notes'] }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">No</th>
                    <th style="width: 31%;">Nama Pegawai</th>
                    <th style="width: 18%;">Hari & Tanggal</th>
                    <th style="width: 15%;">Jadwal Kerja</th>
                    <th style="width: 10%; text-align: center;">Waktu Masuk</th>
                    <th style="width: 10%; text-align: center;">Waktu Pulang</th>
                    <th style="width: 8%; text-align: center;">Status</th>
                    <th style="width: 14%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">Tidak ada data riwayat absensi yang ditemukan.</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div style="margin-top: 40px; width: 100%;">
        <table style="border: none; width: 100%;">
            <tr style="border: none;">
                <td style="border: none; text-align: left; width: 50%;"></td>
                <td style="border: none; text-align: center; width: 50%; font-size: 9.5px;">
                    Mengetahui,<br>
                    Kepala Bagian Kepegawaian<br><br><br><br><br>
                    <strong>(________________________)</strong>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
