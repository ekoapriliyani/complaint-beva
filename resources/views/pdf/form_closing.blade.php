<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Form Closing Complain - {{ $complaint->complaint_number }}</title>
    <style>
        @page {
            /* Margin bawah (32mm) memberi ruang aman agar kotak tanda tangan tidak menabrak footer */
            margin: 15mm 18mm 32mm 18mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
            color: #000000;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        /* Header Logo & Judul */
        .header-logo {
            text-align: center;
            margin-bottom: 4px;
        }

        .header-logo img {
            height: 88px;
            width: auto;
        }

        .doc-title {
            text-align: center;
            font-family: "Times New Roman", Times, serif;
            font-size: 18pt;
            font-weight: bold;
            color: #000000;
            letter-spacing: 0.5px;
            margin: 2px 0 8px 0;
            text-transform: uppercase;
        }

        .doc-number {
            text-align: right;
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            color: #000000;
            margin-bottom: 10px;
            padding-right: 12px;
        }

        /* Tabel Metadata Atas dengan Border Tegas */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            table-layout: fixed;
        }

        .meta-table td {
            border: 1.3px solid #000000;
            padding: 4px 8px;
            vertical-align: middle;
        }

        .meta-label {
            white-space: nowrap;
        }

        /* Kotak Utama Konten (A, B, Pernyataan & TTD) */
        .main-box {
            border: 1.5px solid #000000;
            padding: 14px 16px 0 16px;
        }

        .section-title {
            font-weight: bold;
            font-size: 11pt;
            margin-bottom: 8px;
        }

        /* Bagian A: Penyelesaian */
        .resolution-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .resolution-table td {
            vertical-align: middle;
            padding: 3px 0;
        }

        .checkbox-box {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 1.2px solid #000000;
            text-align: center;
            line-height: 13px;
            font-size: 9.5pt;
            font-weight: bold;
            margin-right: 8px;
            vertical-align: middle;
        }

        .total-cost-box {
            font-size: 11pt;
            text-align: left;
            padding-left: 20px;
        }

        /* Bagian B: Improvement */
        .improvement-content {
            min-height: 150px;
            padding-left: 16px;
            margin-bottom: 20px;
            white-space: pre-line;
            font-size: 10.5pt;
        }

        /* Kalimat Penutup Case */
        .closing-statement {
            margin: 16px 0 20px 0;
            font-size: 10.5pt;
            line-height: 1.5;
        }

        /* Kota & Tanggal (Rata Kiri di atas tabel TTD) */
        .closing-date-row {
            text-align: left;
            margin-bottom: 6px;
            font-size: 10.5pt;
        }

        /* Tabel Tanda Tangan (Full melebar ke tepi kotak utama) */
        .signature-table {
            width: calc(100% + 32px);
            margin-left: -16px;
            margin-right: -16px;
            border-collapse: collapse;
            font-size: 10pt;
            text-align: center;
            page-break-inside: avoid;
        }

        .signature-table>tbody>tr>th,
        .signature-table>tbody>tr>td,
        .signature-table>thead>tr>th {
            border-top: 1.5px solid #000000;
            border-right: 1.5px solid #000000;
            padding: 4px 8px;
        }

        .signature-table>tbody>tr>th:last-child,
        .signature-table>tbody>tr>td:last-child,
        .signature-table>thead>tr>th:last-child {
            border-right: none;
        }

        .signature-space {
            height: 78px;
            vertical-align: bottom;
            padding-bottom: 6px !important;
        }

        .signature-role {
            font-weight: normal;
            background-color: #ffffff;
            padding: 4px 10px !important;
        }

        /* Tabel dalam tanpa garis untuk kolom tengah (Sales & Operation) */
        .inner-sig-table {
            width: 100%;
            border-collapse: collapse;
        }

        .inner-sig-table td {
            border: none !important;
            padding: 0;
            vertical-align: bottom;
        }

        /* Gambar Tanda Tangan PNG */
        .signature-img {
            display: block;
            height: 38px;
            width: auto;
            max-width: 105px;
            object-fit: contain;
            margin: 0 auto 2px auto;
        }

        .signature-img-left {
            display: block;
            height: 38px;
            width: auto;
            max-width: 100px;
            object-fit: contain;
            margin: 0 auto 2px 0;
        }

        .signature-img-right {
            display: block;
            height: 38px;
            width: auto;
            max-width: 100px;
            object-fit: contain;
            margin: 0 0 2px auto;
        }

        .approved-badge {
            font-size: 7pt;
            color: #166534;
            font-weight: bold;
            display: block;
            margin-bottom: 1px;
        }

        .approver-name {
            font-size: 8.5pt;
            font-weight: bold;
            text-decoration: underline;
            display: block;
        }

        /* Footer Gambar: Mentok Kiri, Kanan, dan Bawah */
        .footer-image {
            position: fixed;
            bottom: -32mm;
            left: -18mm;
            right: -18mm;
            margin: 0;
            padding: 0;
        }

        .footer-image img {
            width: 100%;
            height: auto;
            display: block;
        }
    </style>
