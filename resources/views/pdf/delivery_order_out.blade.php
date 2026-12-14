<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan Pengiriman - {{ $do->do_number }}</title>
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
            color: #2b6cb0;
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
            width: 18%;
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
            background-color: #edf2f7;
            font-weight: bold;
            text-align: left;
            color: #2d3748;
        }
        .section-heading {
            font-size: 11pt;
            font-weight: bold;
            background-color: #ebf8ff;
            color: #2b6cb0;
            padding: 5px 8px;
            margin-top: 15px;
            margin-bottom: 8px;
            border-left: 4px solid #3182ce;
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
                <div style="font-size: 8.5pt; color: #a0aec0;">Sistem Manajemen Gudang & Logistik Konstruksi</div>
            </td>
            <td style="vertical-align: top; text-align: right; width: 40%;">
                <div class="doc-title">SURAT JALAN KELUAR</div>
                <div class="doc-subtitle">NO: {{ $do->do_number }}</div>
            </td>
        </tr>
    </table>

    <div class="header"></div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Gudang Asal</td>
            <td>: {{ $do->sourceWarehouse?->name }} ({{ $do->sourceWarehouse?->code }})</td>
            <td class="meta-label">Tanggal Kirim</td>
            <td>: {{ \Carbon\Carbon::parse($do->do_date)->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Proyek Tujuan</td>
            <td>: <strong>{{ $do->project?->name }}</strong> [{{ $do->project?->project_code }}]</td>
            <td class="meta-label">Klien / PT</td>
            <td>: {{ $do->project?->client?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Lokasi Pengiriman</td>
            <td>: {{ $do->delivery_location ?: ($do->project?->location ?? '-') }}</td>
            <td class="meta-label">PIC Penerima</td>
            <td>: <strong>{{ $do->recipient_name }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Dispatcher</td>
            <td>: {{ $do->dispatcher?->name ?? '-' }}</td>
            <td class="meta-label">Status DO</td>
            <td>: {{ strtoupper($do->status) }}</td>
        </tr>
    </table>

    @if($do->toolItems->isNotEmpty())
        <div class="section-heading">A. DAFTAR ALAT & MESIN (EQUIPMENT)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No</th>
                    <th style="width: 25%;">Asset Tag</th>
                    <th style="width: 40%;">Nama Alat / Mesin</th>
                    <th style="width: 20%;">Serial Number</th>
                    <th style="width: 10%; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($do->toolItems as $idx => $t)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ $t->toolAsset?->asset_tag }}</strong></td>
                        <td>{{ $t->toolAsset?->item?->name }}</td>
                        <td>{{ $t->toolAsset?->serial_number ?? '-' }}</td>
                        <td style="text-align: center;">{{ strtoupper($t->status) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($do->consumableItems->isNotEmpty())
        <div class="section-heading">B. DAFTAR MATERIAL HABIS PAKAI (CONSUMABLES)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No</th>
                    <th style="width: 20%;">Kode Item</th>
                    <th style="width: 45%;">Nama Material</th>
                    <th style="width: 15%; text-align: center;">Qty Kirim</th>
                    <th style="width: 15%;">Satuan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($do->consumableItems as $idx => $c)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>{{ $c->item?->item_code }}</td>
                        <td>{{ $c->item?->name }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $c->qty_dispatched }}</td>
                        <td>{{ $c->item?->unit }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($do->notes)
        <div class="notes-box">
            <strong>Catatan:</strong> {{ $do->notes }}
        </div>
    @endif

    <table class="signature-table">
        <tr>
            <td>
                <div>Pengirim (Gudang)</div>
                <div class="signature-box"></div>
                <div>( <strong>{{ $do->dispatcher?->name ?? '.......................' }}</strong> )</div>
            </td>
            <td>
                <div>Sopir / Ekspedisi</div>
                <div class="signature-box"></div>
                <div>( ................................... )</div>
            </td>
            <td>
                <div>Penerima (Site Proyek)</div>
                <div class="signature-box"></div>
                <div>( <strong>{{ $do->recipient_name }}</strong> )</div>
            </td>
        </tr>
    </table>
</body>
</html>
