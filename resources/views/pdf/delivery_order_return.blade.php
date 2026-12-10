<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Pengembalian Barang - {{ $ret->return_number }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11pt;
            color: #333;
            line-height: 1.4;
            margin: 0;
            padding: 10px;
        }
        .header {
            border-bottom: 2px solid #2d3748;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .company-name {
            font-size: 18pt;
            font-weight: bold;
            color: #1a202c;
            margin: 0;
            text-transform: uppercase;
        }
        .doc-title {
            font-size: 15pt;
            font-weight: bold;
            text-align: right;
            color: #276749;
            margin: 0;
        }
        .doc-subtitle {
            font-size: 11pt;
            text-align: right;
            color: #718096;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 4px 6px;
            vertical-align: top;
            font-size: 10pt;
        }
        .meta-label {
            font-weight: bold;
            color: #4a5568;
            width: 20%;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e0;
            padding: 6px 8px;
            font-size: 10pt;
        }
        .data-table th {
            background-color: #f0fff4;
            font-weight: bold;
            text-align: left;
            color: #22543d;
        }
        .section-heading {
            font-size: 11pt;
            font-weight: bold;
            background-color: #f0fff4;
            color: #276749;
            padding: 5px 8px;
            margin-top: 15px;
            margin-bottom: 8px;
            border-left: 4px solid #38a169;
        }
        .signature-table {
            width: 100%;
            margin-top: 40px;
            border-collapse: collapse;
        }
        .signature-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            font-size: 10pt;
        }
        .signature-box {
            height: 70px;
        }
        .notes-box {
            border: 1px dashed #a0aec0;
            padding: 8px;
            font-size: 9.5pt;
            margin-top: 15px;
            background-color: #f7fafc;
        }
    </style>
</head>
<body>
    <table style="width: 100%; margin-bottom: 10px;">
        <tr>
            <td style="vertical-align: top; width: 60%;">
                <h1 class="company-name">PT. WAS LOGISTICS</h1>
                <div style="font-size: 9pt; color: #718096;">Warehouse & Site Logistics Management Division</div>
                <div style="font-size: 8.5pt; color: #a0aec0;">Bukti Resmi Pengembalian Aset & Material Proyek</div>
            </td>
            <td style="vertical-align: top; text-align: right; width: 40%;">
                <div class="doc-title">BUKTI PENGEMBALIAN BARANG</div>
                <div class="doc-subtitle">NO: {{ $ret->return_number }}</div>
            </td>
        </tr>
    </table>

    <div class="header"></div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Ref. No. DO Out</td>
            <td>: <strong>{{ $ret->deliveryOrderOut?->do_number }}</strong></td>
            <td class="meta-label">Tanggal Kembali</td>
            <td>: {{ \Carbon\Carbon::parse($ret->return_date)->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Gudang Penerima</td>
            <td>: {{ $ret->destinationWarehouse?->name }} ({{ $ret->destinationWarehouse?->code }})</td>
            <td class="meta-label">Proyek Asal</td>
            <td>: {{ $ret->deliveryOrderOut?->project?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Pengirim (Site)</td>
            <td>: <strong>{{ $ret->sender_name }}</strong></td>
            <td class="meta-label">Penerima Gudang</td>
            <td>: <strong>{{ $ret->receiver?->name ?? '-' }}</strong></td>
        </tr>
    </table>

    @if($ret->toolItems->isNotEmpty())
        <div class="section-heading">A. ALAT & MESIN YANG DIKEMBALIKAN</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No</th>
                    <th style="width: 25%;">Asset Tag</th>
                    <th style="width: 35%;">Nama Alat / Mesin</th>
                    <th style="width: 15%; text-align: center;">Kondisi</th>
                    <th style="width: 20%;">Catatan Fisik</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ret->toolItems as $idx => $t)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ $t->toolAsset?->asset_tag }}</strong></td>
                        <td>{{ $t->toolAsset?->item?->name }}</td>
                        <td style="text-align: center;">
                            @if($t->return_condition === 'good')
                                <span style="color: #276749; font-weight: bold;">BAIK</span>
                            @elseif($t->return_condition === 'maintenance')
                                <span style="color: #d69e2e; font-weight: bold;">MAINTENANCE</span>
                            @else
                                <span style="color: #e53e3e; font-weight: bold;">HILANG</span>
                            @endif
                        </td>
                        <td>{{ $t->condition_note ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($ret->consumableItems->isNotEmpty())
        <div class="section-heading">B. MATERIAL SISA YANG DIKEMBALIKAN</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No</th>
                    <th style="width: 20%;">Kode Item</th>
                    <th style="width: 45%;">Nama Material</th>
                    <th style="width: 15%; text-align: center;">Qty Kembali</th>
                    <th style="width: 15%;">Satuan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ret->consumableItems as $idx => $c)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>{{ $c->item?->item_code }}</td>
                        <td>{{ $c->item?->name }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $c->qty_returned }}</td>
                        <td>{{ $c->item?->unit }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($ret->notes)
        <div class="notes-box">
            <strong>Catatan:</strong> {{ $ret->notes }}
        </div>
    @endif

    <table class="signature-table">
        <tr>
            <td>
                <div>Diserahkan Oleh (Site)</div>
                <div class="signature-box"></div>
                <div>( <strong>{{ $ret->sender_name }}</strong> )</div>
            </td>
            <td>
                <div>Diterima Petugas Gudang</div>
                <div class="signature-box"></div>
                <div>( <strong>{{ $ret->receiver?->name ?? '.......................' }}</strong> )</div>
            </td>
            <td>
                <div>Mengetahui / Supervisor</div>
                <div class="signature-box"></div>
                <div>( ................................... )</div>
            </td>
        </tr>
    </table>
</body>
</html>
