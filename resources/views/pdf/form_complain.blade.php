<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Form Customer Complain - {{ $complaint->complaint_number }}</title>
    <style>
        @page {
            /* Margin bawah (32mm) memberi ruang aman agar kotak tanda tangan tidak menabrak footer */
            margin: 12mm 18mm 32mm 18mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #000000;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        /* Header Logo & Judul */
        .header-logo {
            text-align: center;
            margin-bottom: 2px;
        }

        .header-logo img {
            height: 76px;
            width: auto;
        }

        .doc-title {
            text-align: center;
            font-family: "Times New Roman", Times, serif;
            font-size: 17pt;
            font-weight: bold;
            color: #000000;
            letter-spacing: 0.5px;
            margin: 2px 0 6px 0;
            text-transform: uppercase;
        }

        .doc-number {
            text-align: right;
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            color: #000000;
            margin-bottom: 8px;
            padding-right: 12px;
        }

        /* Tabel Metadata Atas dengan Border Tegas */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-family: "Times New Roman", Times, serif;
            font-size: 10.5pt;
            table-layout: fixed;
        }

        .meta-table td {
            border: 1.3px solid #000000;
            padding: 3.5px 8px;
            vertical-align: middle;
        }

        .meta-label {
            white-space: nowrap;
        }

        /* Tabel Daftar Produk (Terletak sebelum Point A) */
        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9.5pt;
        }

        .product-table th,
        .product-table td {
            border: 1.3px solid #000000;
            padding: 4px 8px;
            vertical-align: middle;
        }

        .product-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }

        /* Kotak Utama Konten (A - F & TTD) */
        .main-box {
            border: 1.5px solid #000000;
            padding: 10px 16px 0 16px;
        }

        .section-block {
            margin-bottom: 9px;
            page-break-inside: avoid;
        }

        .section-title {
            font-weight: bold;
            font-size: 10pt;
            margin-bottom: 3px;
        }

        .section-content {
            padding-left: 16px;
            min-height: 26px;
            white-space: pre-line;
            font-size: 9.5pt;
        }

        .sub-section {
            padding-left: 16px;
            margin-top: 5px;
        }

        .sub-title {
            font-weight: bold;
            font-size: 9.5pt;
            margin-bottom: 2px;
        }

        .sub-content {
            padding-left: 12px;
            min-height: 20px;
            white-space: pre-line;
            font-size: 9.5pt;
        }

        /* Checkbox Standar Huruf V */
        .checkbox-box {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1.2px solid #000000;
            text-align: center;
            line-height: 12px;
            font-size: 9pt;
            font-weight: bold;
            margin-right: 6px;
            vertical-align: middle;
        }

        .finance-row {
            padding-left: 16px;
            font-size: 9.5pt;
            margin-bottom: 3px;
        }

        /* Kota & Tanggal (Rata Kiri di atas tabel TTD) */
        .closing-date-row {
            text-align: left;
            margin-top: 10px;
            margin-bottom: 5px;
            font-size: 10pt;
        }

        /* Tabel Tanda Tangan (Full melebar ke tepi kotak utama) */
        .signature-table {
            width: calc(100% + 32px);
            margin-left: -16px;
            margin-right: -16px;
            border-collapse: collapse;
            font-size: 9pt;
            text-align: center;
            page-break-inside: avoid;
        }

        .signature-table>tbody>tr>th,
        .signature-table>tbody>tr>td,
        .signature-table>thead>tr>th {
            border-top: 1.5px solid #000000;
            border-right: 1.5px solid #000000;
            padding: 4px 6px;
        }

        .signature-table>tbody>tr>th:last-child,
        .signature-table>tbody>tr>td:last-child,
        .signature-table>thead>tr>th:last-child {
            border-right: none;
        }

        .signature-space {
            height: 74px;
            vertical-align: bottom;
            padding-bottom: 5px !important;
        }

        .signature-role {
            font-weight: normal;
            background-color: #ffffff;
            padding: 4px 6px !important;
            font-size: 8.8pt;
        }

        /* Tabel dalam tanpa garis untuk kolom gabungan (QC & Gudang, Sales & Operation) */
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
            height: 36px;
            width: auto;
            max-width: 95px;
            object-fit: contain;
            margin: 0 auto 2px auto;
        }

        .signature-img-left {
            display: block;
            height: 36px;
            width: auto;
            max-width: 90px;
            object-fit: contain;
            margin: 0 auto 2px 0;
        }

        .signature-img-right {
            display: block;
            height: 36px;
            width: auto;
            max-width: 90px;
            object-fit: contain;
            margin: 0 0 2px auto;
        }

        .approved-badge {
            font-size: 6.5pt;
            color: #166534;
            font-weight: bold;
            display: block;
            margin-bottom: 1px;
        }

        .approver-name {
            font-size: 8pt;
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
        $complainApprovals = $complaint->approvals->filter(function ($item) {
            return in_array(
                strtolower((string) $item->document_type),
                ['', 'form_complain', 'form_complaint', 'complain', 'complaint'],
                true,
            );
        });

        if ($complainApprovals->isEmpty()) {
            $complainApprovals = $complaint->approvals;
        }

        $getApproval = function (array $keywords, array $excludes = []) use ($complainApprovals) {
            return $complainApprovals->first(function ($item) use ($keywords, $excludes) {
                $label = (string) $item->role_label;

                foreach ($excludes as $exclude) {
                    if (stripos($label, $exclude) !== false) {
                        return false;
                    }
                }

                foreach ($keywords as $keyword) {
                    if (stripos($label, $keyword) !== false) {
                        return true;
                    }
                }

                return false;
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

        $appSalesAdmin = $getApproval(['Sales Admin']);
        $appQc = $getApproval(['Quality Control', 'QC']);
        $appGudang = $getApproval(['Gudang', 'Warehouse']);
        $appDirSales = $getApproval(['Direktur Sales', 'Sales'], ['Sales Admin']);
        $appDirOps = $getApproval(['Direktur Operation', 'Operation Plant Head', 'Operation', 'Operasional']);
        $appDirFin = $getApproval(['Direktur Keuangan', 'Keuangan', 'Finance']);

        // Ambil daftar item produk (mendukung relasi items atau products)
        $productItems = $complaint->items ?? ($complaint->products ?? collect());

        \Carbon\Carbon::setLocale('id');
        $formattedDate = $complaint->complaint_date
            ? \Carbon\Carbon::parse($complaint->complaint_date)->translatedFormat('d F Y')
            : $complaint->created_at?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');
    @endphp

    <!-- 1. LOGO & JUDUL DOKUMEN -->
    <div class="header-logo">
        @if (file_exists(public_path('images/logo-beva.png')))
            <img src="{{ public_path('images/logo-beva.png') }}" alt="Logo Bevananda">
        @else
            <strong style="font-size: 22pt; color: #000000;">BEVANANDA</strong>
        @endif
    </div>

    <div class="doc-title">FORM CUSTOMER COMPLAIN</div>
    <div class="doc-number">No : {{ $complaint->complaint_number }}</div>

    <!-- 2. INFORMASI REFERENSI DOKUMEN (Tanpa Jenis Produk & No. Surat Jalan) -->
    <table class="meta-table">
        <tr>
            <td class="meta-label" style="width: 24%;">Nama Customer</td>
            <td style="width: 32%;">: {{ $complaint->customer_name }}</td>
            <td class="meta-label" style="width: 14%;">No. PO</td>
            <td style="width: 30%;">: {{ $complaint->po_number ?? '' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Project</td>
            <td>: {{ $complaint->project_name ?? '' }}</td>
            <td class="meta-label">No. SO</td>
            <td>: {{ $complaint->so_number ?? '' }}</td>
        </tr>
    </table>

    <!-- 3. TABEL DAFTAR PRODUK (Terletak Sebelum Point A) -->
    <table class="product-table">
        <thead>
            <tr>
                <th style="width: 8%;">No</th>
                <th style="width: 72%; text-align: left;">Nama Produk</th>
                <th style="width: 20%;">Qty</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($productItems as $index => $item)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td>{{ $item->product_type ?? ($item->product_name ?? ($item->name ?? '-')) }}</td>
                    <td style="text-align: center;">
                        {{ $item->qty ?? ($item->quantity ?? '-') }} {{ $item->unit ?? '' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #555555;">- Tidak ada data produk -</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 4. KOTAK UTAMA ISI FORM COMPLAIN (POINT A - F) -->
    <div class="main-box">
        <!-- Point A: Keluhan Customer -->
        <div class="section-block">
            <div class="section-title">A. Keluhan Customer :</div>
            <div class="section-content">{{ $complaint->customer_complaint_desc ?? '-' }}</div>

            <div class="sub-section">
                <div class="sub-title">Hal yang diminta customer :</div>
                <div class="sub-content">{{ $complaint->customer_request ?? '-' }}</div>
            </div>
        </div>

        <!-- Point B: Fakta (Root Cause) -->
        <div class="section-block">
            <div class="section-title">B. Fakta (Root Cause) :</div>
            <div class="section-content">{{ $complaint->root_cause_fact ?? '-' }}</div>
        </div>

        <!-- Point C: Kesimpulan -->
        <div class="section-block">
            <div class="section-title">C. Kesimpulan :</div>
            <div class="section-content">{{ $complaint->conclusion ?? '-' }}</div>
        </div>

        <!-- Point D: Action Plan -->
        <div class="section-block">
            <div class="section-title">D. Action Plan :</div>
            <div class="section-content">{{ $complaint->action_plan ?? '-' }}</div>
        </div>

        <!-- Point E: Improvement -->
        <div class="section-block">
            <div class="section-title">E. Improvement :</div>
            <div class="section-content">{{ $complaint->improvement_plan ?? ($complaint->improvement ?? '-') }}</div>
        </div>

        <!-- Point F: Financial Check -->
        <div class="section-block" style="margin-bottom: 6px;">
            <div class="section-title">F. Financial Check :</div>
            <table style="width: 100%; border-collapse: collapse; margin-left: 16px; font-size: 9.5pt;">
                <tr>
                    <td style="width: 24%; padding: 2px 0; vertical-align: top;">No. Invoice</td>
                    <td style="width: 76%; padding: 2px 0; vertical-align: top;">:
                        {{ $complaint->invoice_number ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; vertical-align: top;">Nilai Pembayaran</td>
                    <td style="padding: 2px 0; vertical-align: top;">:
                        @if (isset($complaint->payment_amount) || isset($complaint->resolution_cost))
                            Rp.
                            {{ number_format($complaint->payment_amount ?? ($complaint->resolution_cost ?? 0), 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; vertical-align: top;">Tanggal Pembayaran</td>
                    <td style="padding: 2px 0; vertical-align: top;">:
                        {{ !empty($complaint->payment_date) ? \Carbon\Carbon::parse($complaint->payment_date)->translatedFormat('d F Y') : '-' }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; vertical-align: top;">Keterangan Lainnya</td>
                    <td style="padding: 2px 0; vertical-align: top;">: <span
                            style="white-space: pre-line;">{{ filled($complaint->finance_notes) ? trim($complaint->finance_notes) : '-' }}</span>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Tempat & Tanggal (Rata Kiri di atas tabel TTD) -->
        <div class="closing-date-row">
            {{ $complaint->closing_city ?? 'Jakarta' }}, {{ $formattedDate }}
        </div>

        <!-- Tabel Otorisasi Tanda Tangan (4 Kolom Sesuai Gambar) -->
        <table class="signature-table">
            <thead>
                <tr>
                    <th style="width: 17%; font-weight: normal;">Dibuat oleh,</th>
                    <th style="width: 27%; font-weight: normal;">Diperiksa oleh,</th>
                    <th style="width: 36%; font-weight: normal;">Disetujui oleh,</th>
                    <th style="width: 20%; font-weight: normal;">Diketahui oleh,</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <!-- Kolom 1: Sales Admin (Otomatis dari User Pembuat Data) -->
                    <td class="signature-space">
                        @php
                            $pembuat = $complaint->user ?? $complaint->creator;
                        @endphp

                        @if ($pembuat)
                            @if ($sig = $getSigPath($pembuat))
                                <img src="{{ $sig }}" alt="TTD {{ $pembuat->name }}" class="signature-img">
                            @endif
                            <span class="approved-badge">
                                ({{ $complaint->created_at?->format('d/m/Y') }})</span>
                            <span class="approver-name">{{ $pembuat->name }}</span>
                        @endif
                    </td>

                    <!-- Kolom 2: Quality Control & Gudang -->
                    <td class="signature-space">
                        <table class="inner-sig-table">
                            <tr>
                                <td style="width: 55%; text-align: left; padding-left: 4px;">
                                    @if ($appQc && $appQc->status === 'approved')
                                        @if ($sig = $getSigPath($appQc->user))
                                            <img src="{{ $sig }}" alt="TTD QC" class="signature-img-left">
                                        @endif
                                        <span class="approved-badge">
                                            ({{ $appQc->approved_at?->format('d/m/Y') }})</span>
                                        <span class="approver-name">{{ $appQc->user?->name }}</span>
                                    @endif
                                </td>
                                <td style="width: 45%; text-align: right; padding-right: 4px;">
                                    @if ($appGudang && $appGudang->status === 'approved')
                                        @if ($sig = $getSigPath($appGudang->user))
                                            <img src="{{ $sig }}" alt="TTD Gudang"
                                                class="signature-img-right">
                                        @endif
                                        <span class="approved-badge">
                                            ({{ $appGudang->approved_at?->format('d/m/Y') }})</span>
                                        <span class="approver-name">{{ $appGudang->user?->name }}</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>

                    <!-- Kolom 3: Direktur Sales & Direktur Operation -->
                    <td class="signature-space">
                        <table class="inner-sig-table">
                            <tr>
                                <td style="width: 50%; text-align: left; padding-left: 4px;">
                                    @if ($appDirSales && $appDirSales->status === 'approved')
                                        @if ($sig = $getSigPath($appDirSales->user))
                                            <img src="{{ $sig }}" alt="TTD Dir. Sales"
                                                class="signature-img-left">
                                        @endif
                                        <span class="approved-badge">
                                            ({{ $appDirSales->approved_at?->format('d/m/Y') }})</span>
                                        <span class="approver-name">{{ $appDirSales->user?->name }}</span>
                                    @endif
                                </td>
                                <td style="width: 50%; text-align: right; padding-right: 4px;">
                                    @if ($appDirOps && $appDirOps->status === 'approved')
                                        @if ($sig = $getSigPath($appDirOps->user))
                                            <img src="{{ $sig }}" alt="TTD Dir. Operation"
                                                class="signature-img-right">
                                        @endif
                                        <span class="approved-badge">
                                            ({{ $appDirOps->approved_at?->format('d/m/Y') }})</span>
                                        <span class="approver-name">{{ $appDirOps->user?->name }}</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>

                    <!-- Kolom 4: Direktur Keuangan -->
                    <td class="signature-space">
                        @if ($appDirFin && $appDirFin->status === 'approved')
                            @if ($sig = $getSigPath($appDirFin->user))
                                <img src="{{ $sig }}" alt="TTD Dir. Keuangan" class="signature-img">
                            @endif
                            <span class="approved-badge">
                                ({{ $appDirFin->approved_at?->format('d/m/Y') }})</span>
                            <span class="approver-name">{{ $appDirFin->user?->name }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="signature-role">Sales Admin</td>
                    <td class="signature-role">
                        <table class="inner-sig-table">
                            <tr>
                                <td style="width: 55%; text-align: left; padding-left: 2px;">Quality Control</td>
                                <td style="width: 45%; text-align: right; padding-right: 2px;">Gudang</td>
                            </tr>
                        </table>
                    </td>
                    <td class="signature-role">
                        <table class="inner-sig-table">
                            <tr>
                                <td style="width: 50%; text-align: left; padding-left: 2px;">Direktur Sales</td>
                                <td style="width: 50%; text-align: right; padding-right: 2px;">Operation Plant Head
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td class="signature-role">Direktur Keuangan</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 5. FOOTER GAMBAR -->
    @if (file_exists(public_path('images/footer.png')))
        <div class="footer-image">
            <img src="{{ public_path('images/footer.png') }}" alt="Footer Bevananda">
        </div>
    @endif
</body>

</html>
