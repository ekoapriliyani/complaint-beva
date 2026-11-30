<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Form Complain - {{ $complaint->complaint_number }}</title>
    <style>
        @page {
            margin: 15mm 15mm 15mm 15mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #111;
            line-height: 1.35;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        th,
        td {
            border: 1px solid #222;
            padding: 5px 6px;
            vertical-align: top;
        }

        th {
            background-color: #f0f2f5;
            font-weight: bold;
            text-align: left;
        }

        .no-border td {
            border: none;
            padding: 2px 4px;
        }

        .header-title {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.5px;
        }

        .company-name {
            font-size: 12px;
            font-weight: bold;
        }

        .section-bar {
            background-color: #1e293b;
            color: #fff;
            font-weight: bold;
            padding: 4px 6px;
            font-size: 10px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border: 1px solid #333;
            font-weight: bold;
            font-size: 9px;
            margin-right: 4px;
            margin-bottom: 2px;
        }

        .box-area {
            min-height: 40px;
            white-space: pre-line;
        }

        .sign-box {
            height: 55px;
        }
    </style>
</head>

<body>

    <!-- KOP DOKUMEN -->
    <table>
        <tr>
            <td style="width: 65%;">
                <div class="company-name">PT BEVANANDA MUSTIKA</div>
                <div style="font-size: 9px; color: #444;">Wiremesh, Gabion &amp; Steel Wire Manufacturing</div>
                <div class="header-title" style="margin-top: 8px;">FORM CUSTOMER COMPLAIN</div>
            </td>
            <td style="width: 35%; padding: 0;">
                <table class="no-border" style="margin: 0;">
                    <tr>
                        <td style="width: 38%;">No. Dokumen</td>
                        <td>: <strong>{{ $complaint->complaint_number }}</strong></td>
                    </tr>
                    <tr>
                        <td>Tanggal</td>
                        <td>: {{ $complaint->created_at->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td>Status</td>
                        <td>: <strong>{{ strtoupper($complaint->decision_status ?? 'PROSES') }}</strong></td>
                    </tr>
                    <tr>
                        <td>No. PO / SO</td>
                        <td>: {{ $complaint->po_number ?? '-' }} / {{ $complaint->so_number ?? '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- BAGIAN A: INFORMASI PELANGGAN & KELUHAN (SALES ADMIN) -->
    <div class="section-bar">BAGIAN A — DATA PELANGGAN &amp; URAIAN KELUHAN (SALES ADMIN)</div>
    <table>
        <tr>
            <th style="width: 22%;">Nama Customer</th>
            <td style="width: 28%;">{{ $complaint->customer_name }}</td>
            <th style="width: 22%;">Tanggal Terima Keluhan</th>
            <td style="width: 28%;">
                {{ optional($complaint->complaint_date)->format('d/m/Y') ?? $complaint->created_at->format('d/m/Y') }}
            </td>
        </tr>
        <tr>
            <th>Nama Project</th>
            <td>{{ $complaint->project_name ?? '-' }}</td>
            <th>No. PO / SO</th>
            <td>{{ $complaint->po_number ?? '-' }} / {{ $complaint->so_number ?? '-' }}</td>
        </tr>
        <tr>
            <th>Produk Terdampak</th>
            <td colspan="3" style="padding: 0;">
                <table style="margin: 0;">
                    <tr>
                        <th style="width: 8%; border-top: none; border-left: none;" class="text-center">No</th>
                        <th style="width: 62%; border-top: none;">Tipe / Spesifikasi Produk</th>
                        <th style="width: 15%; border-top: none;" class="text-right">Qty</th>
                        <th style="width: 15%; border-top: none; border-right: none;" class="text-center">Satuan</th>
                    </tr>
                    @forelse($complaint->items as $idx => $item)
                        <tr>
                            <td style="border-left: none;" class="text-center">{{ $idx + 1 }}</td>
                            <td>{{ $item->product_type }}</td>
                            <td class="text-right">{{ number_format($item->qty, 0, ',', '.') }}</td>
                            <td style="border-right: none;" class="text-center">{{ strtoupper($item->unit) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center" style="border-left: none; border-right: none;">-</td>
                        </tr>
                    @endforelse
                </table>
            </td>
        </tr>
        <tr>
            <th>Uraian Keluhan</th>
            <td colspan="3">
                <div class="box-area">{{ $complaint->customer_complaint_desc ?? '-' }}</div>
            </td>
        </tr>
        <tr>
            <th>Hal yang Diminta</th>
            <td colspan="3">
                <div class="box-area">{{ $complaint->customer_request ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <!-- BAGIAN B & C: KLASIFIKASI & INVESTIGASI QC / PPIC -->
    <div class="section-bar">BAGIAN B &amp; C — KLASIFIKASI &amp; ANALISA AKAR MASALAH (QC &amp; PPIC)</div>
    <table>
        <tr>
            <th style="width: 22%;">Kategori Keluhan</th>
            <td style="width: 28%;">
                @forelse($complaint->categories as $cat)
                    <span class="badge">[v] {{ $cat->name }}</span>
                @empty
                    -
                @endforelse
            </td>
            <th style="width: 22%;">Faktor Problem (4M)</th>
            <td style="width: 28%;">
                @forelse($complaint->problemFactors as $prob)
                    <span class="badge">[v] {{ $prob->name }}</span>
                @empty
                    -
                @endforelse
            </td>
        </tr>
        @if ($complaint->decision_status === 'ditolak')
            <tr>
                <th>Alasan Penolakan</th>
                <td colspan="3">
                    <div class="box-area">{{ $complaint->rejection_reason }}</div>
                </td>
            </tr>
        @else
            <tr>
                <th>Fakta / Root Cause</th>
                <td colspan="3">
                    <div class="box-area">{{ $complaint->root_cause_fact ?? '-' }}</div>
                </td>
            </tr>
            <tr>
                <th>Kesimpulan</th>
                <td colspan="3">
                    <div class="box-area">{{ $complaint->conclusion ?? '-' }}</div>
                </td>
            </tr>
        @endif
    </table>

    <!-- BAGIAN D & E: TINDAKAN KOREKSI & PENCEGAHAN -->
    <div class="section-bar">BAGIAN D &amp; E — RENCANA TINDAKAN KOREKSI &amp; PENCEGAHAN</div>
    <table>
        <tr>
            <th style="width: 22%;">Action Plan (Koreksi)</th>
            <td colspan="3">
                <div class="box-area">{{ $complaint->action_plan ?? '-' }}</div>
            </td>
        </tr>
        <tr>
            <th>Improvement (Pencegahan)</th>
            <td colspan="3">
                <div class="box-area">{{ $complaint->improvement_plan ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <!-- BAGIAN F: VERIFIKASI FINANCE -->
    <div class="section-bar">BAGIAN F — VERIFIKASI ADMINISTRASI &amp; PEMBAYARAN (FINANCE)</div>
    <table>
        <tr>
            <th style="width: 22%;">No. Invoice</th>
            <td style="width: 28%;">{{ $complaint->invoice_number ?? '-' }}</td>
            <th style="width: 22%;">Tanggal Pembayaran</th>
            <td style="width: 28%;">
                {{ $complaint->payment_date ? \Carbon\Carbon::parse($complaint->payment_date)->format('d/m/Y') : '-' }}
            </td>
        </tr>
        <tr>
            <th>Nilai Pembayaran</th>
            <td>{{ $complaint->payment_amount ? 'Rp ' . number_format($complaint->payment_amount, 0, ',', '.') : '-' }}
            </td>
            <th>Est. Biaya Penyelesaian</th>
            <td>{{ isset($complaint->resolution_cost) ? 'Rp ' . number_format($complaint->resolution_cost, 0, ',', '.') : '-' }}
            </td>
        </tr>
        <tr>
            <th>Catatan Finance</th>
            <td colspan="3">{{ $complaint->finance_notes ?? '-' }}</td>
        </tr>
    </table>

    <!-- OTORISASI / APPROVAL FORM COMPLAIN -->
    <div class="section-bar">OTORISASI &amp; PERSETUJUAN FORM COMPLAIN</div>
    @php
        $formApprovals = $complaint->approvals->where('document_type', 'form_complain');
    @endphp
    <table>
        <tr>
            <th class="text-center">Dibuat Oleh (Sales Admin)</th>
            <th class="text-center">Diinvestigasi (QC / PPIC)</th>
            @foreach ($formApprovals as $app)
                <th class="text-center">{{ $app->role_label ?? strtoupper($app->department ?? 'APPROVER') }}</th>
            @endforeach
        </tr>
        <tr>
            <td class="text-center">
                <div class="sign-box"><br><em>Signed Electronically</em></div>
                <strong>{{ $complaint->creator->name ?? '-' }}</strong><br>
                <span style="font-size: 8px;">{{ $complaint->created_at->format('d/m/Y H:i') }}</span>
            </td>
            <td class="text-center">
                <div class="sign-box"><br><em>{{ $complaint->investigator ? 'Signed Electronically' : 'Pending' }}</em>
                </div>
                <strong>{{ $complaint->investigator->name ?? '-' }}</strong><br>
                <span style="font-size: 8px;">QC / PPIC</span>
            </td>
            @foreach ($formApprovals as $app)
                <td class="text-center">
                    <div class="sign-box">
                        <br>
                        @if ($app->status === 'approved')
                            <strong>APPROVED</strong><br>
                            <span style="font-size: 8px;">{{ optional($app->approved_at)->format('d/m/Y H:i') }}</span>
                        @else
                            <em>{{ strtoupper($app->status) }}</em>
                        @endif
                    </div>
                    <strong>{{ $app->user->name ?? '-' }}</strong>
                </td>
            @endforeach
        </tr>
    </table>
</body>

</html>