</head>

<body>
    @php
        $closingApprovals = $complaint->approvals->where('document_type', 'form_closing');
        $getApproval = function ($keyword) use ($closingApprovals) {
            return $closingApprovals->first(function ($item) use ($keyword) {
                return stripos($item->role_label, $keyword) !== false;
            });
        };

        // Helper untuk mengambil path lokal file TTD PNG jika tersedia
        $getSigPath = function ($user) {
            if (!$user || empty($user->signature_path)) {
                return null;
            }
            $fullPath = storage_path('app/public/' . $user->signature_path);
            return file_exists($fullPath) ? $fullPath : null;
        };

        $appQc = $getApproval('Quality Control');
        $appSales = $getApproval('Sales');
        $appOps = $getApproval('Operation');
        $appFin = $getApproval('Keuangan') ?? $getApproval('Finance');

        \Carbon\Carbon::setLocale('id');
        $formattedClosingDate = $complaint->closing_date
            ? \Carbon\Carbon::parse($complaint->closing_date)->translatedFormat('d F Y')
            : now()->translatedFormat('d F Y');
    @endphp

    <!-- 1. LOGO & JUDUL DOKUMEN -->
    <div class="header-logo">
        @if (file_exists(public_path('images/logo-beva.png')))
            <img src="{{ public_path('images/logo-beva.png') }}" alt="Logo Bevananda">
        @else
            <strong style="font-size: 22pt; color: #000000;">BEVANANDA</strong>
        @endif
    </div>

    <div class="doc-title">FORM CLOSING COMPLAIN</div>
    <div class="doc-number">No : {{ $complaint->complaint_number }}</div>

    <!-- 2. INFORMASI REFERENSI DOKUMEN -->
    <table class="meta-table">
        <tr>
            <td class="meta-label" style="width: 26%;">Form Customer Complain</td>
            <td style="width: 28%;">: {{ $complaint->complaint_number }}</td>
            <td class="meta-label" style="width: 15%;">No. PO</td>
            <td style="width: 31%;">: {{ $complaint->po_number ?? '' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Customer</td>
            <td>: {{ $complaint->customer_name }}</td>
            <td class="meta-label">No. SO</td>
            <td>: {{ $complaint->so_number ?? '' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Project</td>
            <td>: {{ $complaint->project_name ?? '' }}</td>
            <td class="meta-label">No Invoice</td>
            <td>: {{ $complaint->invoice_number ?? '' }}</td>
        </tr>
    </table>

    <!-- 3. KOTAK UTAMA ISI FORM CLOSING -->
    <div class="main-box">
        <!-- Bagian A: Penyelesaian -->
        <div class="section-title">A. Penyelesaian :</div>
        <table class="resolution-table">
            <tr>
                <td style="width: 55%; padding-left: 16px;">
                    <span class="checkbox-box">{!! $complaint->resolution_type === 'tidak_ada' ? 'V' : '&nbsp;' !!}</span>
                    Tidak ada
                </td>
                <td style="width: 45%;"></td>
            </tr>
            <tr>
                <td style="padding-left: 16px;">
                    <span class="checkbox-box">{!! $complaint->resolution_type === 'ganti_produk' ? 'V' : '&nbsp;' !!}</span>
                    Ganti Produk / Tukar
                </td>
                <td class="total-cost-box">
                    Total: Rp. {{ number_format($complaint->resolution_cost ?? 0, 0, ',', '.') }}
                </td>
            </tr>
            <tr>
                <td style="padding-left: 16px;">
                    <span class="checkbox-box">{!! $complaint->resolution_type === 'repair' ? 'V' : '&nbsp;' !!}</span>
                    Repair
                </td>
                <td></td>
            </tr>
        </table>

        <!-- Bagian B: Improvement -->
        <div class="section-title">B. Improvement :</div>
        <div class="improvement-content">{{ $complaint->improvement_plan ?? '-' }}</div>

        <!-- Kalimat Penutup -->
        <div class="closing-statement">
            Dengan ini case atas complain No. <strong>{{ $complaint->complaint_number }}</strong>
            <strong>DITUTUP</strong>, agar menjadi perbaikan kedepan.
        </div>

        <!-- Tempat & Tanggal Closing (Rata Kiri) -->
        <div class="closing-date-row">
            {{ $complaint->closing_city ?? 'Jakarta' }}, {{ $formattedClosingDate }}
        </div>

        <!-- Tabel Otorisasi Tanda Tangan -->
        <table class="signature-table">
            <thead>
                <tr>
                    <th style="width: 28%; font-weight: normal;">Diperiksa oleh,</th>
                    <th style="width: 46%; font-weight: normal;">Disetujui oleh,</th>
                    <th style="width: 26%; font-weight: normal;">Diketahui oleh,</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <!-- Kolom 1: Quality Control -->
                    <td class="signature-space">
                        @if ($appQc && $appQc->status === 'approved')
                            @if ($sig = $getSigPath($appQc->user))
                                <img src="{{ $sig }}" alt="TTD QC" class="signature-img">
                            @endif
                            <span class="approved-badge">APPROVED ({{ $appQc->approved_at?->format('d/m/Y') }})</span>
                            <span class="approver-name">{{ $appQc->user?->name }}</span>
                        @endif
                    </td>

                    <!-- Kolom 2: Direktur Sales & Direktur Operation (1 kotak tanpa sekat vertikal) -->
                    <td class="signature-space">
                        <table class="inner-sig-table">
                            <tr>
                                <td style="width: 50%; text-align: left; padding-left: 6px;">
                                    @if ($appSales && $appSales->status === 'approved')
                                        @if ($sig = $getSigPath($appSales->user))
                                            <img src="{{ $sig }}" alt="TTD Dir. Sales"
                                                class="signature-img-left">
                                        @endif
                                        <span class="approved-badge">APPROVED
                                            ({{ $appSales->approved_at?->format('d/m/Y') }})</span>
                                        <span class="approver-name">{{ $appSales->user?->name }}</span>
                                    @endif
                                </td>
                                <td style="width: 50%; text-align: right; padding-right: 6px;">
                                    @if ($appOps && $appOps->status === 'approved')
                                        @if ($sig = $getSigPath($appOps->user))
                                            <img src="{{ $sig }}" alt="TTD Dir. Operation"
                                                class="signature-img-right">
                                        @endif
                                        <span class="approved-badge">APPROVED
                                            ({{ $appOps->approved_at?->format('d/m/Y') }})</span>
                                        <span class="approver-name">{{ $appOps->user?->name }}</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>

                    <!-- Kolom 3: Direktur Keuangan -->
                    <td class="signature-space">
                        @if ($appFin && $appFin->status === 'approved')
                            @if ($sig = $getSigPath($appFin->user))
                                <img src="{{ $sig }}" alt="TTD Dir. Keuangan" class="signature-img">
                            @endif
                            <span class="approved-badge">APPROVED ({{ $appFin->approved_at?->format('d/m/Y') }})</span>
                            <span class="approver-name">{{ $appFin->user?->name }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="signature-role">Quality Control</td>
                    <td class="signature-role">
                        <table class="inner-sig-table">
                            <tr>
                                <td style="width: 50%; text-align: left; padding-left: 4px;">Direktur Sales</td>
                                <td style="width: 50%; text-align: right; padding-right: 4px;">Operation Plant Head</td>
                            </tr>
                        </table>
                    </td>
                    <td class="signature-role">Direktur Keuangan</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 4. FOOTER GAMBAR -->
    @if (file_exists(public_path('images/footer.png')))
        <div class="footer-image">
            <img src="{{ public_path('images/footer.png') }}" alt="Footer Bevananda">
        </div>
    @endif
</body>

</html>
