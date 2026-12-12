<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Evaluasi & Pembinaan Pegawai - {{ $employeeName }}</title>
    @php
        $appName = setting('app_name', 'SANS HRD');
        $logoDataUri = null;
        $logoStyle = 'max-height: 50px; max-width: 60px; width: auto; height: auto;';
        $logoSetting = setting('app_logo');
        if ($logoSetting) {
            $fullLogoPath = storage_path('app/public/' . ltrim((string) $logoSetting, '/'));
            if (is_file($fullLogoPath) && is_readable($fullLogoPath)) {
                $ext = strtolower((string) pathinfo($fullLogoPath, PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true)) {
                    $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : ('image/' . $ext);
                    $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullLogoPath));
                    $imgInfo = @getimagesize($fullLogoPath);
                    if (is_array($imgInfo) && ! empty($imgInfo[0]) && ! empty($imgInfo[1])) {
                        $scale = min(50 / (float) $imgInfo[1], 60 / (float) $imgInfo[0]);
                        $drawW = round((float) $imgInfo[0] * $scale, 1);
                        $drawH = round((float) $imgInfo[1] * $scale, 1);
                        $logoStyle = "width: {$drawW}px; height: {$drawH}px;";
                    }
                }
            }
        }

        $totalNotes = $evaluations->count();
        $monitoringCount = $evaluations->where('status', \App\Models\EmployeeEvaluation::STATUS_MONITORING)->count();
        $resolvedCount = $evaluations->where('status', \App\Models\EmployeeEvaluation::STATUS_RESOLVED)->count();
        $waitingConfirmCount = $evaluations->filter(fn ($ev) => (bool) ($ev->requires_acknowledgement ?? true) && is_null($ev->acknowledged_at))->count();
        $printedWib = $printedAt->copy()->timezone('Asia/Jakarta');
    @endphp
    <style>
        @page {
            margin: 15mm 16mm 18mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        /* RUNNING FOOTER */
        .page-footer {
            position: fixed;
            bottom: -11mm;
            left: 0;
            right: 0;
            border-top: 0.75px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.5pt;
            color: #64748b;
        }
        .page-footer table {
            width: 100%;
            border-collapse: collapse;
        }

        /* LETTERHEAD / KOP SURAT */
        .letterhead-wrap {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 2px;
            margin-bottom: 14px;
        }
        .letterhead {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 0.75px solid #64748b;
            padding-bottom: 8px;
        }
        .letterhead td {
            vertical-align: middle;
            padding-bottom: 8px;
        }
        .logo-cell {
            width: 1%;
            white-space: nowrap;
            padding-right: 12px;
        }
        .logo-img {
            display: block;
        }
        .logo-monogram {
            width: 40px;
            height: 40px;
            background: #0f172a;
            color: #ffffff;
            text-align: center;
            line-height: 40px;
            font-weight: bold;
            font-size: 14pt;
            border-radius: 6px;
        }
        .org-eyebrow {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            color: #047857;
            margin-bottom: 2px;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.2px;
            margin: 0;
        }
        .doc-subtitle {
            font-size: 8pt;
            color: #475569;
            margin-top: 2px;
        }
        .doc-meta-right {
            text-align: right;
            font-size: 7.5pt;
            color: #475569;
            width: 165px;
            white-space: nowrap;
            line-height: 1.5;
        }
        .doc-meta-right strong {
            color: #0f172a;
            display: block;
            font-size: 8pt;
        }

        /* SECTION HEADING */
        .section-title {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #0f172a;
            border-left: 3px solid #0f172a;
            padding-left: 7px;
            margin: 0 0 7px 0;
        }

        /* EMPLOYEE IDENTITY TABLE */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .meta-table td {
            border: 0.75px solid #cbd5e1;
            padding: 6px 9px;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .meta-label {
            width: 18%;
            background: #f8fafc;
            color: #475569;
            font-weight: bold;
            font-size: 7.5pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        .meta-value {
            width: 32%;
            color: #0f172a;
        }

        /* SUMMARY BAR */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .summary-table td {
            width: 25%;
            border: 0.75px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 9px;
            text-align: left;
        }
        .sum-label {
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            display: block;
        }
        .sum-val {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 1px;
            display: block;
        }

        /* CHRONOLOGICAL DOSSIER RECORD */
        .record-block {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 11px;
            page-break-inside: avoid;
        }
        .record-block th,
        .record-block td {
            border: 0.75px solid #cbd5e1;
            padding: 7px 10px;
            vertical-align: top;
            text-align: left;
        }
        .record-head td {
            background: #f1f5f9;
            border-top: 1.5px solid #0f172a;
            padding: 6px 10px;
            font-size: 8pt;
        }
        .rec-num {
            font-weight: bold;
            color: #0f172a;
        }
        .rec-date {
            font-weight: bold;
            color: #1e293b;
        }
        .rec-muted {
            color: #64748b;
        }
        .rec-status-monitoring {
            color: #b45309;
            font-weight: bold;
        }
        .rec-status-resolved {
            color: #475569;
            font-weight: bold;
        }
        .confirm-ok {
            color: #047857;
            font-weight: bold;
        }
        .confirm-wait {
            color: #be123c;
            font-weight: bold;
        }
        .confirm-archive {
            color: #475569;
            font-weight: bold;
        }
        .field-label {
            width: 132px;
            background: #fafafa;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #475569;
        }
        .field-value {
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.5;
        }
        .field-case {
            font-weight: bold;
            color: #0f172a;
        }

        /* EMPTY STATE */
        .empty-box {
            border: 0.75px solid #cbd5e1;
            background: #f8fafc;
            padding: 22px;
            text-align: center;
            color: #64748b;
            font-style: italic;
            font-size: 8.5pt;
        }

        /* SIGNATURE BLOCK */
        .sign-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .sign-wrap td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 8.5pt;
            color: #334155;
        }
        .sign-head-line {
            line-height: 1.45;
        }
        .sign-space {
            height: 50px;
        }
        .sign-name {
            font-weight: bold;
            color: #0f172a;
            text-decoration: underline;
        }
        .sign-role {
            font-size: 7.5pt;
            color: #64748b;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="page-footer">
        <table>
            <tr>
                <td style="text-align: left;">DOKUMEN INTERNAL HRD &bull; ARSIP PEMBINAAN PEGAWAI</td>
                <td style="text-align: right;">Dicetak {{ $printedWib->format('d/m/Y H:i') }} WIB</td>
            </tr>
        </table>
    </div>

    <div class="letterhead-wrap">
        <table class="letterhead">
            <tr>
                <td class="logo-cell">
                    @if($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Logo" class="logo-img" style="{{ $logoStyle }}">
                    @else
                        <div class="logo-monogram">{{ strtoupper(substr($appName, 0, 1)) }}</div>
                    @endif
                </td>
                <td>
                    <div class="org-eyebrow">{{ $appName }} &bull; Sumber Daya Manusia</div>
                    <div class="doc-title">DOKUMEN EVALUASI &amp; PEMBINAAN PEGAWAI</div>
                    <div class="doc-subtitle">Rekam Pembinaan Mandiri, Tindak Lanjut, dan Status Konfirmasi Pegawai</div>
                </td>
                <td class="doc-meta-right">
                    <strong>Dokumen Resmi Internal</strong>
                    Tanggal Cetak: {{ $printedWib->translatedFormat('d M Y') }}<br>
                    Pukul: {{ $printedWib->format('H:i') }} WIB
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">I. Identitas &amp; Ringkasan Pegawai</div>
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Pegawai</td>
            <td class="meta-value"><strong>{{ $employeeName }}</strong></td>
            <td class="meta-label">Unit Kerja</td>
            <td class="meta-value"><strong>{{ strtoupper($unit->name) }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">NIY</td>
            <td class="meta-value">{{ $employeeNiy ?: '-' }}</td>
            <td class="meta-label">Jabatan</td>
            <td class="meta-value">{{ $employeePosition ?: '-' }}</td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <span class="sum-label">Total Catatan</span>
                <span class="sum-val">{{ $totalNotes }}</span>
            </td>
            <td>
                <span class="sum-label">Dalam Pemantauan</span>
                <span class="sum-val" style="color: #b45309;">{{ $monitoringCount }}</span>
            </td>
            <td>
                <span class="sum-label">Pembinaan Selesai</span>
                <span class="sum-val" style="color: #047857;">{{ $resolvedCount }}</span>
            </td>
            <td>
                <span class="sum-label">Menunggu Konfirmasi</span>
                <span class="sum-val" style="color: {{ $waitingConfirmCount > 0 ? '#be123c' : '#0f172a' }};">{{ $waitingConfirmCount }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">II. Riwayat Catatan Pembinaan</div>

    @forelse($evaluations as $i => $ev)
        @php
            $recordNumber = $totalNotes - $i;
            $statusText = \App\Models\EmployeeEvaluation::STATUSES[$ev->status] ?? $ev->status;
        @endphp
        <table class="record-block">
            <tr class="record-head">
                <td colspan="2">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; padding: 0; text-align: left;">
                                <span class="rec-num">Catatan #{{ $recordNumber }}</span>
                                <span class="rec-muted">&nbsp;&bull;&nbsp;</span>
                                <span class="rec-date">{{ $ev->evaluation_date?->translatedFormat('d F Y') ?? '-' }}</span>
                                <span class="rec-muted">&nbsp;&bull;&nbsp;Oleh {{ $ev->creator->name ?? 'HRD' }}</span>
                            </td>
                            <td style="border: none; padding: 0; text-align: right;">
                                <span class="{{ $ev->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED ? 'rec-status-resolved' : 'rec-status-monitoring' }}">{{ $statusText }}</span>
                                <span class="rec-muted">&nbsp;|&nbsp;</span>
                                @if(!($ev->requires_acknowledgement ?? true))
                                    <span class="confirm-archive">Arsip (Tanpa Popup)</span>
                                @elseif($ev->acknowledged_at)
                                    <span class="confirm-ok">Terkonfirmasi ({{ $ev->acknowledged_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB)</span>
                                @else
                                    <span class="confirm-wait">Menunggu konfirmasi pegawai</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td class="field-label">Kasus / Permasalahan</td>
                <td class="field-value field-case">{!! nl2br(e($ev->case_title)) !!}</td>
            </tr>
            <tr>
                <td class="field-label">Hasil Pembinaan</td>
                <td class="field-value">{!! nl2br(e($ev->evaluation_result)) !!}</td>
            </tr>
            <tr>
                <td class="field-label">Tindak Lanjut</td>
                <td class="field-value">{!! nl2br(e($ev->follow_up)) !!}</td>
            </tr>
        </table>
    @empty
        <div class="empty-box">
            Belum ada catatan pembinaan mandiri untuk pegawai ini.
        </div>
    @endforelse

    <table class="sign-wrap">
        <tr>
            <td>
                <div class="sign-head-line">Mengetahui,</div>
                <div class="sign-head-line">Pegawai Terkait,</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $employeeName }}</div>
                <div class="sign-role">{{ $employeeNiy && $employeeNiy !== '-' ? 'NIY. ' . $employeeNiy : strtoupper($unit->name) }}</div>
            </td>
            <td>
                <div class="sign-head-line">{{ $printedWib->translatedFormat('d F Y') }}</div>
                <div class="sign-head-line">Bagian Sumber Daya Manusia (HRD),</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ auth()->user()->name ?? 'Tim HRD' }}</div>
                <div class="sign-role">{{ $appName }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
