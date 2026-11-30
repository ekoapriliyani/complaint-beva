<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Form Closing Complain - {{ $complaint->document_number }}</title>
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
            background-color: #0f766e;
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

        .box-area {
            min-height: 45px;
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
                <div class="header-title" style="margin-top: 8px;">FORM CLOSING CUSTOMER COMPLAIN</div>
            </td>
            <td style="width: 35%; padding: 0;">
                <table class="no-border" style="margin: 0;">
                    <tr>
                        <td style="width: 40%;">No. Complain</td>
                        <td>: <strong>{{ $complaint->document_number }}</strong></td>
                    </tr>
                    <tr>
                        <td>Tgl. Complain</td>
                        <td>: {{ $complaint->created_at->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td>Tgl. Closing</td>
                        <td>:
                            {{ $complaint->closed_at ? \Carbon\Carbon::parse($complaint->closed_at)->format('d/m/Y') : now()->format('d/m/Y') }}
                        </td>
                    </tr>
                    <tr>
                        <td>Status Akhir</td>
                        <td>: <strong>{{ strtoupper($complaint->workflow_status) }}</strong></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- RINGKASAN KELUHAN & PENYELESAIAN -->
    <div class="section-bar">1. RINGKASAN KELUHAN &amp; HASIL PENYELESAIAN</div>
    <table>
        <tr>
            <th style="width: 22%;">Nama Customer</th>
            <td style="width: 28%;">{{ $complaint->customer_name }}</td>
            <th style="width: 22%;">No. PO / SO</th>
            <td style="width: 28%;">{{ $complaint->po_number ?? '-' }} / {{ $complaint->so_number ?? '-' }}</td>
        </tr>
        <tr>
            <th>Uraian Keluhan</th>
            <td colspan="3">{{ $complaint->complaint_description }}</td>
        </tr>
        <tr>
            <th>Tindakan Penyelesaian</th>
            <td colspan="3">
                <div class="box-area">{{ $complaint->action_plan ?? '-' }}</div>
            </td>
        </tr>
        <tr>
            <th>Tindakan Pencegahan</th>
            <td colspan="3">
                <div class="box-area">{{ $complaint->improvement_plan ?? '-' }}</div>
            </td>
        </tr>
        <tr>
            <th>Catatan Closing</th>
            <td colspan="3">
                <div class="box-area">
                    {{ $complaint->closing_notes ?? 'Seluruh tindakan korektif dan verifikasi telah diselesaikan.' }}
                </div>
            </td>
        </tr>
    </table>

    <!-- HASIL UJI LABORATORIUM (JIKA ADA) -->
    @if ($complaint->labTests->isNotEmpty())
        <div class="section-bar">2. LAMPIRAN HASIL PENGUJIAN LABORATORIUM (QUALITY CONTROL)</div>
        <table>
            <tr>
                <th class="text-center" style="width: 8%;">No</th>
                <th style="width: 34%;">Parameter Pengujian</th>
                <th class="text-center" style="width: 15%;">Titik / Spot</th>
                <th class="text-right" style="width: 15%;">Standar Min.</th>
                <th class="text-right" style="width: 15%;">Hasil Aktual</th>
                <th class="text-center" style="width: 13%;">Keterangan</th>
            </tr>
            @foreach ($complaint->labTests as $i => $lab)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $lab->test_parameter }}</td>
                    <td class="text-center">{{ $lab->spot_number }}</td>
                    <td class="text-right">{{ number_format($lab->standard_min_value, 2) }} {{ $lab->unit }}</td>
                    <td class="text-right"><strong>{{ number_format($lab->measured_value, 2) }}
                            {{ $lab->unit }}</strong></td>
                    <td class="text-center">
                        <strong>{{ $lab->measured_value >= $lab->standard_min_value ? 'PASS' : 'NG' }}</strong>
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    <!-- VERIFIKASI KEUANGAN / SETTLEMENT -->
    <div class="section-bar">{{ $complaint->labTests->isNotEmpty() ? '3' : '2' }}. VERIFIKASI PENYELESAIAN FINANSIAL
        (FINANCE)</div>
    <table>
        <tr>
            <th style="width: 22%;">No. Invoice</th>
            <td style="width: 28%;">{{ $complaint->invoice_number ?? '-' }}</td>
            <th style="width: 22%;">Nilai Settlement / Inv.</th>
            <td style="width: 28%;">
                {{ $complaint->invoice_amount ? 'Rp ' . number_format($complaint->invoice_amount, 0, ',', '.') : '-' }}
            </td>
        </tr>
        <tr>
            <th>Status Pembayaran</th>
            <td>{{ strtoupper($complaint->payment_status ?? '-') }}</td>
            <th>Tanggal Verifikasi</th>
            <td>{{ $complaint->payment_date ? \Carbon\Carbon::parse($complaint->payment_date)->format('d/m/Y') : '-' }}
            </td>
        </tr>
    </table>

    <!-- OTORISASI CLOSING -->
    <div class="section-bar">{{ $complaint->labTests->isNotEmpty() ? '4' : '3' }}. OTORISASI &amp; PERSETUJUAN CLOSING
        COMPLAIN</div>
    @php
        $closingApprovals = $complaint->approvals->where('document_type', 'form_closing');
    @endphp
    <table>
        <tr>
            @forelse($closingApprovals as $app)
                <th class="text-center">{{ $app->role_label ?? strtoupper($app->department ?? 'APPROVER') }}</th>
            @empty
                <th class="text-center">Sales Admin</th>
                <th class="text-center">QC / MR</th>
                <th class="text-center">Management</th>
            @endforelse
        </tr>
        <tr>
            @forelse($closingApprovals as $app)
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
            @empty
                <td class="text-center">
                    <div class="sign-box"></div><strong>-</strong>
                </td>
                <td class="text-center">
                    <div class="sign-box"></div><strong>-</strong>
                </td>
                <td class="text-center">
                    <div class="sign-box"></div><strong>-</strong>
                </td>
            @endforelse
        </tr>
    </table>

</body>

</html>
