<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Laporan Keuangan - ALKA.TECH</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #111827;
            background: #f5f7fb;
            padding: 28px;
            font-size: 13px;
            line-height: 1.5;
        }
        .sheet {
            max-width: 860px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 36px 40px;
        }
        .toolbar {
            max-width: 860px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #111827;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #10213f;
            padding-bottom: 18px;
            margin-bottom: 22px;
        }
        .brand h1 {
            font-size: 20px;
            color: #10213f;
            letter-spacing: -.01em;
        }
        .brand small {
            font-size: 11px;
            color: #6b7280;
            letter-spacing: .06em;
        }
        .meta {
            text-align: right;
            font-size: 12px;
            color: #4b5563;
        }
        .meta strong {
            display: block;
            font-size: 15px;
            color: #111827;
            margin-bottom: 2px;
        }
        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .sum-box {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 16px;
            background: #f8fafc;
        }
        .sum-box small {
            display: block;
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: 4px;
        }
        .sum-box strong {
            font-size: 18px;
            color: #10213f;
        }
        h2 {
            font-size: 14px;
            color: #111827;
            margin: 18px 0 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #e5e7eb;
            padding: 9px 12px;
            text-align: left;
            font-size: 12.5px;
        }
        th {
            background: #f1f5f9;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #374151;
        }
        .right { text-align: right; }
        .total-row td {
            background: #f3f6fb;
            font-weight: 700;
        }
        .footer {
            margin-top: 28px;
            display: flex;
            justify-content: space-between;
            font-size: 11.5px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
        }
        .empty {
            text-align: center;
            padding: 28px;
            color: #6b7280;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { border: 0; border-radius: 0; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
@php
    $rp = fn ($n) => 'Rp' . number_format((float) $n, 0, ',', '.');
@endphp

<div class="toolbar">
    <a href="{{ route('admin.laporan.index', ['tanggal_mulai' => $tanggal_mulai, 'tanggal_akhir' => $tanggal_akhir]) }}" class="btn">
        &larr; Kembali
    </a>
    <button type="button" class="btn btn-primary" onclick="window.print()">
        Cetak / Simpan PDF
    </button>
</div>

<div class="sheet">
    <div class="header">
        <div class="brand">
            <h1>ALKA.TECH</h1>
            <small>MEBEL ALUMINIUM &amp; KACA</small>
        </div>
        <div class="meta">
            <strong>Laporan Keuangan</strong>
            <div>Periode: {{ $label_periode }}</div>
            <div>Dicetak: {{ $dicetak_pada }}</div>
        </div>
    </div>

    <div class="summary">
        <div class="sum-box">
            <small>Total Pendapatan</small>
            <strong>{{ $rp($ringkasan['total_pendapatan']) }}</strong>
        </div>
        <div class="sum-box">
            <small>Total Transaksi Lunas</small>
            <strong>{{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</strong>
        </div>
        <div class="sum-box">
            <small>Standar / Kustom</small>
            <strong>{{ $ringkasan['jumlah_standar'] }} / {{ $ringkasan['jumlah_kustom'] }}</strong>
        </div>
    </div>

    <h2>Rekap Pendapatan Harian</h2>
    <table>
        <thead>
            <tr>
                <th style="width:46px">No.</th>
                <th>Tanggal</th>
                <th>Jumlah Lunas</th>
                <th>Keterangan</th>
                <th class="right">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->tanggal_carbon->copy()->locale('id')->translatedFormat('d M Y') }}</td>
                    <td>{{ $row->jumlah_lunas }}</td>
                    <td>{{ $row->keterangan }}</td>
                    <td class="right">{{ $rp($row->pendapatan) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="empty">{{ $pesan_error ?? 'data tidak ditemukan' }}</td>
                </tr>
            @endforelse

            @if ($rekap->isNotEmpty())
                <tr class="total-row">
                    <td colspan="2">Total</td>
                    <td>{{ $ringkasan['total_lunas'] }}</td>
                    <td>Pembayaran lunas</td>
                    <td class="right">{{ $rp($ringkasan['total_pendapatan']) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if ($transaksi->isNotEmpty())
        <h2>Rincian Transaksi Lunas</h2>
        <table>
            <thead>
                <tr>
                    <th style="width:46px">No.</th>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Metode</th>
                    <th>Tanggal</th>
                    <th class="right">Jumlah Bayar</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaksi as $trx)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $trx->pesanan ? $trx->pesanan->nomorPesanan() : $trx->order_id_midtrans }}</td>
                        <td>{{ $trx->pesanan->customer->nama_customer ?? '-' }}</td>
                        <td>{{ $trx->metode_pembayaran ?? '-' }}</td>
                        <td>{{ $trx->tanggal_transaksi->copy()->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="right">{{ $rp($trx->jumlah_bayar) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <span>Dokumen resmi sistem ALKA.TECH</span>
        <span>Admin: {{ auth('admin')->user()->nama_admin ?? 'Administrator' }}</span>
    </div>
</div>
</body>
</html>