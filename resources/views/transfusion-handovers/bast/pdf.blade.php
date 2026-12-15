<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>BAST {{ $bast->bast_number }}</title>
    <style>
        @page { margin: 22mm 18mm 20mm 18mm; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10.5pt;
            color: #0f172a;
            line-height: 1.45;
        }
        .header-table {
            width: 100%;
            border-bottom: 2.5px solid #b91c1c;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand-title {
            font-size: 16pt;
            font-weight: 700;
            color: #b91c1c;
            margin: 0;
        }
        .brand-sub {
            font-size: 8.5pt;
            color: #475569;
            margin: 2px 0 0 0;
        }
        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 10px 0 4px 0;
        }
        .doc-number {
            text-align: center;
            font-size: 9.5pt;
            color: #334155;
            margin: 0 0 14px 0;
        }
        .section-heading {
            font-size: 9pt;
            font-weight: 700;
            text-transform: uppercase;
            color: #b91c1c;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin: 14px 0 8px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-table th, .info-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 9.5pt;
            vertical-align: top;
        }
        .info-table th {
            background: #f8fafc;
            color: #334155;
            text-align: left;
            width: 28%;
            font-weight: 700;
        }
        .badge-ok {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            font-size: 8.5pt;
            font-weight: 700;
        }
        .badge-warn {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 8.5pt;
            font-weight: 700;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }
        .sig-table td {
            width: 38%;
            border: 1px solid #cbd5e1;
            padding: 10px;
            vertical-align: top;
            font-size: 9pt;
        }
        .sig-table td.qr-cell {
            width: 24%;
            text-align: center;
            background: #f8fafc;
        }
        .sig-space {
            height: 44px;
            margin: 8px 0;
            border-bottom: 1px dashed #94a3b8;
            font-size: 8pt;
            color: #059669;
            padding-top: 16px;
        }
        .footer-note {
            margin-top: 16px;
            font-size: 8pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="brand-title">DarahConnect — Emergency Blood Network</div>
                <div class="brand-sub">{{ $bast->facility?->name }} &middot; Sistem Layanan Bank Darah &amp; Transfusi Terintegrasi</div>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <span class="{{ $bast->isSignedCompleted() ? 'badge-ok' : 'badge-warn' }}">
                    {{ $bast->status->label() }}
                </span>
            </td>
        </tr>
    </table>

    <div class="doc-title">Berita Acara Serah Terima (BAST) Kantong Darah</div>
    <div class="doc-number">
        Nomor Dokumen: <strong>{{ $bast->bast_number }}</strong> &middot; Kode Verifikasi: <strong>{{ $bast->short_verification_code }}</strong>
    </div>

    <div class="section-heading">1. Identitas Pasien &amp; Permohonan Darah</div>
    <table class="info-table">
        <tr>
            <th>Nama Pasien</th>
            <td><strong>{{ $bast->bloodRequest?->patient_name }}</strong></td>
            <th>Kode Permohonan</th>
            <td>{{ $bast->bloodRequest?->request_code }}</td>
        </tr>
        <tr>
            <th>Golongan Darah Pasien</th>
            <td><strong>{{ $bast->bloodRequest?->blood_group_label }}</strong></td>
            <th>Komponen Diminta</th>
            <td>{{ $bast->bloodRequest?->component_type?->label() }}</td>
        </tr>
        <tr>
            <th>Rumah Sakit / Faskes</th>
            <td colspan="3">{{ $bast->facility?->name }}</td>
        </tr>
    </table>

    <div class="section-heading">2. Spesifikasi Kantong Darah &amp; Hasil Uji Silang Serasi (Crossmatch)</div>
    <table class="info-table">
        <tr>
            <th>Barcode Kantong Fisik</th>
            <td><strong>{{ $bast->bloodUnit?->bag_barcode }}</strong></td>
            <th>Golongan &amp; Volume</th>
            <td><strong>{{ $bast->bloodUnit?->blood_group_label }}</strong> &middot; {{ $bast->bloodUnit?->volume_ml }} ml</td>
        </tr>
        <tr>
            <th>Jenis Komponen</th>
            <td>{{ $bast->bloodUnit?->component_type?->label() }}</td>
            <th>Tanggal Kedaluwarsa</th>
            <td>{{ $bast->bloodUnit?->expires_at?->translatedFormat('d M Y') }}</td>
        </tr>
        <tr>
            <th>Kode Uji Crossmatch</th>
            <td>{{ $bast->crossmatchTest?->crossmatch_code }} (<strong style="color: #166534;">KOMPATIBEL</strong>)</td>
            <th>Kode Sampel Pasien</th>
            <td>{{ $bast->crossmatchTest?->patient_sample_code }}</td>
        </tr>
        <tr>
            <th>Suhu Saat Serah Terima</th>
            <td><strong>{{ number_format($bast->handover_temperature_c, 1) }} &deg;C</strong></td>
            <th>Inspeksi Visual Fisik</th>
            <td>{{ $bast->bag_visual_ok ? 'Utuh, tidak bocor, tidak hemolisis' : 'Perlu observasi' }}</td>
        </tr>
    </table>

    <div class="section-heading">3. Pihak Penerima &amp; Catatan Klinis</div>
    <table class="info-table">
        <tr>
            <th>Nama Penerima</th>
            <td><strong>{{ $bast->recipient_name }}</strong></td>
            <th>Status / Hubungan</th>
            <td>{{ $bast->recipient_relationship }}</td>
        </tr>
        <tr>
            <th>Nomor Identitas (NIK/NIP)</th>
            <td>{{ $bast->recipient_id_number ?? '-' }}</td>
            <th>Telepon / Kontak</th>
            <td>{{ $bast->recipient_phone ?? '-' }}</td>
        </tr>
        <tr>
            <th>Catatan Serah Terima</th>
            <td colspan="3">{{ $bast->handover_notes ?? 'Kantong darah diserahkan dalam kondisi layak transfusi sesuai standar rantai dingin.' }}</td>
        </tr>
    </table>

    <table class="sig-table">
        <tr>
            <td>
                <strong>Pihak Penyerah (Petugas Faskes)</strong><br>
                {{ $bast->facility?->name }}
                <div class="sig-space">
                    [Tertandatangani Digital]<br>
                    {{ $bast->staff_signed_at->translatedFormat('d M Y, H:i') }} WIB
                </div>
                <strong>{{ $bast->staff?->name }}</strong>
            </td>
            <td>
                <strong>Pihak Penerima (Keluarga / Perawat)</strong><br>
                {{ $bast->recipient_relationship }}
                <div class="sig-space">
                    @if ($bast->recipient_signed_at)
                        [Tertandatangani Digital]<br>
                        {{ $bast->recipient_signed_at->translatedFormat('d M Y, H:i') }} WIB
                    @else
                        <span style="color: #92400e;">[Menunggu Tanda Tangan Penerima]</span>
                    @endif
                </div>
                <strong>{{ $bast->recipient_name }}</strong>
            </td>
            <td class="qr-cell">
                @if ($qrDataUri !== '')
                    <img src="{{ $qrDataUri }}" alt="QR Verifikasi BAST" style="width: 96px; height: 96px;">
                @endif
                <div style="font-size: 7.5pt; color: #334155; margin-top: 4px;">
                    <strong>QR Verifikasi Sah</strong><br>
                    {{ $bast->short_verification_code }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini diterbitkan secara elektronik oleh sistem DarahConnect pada {{ now()->translatedFormat('d M Y, H:i') }} WIB dan sah tanpa tanda tangan basah selama kode verifikasi <strong>{{ $bast->short_verification_code }}</strong> sesuai pada basis data fasilitas kesehatan terkait.
    </div>
</body>
</html>
