<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>E-Sertifikat {{ $milestone->certificate_number }}</title>
    <style>
        @page { margin: 14mm; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .outer-frame {
            border: 4px solid #991b1b;
            padding: 8px;
        }
        .inner-frame {
            border: 1.5px solid #d97706;
            padding: 26px 34px;
            background: #ffffff;
        }
        .header-center {
            text-align: center;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 11pt;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #991b1b;
        }
        .cert-title {
            font-size: 24pt;
            font-weight: 700;
            color: #0f172a;
            margin: 8px 0 4px 0;
            letter-spacing: 1px;
        }
        .cert-subtitle {
            font-size: 10pt;
            color: #475569;
            margin: 0;
        }
        .cert-number {
            font-size: 9pt;
            color: #64748b;
            margin-top: 6px;
        }
        .recipient-block {
            text-align: center;
            margin: 22px 0 18px 0;
        }
        .presented-to {
            font-size: 10pt;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }
        .donor-name {
            font-size: 23pt;
            font-weight: 700;
            color: #991b1b;
            margin: 8px 0;
            border-bottom: 1.5px solid #cbd5e1;
            display: inline-block;
            padding: 0 28px 6px 28px;
        }
        .donor-meta {
            font-size: 9.5pt;
            color: #334155;
            margin-top: 6px;
        }
        .award-text {
            text-align: center;
            font-size: 10.5pt;
            line-height: 1.6;
            color: #1e293b;
            margin: 14px 40px 22px 40px;
        }
        .badge-banner {
            display: inline-block;
            padding: 5px 18px;
            border-radius: 999px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-weight: 700;
            font-size: 11pt;
            margin: 6px 0;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }
        .footer-table td {
            vertical-align: bottom;
            width: 33.33%;
            font-size: 9pt;
            color: #334155;
        }
        .sig-line {
            border-top: 1px solid #64748b;
            margin-top: 38px;
            padding-top: 5px;
            width: 82%;
        }
    </style>
</head>
<body>
    <div class="outer-frame">
        <div class="inner-frame">
            <div class="header-center">
                <div class="brand">DarahConnect &middot; Emergency Blood Network</div>
                <div class="cert-title">PIAGAM PENGHARGAAN</div>
                <div class="cert-subtitle">Apresiasi Resmi Pendonor Darah Sukarela Terverifikasi UDD PMI</div>
                <div class="cert-number">
                    Nomor Piagam: <strong>{{ $milestone->certificate_number }}</strong> &middot;
                    Kode Verifikasi: <strong>{{ $milestone->short_verification_code }}</strong>
                </div>
            </div>

            <div class="recipient-block">
                <div class="presented-to">Dianugerahkan Dengan Hormat Kepada</div>
                <div class="donor-name">{{ $donor->name }}</div>
                <div class="donor-meta">
                    No. Induk E-Donor Card: <strong>{{ $card->card_number }}</strong> &middot;
                    Golongan Darah: <strong>{{ $donor->blood_group_label ?: '--' }}</strong>
                    @if ($donor->region)
                        &middot; {{ $donor->region->name }}
                    @endif
                </div>
            </div>

            <div class="award-text">
                Atas dedikasi kemanusiaan yang tulus dan konsistensi dalam mendonorkan darah secara sukarela sehingga berhasil mencapai tonggak prestasi:<br>
                <span class="badge-banner">{{ strtoupper($milestone->badge_title) }} &mdash; {{ $milestone->milestone_tier }} DONASI TERVERIFIKASI</span><br>
                Kontribusi mulia Anda telah membantu menyelamatkan nyawa pasien yang membutuhkan transfusi darah darurat di seluruh jejaring fasilitas kesehatan.
            </div>

            <table class="footer-table">
                <tr>
                    <td>
                        <strong>Diterbitkan Secara Digital</strong><br>
                        Tanggal: {{ $milestone->awarded_at->translatedFormat('d F Y') }}
                        <div class="sig-line">
                            <strong>Direktorat Layanan UDD PMI</strong><br>
                            Jejaring DarahConnect Indonesia
                        </div>
                    </td>
                    <td style="text-align: center;">
                        @if ($qrDataUri !== '')
                            <img src="{{ $qrDataUri }}" alt="QR Verifikasi E-Sertifikat" style="width: 92px; height: 92px;">
                        @endif
                        <div style="font-size: 7.5pt; color: #475569; margin-top: 4px;">
                            <strong>QR Verifikasi Keabsahan</strong><br>
                            {{ $milestone->short_verification_code }}
                        </div>
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-block; text-align: left;">
                            <strong>Catatan Kontribusi</strong><br>
                            Donasi Tercatat: {{ $milestone->donations_at_award }} kali<br>
                            Estimasi Jiwa Terbantu: ~{{ $milestone->donations_at_award * 3 }} jiwa
                            <div class="sig-line" style="width: 100%;">
                                <strong>Sistem Verifikasi Elektronik</strong><br>
                                Sah Tanpa Tanda Tangan Basah
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
