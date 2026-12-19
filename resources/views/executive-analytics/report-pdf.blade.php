<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Audit Eksekutif DarahConnect</title>
    <style>
        @page { margin: 16mm 14mm; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 9pt;
            color: #0f172a;
            line-height: 1.4;
        }
        .header-bar {
            border-bottom: 2.5px solid #b91c1c;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .title {
            font-size: 14pt;
            font-weight: 700;
            color: #b91c1c;
            margin: 0;
        }
        .subtitle {
            font-size: 8.5pt;
            color: #475569;
            margin: 2px 0 0 0;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background: #f8fafc;
        }
        .meta-grid td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-size: 8.5pt;
        }
        .section-title {
            font-size: 9.5pt;
            font-weight: 700;
            color: #991b1b;
            text-transform: uppercase;
            margin: 12px 0 6px 0;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            font-size: 8.2pt;
        }
        table.data-table th {
            background: #f1f5f9;
            text-align: left;
            font-weight: 700;
            color: #334155;
        }
        .num { text-align: right; }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .kpi-table td {
            width: 25%;
            border: 1px solid #cbd5e1;
            padding: 8px;
            text-align: center;
            background: #ffffff;
        }
        .kpi-val {
            font-size: 14pt;
            font-weight: 700;
            color: #0f172a;
        }
        .kpi-lbl {
            font-size: 7.5pt;
            color: #64748b;
            text-transform: uppercase;
        }
        .footer {
            margin-top: 14px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 7.5pt;
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        $fl = $report['filter_labels'];
        $s = $report['summary'];
    @endphp

    <div class="header-bar">
        <div class="title">LAPORAN AUDIT EKSEKUTIF &amp; PELAPORAN REGULASI — DARAHCONNECT</div>
        <div class="subtitle">Jejaring Tanggap Darurat Transfusi &amp; Unit Donor Darah PMI &middot; Format Pelaporan Dinas Kesehatan</div>
    </div>

    <table class="meta-grid">
        <tr>
            <td><strong>Periode:</strong> {{ $fl['period'] }}</td>
            <td><strong>Wilayah:</strong> {{ $fl['region'] }}</td>
            <td><strong>Fasilitas:</strong> {{ $fl['facility'] }}</td>
            <td><strong>Komponen:</strong> {{ $fl['component'] }}</td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-lbl">Permohonan Darurat</div>
                <div class="kpi-val">{{ number_format($s['total_requests']) }}</div>
                <div style="font-size: 7.5pt; color: #475569;">Kebutuhan: {{ number_format($s['total_bags_needed']) }} kantong</div>
            </td>
            <td>
                <div class="kpi-lbl">Rasio Pemenuhan</div>
                <div class="kpi-val" style="color: #166534;">{{ number_format($s['fulfillment_rate_pct'], 1) }}%</div>
                <div style="font-size: 7.5pt; color: #475569;">Terpenuhi: {{ number_format($s['total_bags_fulfilled']) }} kantong</div>
            </td>
            <td>
                <div class="kpi-lbl">Unit Masuk Inventori</div>
                <div class="kpi-val" style="color: #0369a1;">{{ number_format($s['total_units_stored']) }}</div>
                <div style="font-size: 7.5pt; color: #475569;">Siap Pakai: {{ number_format($s['units_available_now']) }} kantong</div>
            </td>
            <td>
                <div class="kpi-lbl">Flebotomi &amp; Mutasi</div>
                <div class="kpi-val">{{ number_format($s['total_donations']) }}</div>
                <div style="font-size: 7.5pt; color: #475569;">Mutasi Audit: {{ number_format($s['total_mutations']) }} entri</div>
            </td>
        </tr>
    </table>

    <div class="section-title">1. Rekapitulasi Audit per Golongan Darah (ABO &amp; Rhesus)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Golongan</th>
                <th class="num">Permohonan</th>
                <th class="num">Kantong Diminta</th>
                <th class="num">Kantong Terpenuhi</th>
                <th class="num">Rasio (%)</th>
                <th class="num">Unit Masuk Stok</th>
                <th class="num">Stok Tersedia</th>
                <th class="num">Sesi Flebotomi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['abo_summary'] as $row)
                <tr>
                    <td><strong>{{ $row['group'] }}</strong></td>
                    <td class="num">{{ $row['requests_count'] }}</td>
                    <td class="num">{{ $row['bags_needed'] }}</td>
                    <td class="num">{{ $row['bags_fulfilled'] }}</td>
                    <td class="num">{{ number_format($row['fulfillment_rate_pct'], 1) }}%</td>
                    <td class="num">{{ $row['units_stored'] }}</td>
                    <td class="num">{{ $row['units_available'] }}</td>
                    <td class="num">{{ $row['donations_count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">2. Ringkasan Audit per Komponen Darah</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Komponen</th>
                <th class="num">Kantong Diminta</th>
                <th class="num">Kantong Terpenuhi</th>
                <th class="num">Unit Masuk Stok</th>
                <th class="num">Stok Tersedia</th>
                <th class="num">Sesi Flebotomi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['component_summary'] as $comp)
                <tr>
                    <td><strong>{{ $comp['code'] }}</strong></td>
                    <td>{{ $comp['label'] }}</td>
                    <td class="num">{{ $comp['bags_needed'] }}</td>
                    <td class="num">{{ $comp['bags_fulfilled'] }}</td>
                    <td class="num">{{ $comp['units_stored'] }}</td>
                    <td class="num">{{ $comp['units_available'] }}</td>
                    <td class="num">{{ $comp['donations_count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($report['requests']->isNotEmpty())
        <div class="section-title">3. Lampiran Daftar Permohonan Darurat Terfilter ({{ $report['requests']->count() }} Kasus)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Fasilitas Kesehatan</th>
                    <th>Pasien</th>
                    <th>Gol.</th>
                    <th>Komp.</th>
                    <th class="num">Butuh</th>
                    <th class="num">Terpenuhi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['requests']->take(40) as $req)
                    <tr>
                        <td>{{ $req->request_code }}</td>
                        <td>{{ $req->created_at?->format('Y-m-d') }}</td>
                        <td>{{ $req->facility?->name }}</td>
                        <td>{{ $req->patient_name }}</td>
                        <td>{{ $req->blood_group_label }}</td>
                        <td>{{ $req->component_type?->value }}</td>
                        <td class="num">{{ $req->bags_needed }}</td>
                        <td class="num">{{ $req->bags_fulfilled }}</td>
                        <td>{{ $req->status?->label() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dicetak oleh: <strong>{{ $generatedBy }}</strong> pada {{ $report['generated_at']->translatedFormat('d M Y, H:i') }} WIB &middot; Dokumen Audit Resmi DarahConnect (Emergency Blood Network).
    </div>
</body>
</html>
