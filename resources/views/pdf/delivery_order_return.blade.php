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
            <td class="meta-label">Tiba di Workshop</td>
            <td>: {{ $ret->return_date ? \Carbon\Carbon::parse($ret->return_date)->translatedFormat('d F Y') : 'Belum tiba' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal Kirim dari Site</td>
            <td>: {{ $ret->tanggal_kirim_dari_site ? \Carbon\Carbon::parse($ret->tanggal_kirim_dari_site)->translatedFormat('d F Y') : '-' }}</td>
            <td class="meta-label">Gudang Asal Barang</td>
            <td>: {{ $ret->receivingWarehousesLabel() }}</td>
        </tr>
        <tr>
            <td class="meta-label">Proyek Asal</td>
            <td>: {{ $ret->deliveryOrderOut?->project?->name ?? '-' }}</td>
            <td class="meta-label">Pengirim (Site)</td>
            <td>: <strong>{{ $ret->sender_name }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Penerima Gudang</td>
            <td>: <strong>{{ $ret->receiver?->name ?? '-' }}</strong></td>
            <td class="meta-label">Status</td>
            <td>: {{ $ret->status === 'in_transit' ? 'Dalam Perjalanan' : ($ret->status === 'received' ? 'Tiba di Workshop' : 'Dibatalkan') }}</td>
        </tr>
    </table>

    @if(filled($ret->site_arrival_notes))
        <div style="margin: 8px 0; font-size: 9pt;"><strong>Catatan Penerimaan:</strong> {{ $ret->site_arrival_notes }}</div>
    @endif

    @if($ret->consumableItems->isNotEmpty())
        <div class="section-heading">B. BARANG YANG DIKEMBALIKAN</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%; text-align: center;">No</th>
                    <th style="width: 15%;">Kode Item</th>
                    <th style="width: 25%;">Nama Barang</th>
                    <th style="width: 12%; text-align: center;">Qty Kembali</th>
                    <th style="width: 13%;">Kondisi</th>
                    <th style="width: 18%;">Gudang / Sublokasi</th>
                    <th style="width: 12%;">Satuan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ret->consumableItems as $idx => $c)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td>{{ $c->item?->item_code }}</td>
                        <td>{{ $c->item?->name }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $c->qty_returned }}</td>
                        <td>{{ $c->return_condition === 'damaged' ? 'RUSAK' : 'BAIK' }}</td>
                        <td>{{ $ret->receivingWarehouseFor($c)?->name ?? '-' }} / {{ $c->storage_location ?: 'Umum' }}</td>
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
