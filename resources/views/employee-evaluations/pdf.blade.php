<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Evaluasi & Pembinaan Pegawai - {{ $employeeName }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .app-name { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #0f766e; letter-spacing: 0.6px; }
        .doc-title { font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .meta-box { width: 100%; border-collapse: collapse; margin-bottom: 14px; background: #f8fafc; border: 1px solid #cbd5e1; }
        .meta-box td { padding: 6px 10px; vertical-align: top; }
        .meta-label { width: 110px; color: #64748b; font-weight: bold; font-size: 9.5px; text-transform: uppercase; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; vertical-align: top; }
        table.data th { background: #f1f5f9; font-size: 9.5px; font-weight: bold; text-transform: uppercase; color: #334155; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: bold; }
        .badge-monitoring { background: #fef3c7; color: #92400e; }
        .badge-resolved { background: #dcfce7; color: #166534; }
        .footer { margin-top: 18px; font-size: 9.5px; color: #64748b; text-align: right; }
        .empty { text-align: center; padding: 20px; color: #64748b; font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <div class="app-name">{{ setting('app_name', 'SANS HRD') }}</div>
        <div class="doc-title">Catatan Evaluasi &amp; Pembinaan Mandiri Pegawai</div>
    </div>

    <table class="meta-box">
        <tr>
            <td class="meta-label">Nama Pegawai</td>
            <td><strong>{{ $employeeName }}</strong></td>
            <td class="meta-label">Unit Sekolah</td>
            <td>{{ strtoupper($unit->name) }}</td>
        </tr>
        <tr>
            <td class="meta-label">NIY</td>
            <td>{{ $employeeNiy ?: '-' }}</td>
            <td class="meta-label">Jabatan</td>
            <td>{{ $employeePosition ?: '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 26px; text-align: center;">No</th>
                <th style="width: 78px;">Tanggal</th>
                <th style="width: 135px;">Kasus</th>
                <th>Hasil Evaluasi / Pembinaan</th>
                <th style="width: 145px;">Tindak Lanjut</th>
                <th style="width: 76px; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($evaluations as $i => $ev)
                <tr>
                    <td style="text-align: center;">{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $ev->evaluation_date?->format('d/m/Y') ?? '-' }}</strong>
                        <div style="font-size: 8.5px; color: #64748b; margin-top: 2px;">{{ $ev->creator->name ?? 'HRD' }}</div>
                    </td>
                    <td>{!! nl2br(e($ev->case_title)) !!}</td>
                    <td>{!! nl2br(e($ev->evaluation_result)) !!}</td>
                    <td>{!! nl2br(e($ev->follow_up)) !!}</td>
                    <td style="text-align: center;">
                        <span class="badge {{ $ev->status === 'resolved' ? 'badge-resolved' : 'badge-monitoring' }}">
                            {{ \App\Models\EmployeeEvaluation::STATUSES[$ev->status] ?? $ev->status }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">Belum ada catatan pembinaan mandiri untuk pegawai ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada {{ $printedAt->format('d/m/Y H:i') }} WIB • Dokumen Internal HRD
    </div>
</body>
</html>
