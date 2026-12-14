<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tiket {{ $ticket->ticket_code }} — CampusEvent</title>
    <style>
        @page {
            margin: 28px;
        }

        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            color: #09090B;
            background-color: #FFFFFF;
            margin: 0;
            padding: 0;
            font-size: 12px;
            line-height: 1.45;
        }

        .pass-wrapper {
            border: 1.5px solid #09090B;
            border-radius: 10px;
            overflow: hidden;
        }

        .pass-header {
            background-color: #09090B;
            color: #FFFFFF;
            padding: 20px 24px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-eyebrow {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #EA580C;
            margin-bottom: 4px;
        }

        .event-title {
            font-size: 19px;
            font-weight: bold;
            color: #FFFFFF;
            margin: 0 0 4px 0;
        }

        .organizer-name {
            font-size: 11px;
            color: #D4D4D8;
            margin: 0;
        }

        .status-badge {
            display: inline-block;
            background-color: #FFFFFF;
            color: #09090B;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 6px 12px;
            border-radius: 5px;
        }

        .status-badge-checked {
            background-color: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .pass-body-table {
            width: 100%;
            border-collapse: collapse;
        }

        .pass-details-cell {
            width: 64%;
            padding: 22px 24px;
            vertical-align: top;
        }

        .pass-qr-cell {
            width: 36%;
            padding: 22px 20px;
            vertical-align: middle;
            text-align: center;
            background-color: #FAFAFA;
            border-left: 2px dashed #D4D4D8;
        }

        .field-group {
            margin-bottom: 14px;
        }

        .field-group:last-child {
            margin-bottom: 0;
        }

        .field-label {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #71717A;
            margin-bottom: 3px;
        }

        .field-value {
            font-size: 13px;
            font-weight: bold;
            color: #09090B;
        }

        .field-subvalue {
            font-size: 11px;
            color: #52525B;
            margin-top: 2px;
        }

        .mono {
            font-family: 'DejaVu Sans Mono', Courier, monospace;
        }

        .ticket-code-box {
            display: inline-block;
            font-family: 'DejaVu Sans Mono', Courier, monospace;
            font-size: 11px;
            font-weight: bold;
            color: #EA580C;
            background-color: #FFF7ED;
            border: 1px solid #FDBA74;
            padding: 5px 10px;
            border-radius: 5px;
            margin-top: 2px;
        }

        .qr-frame {
            display: inline-block;
            background-color: #FFFFFF;
            border: 1px solid #E4E4E7;
            border-radius: 8px;
            padding: 10px;
        }

        .qr-caption {
            font-size: 10px;
            color: #52525B;
            margin-top: 10px;
        }

        .pass-footer {
            background-color: #F8F9FA;
            border-top: 1px solid #E4E4E7;
            padding: 12px 24px;
            font-size: 10px;
            color: #71717A;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>
    @php
        $organizer = $event?->user?->organization_name ?: ($event?->user?->name ?? 'Panitia Kampus');
        $isCheckedIn = $ticket->status->value === 'CHECKED_IN';
        $eventDateFormatted = $event?->event_date
            ? $event->event_date->timezone(config('app.timezone'))->format('d M Y, H:i') . ' WIB'
            : '-';
        $priceFormatted = ($event && (int) $event->price > 0)
            ? 'HTM Rp ' . number_format((int) $event->price, 0, ',', '.')
            : 'GRATIS';
    @endphp

    <div class="pass-wrapper">
        <div class="pass-header">
            <table class="header-table">
                <tr>
                    <td style="vertical-align: top;">
                        <div class="brand-eyebrow">CampusEvent Boarding Pass</div>
                        <div class="event-title">{{ $event?->title ?? 'Event Kampus' }}</div>
                        <div class="organizer-name">Penyelenggara: {{ $organizer }} &bull; {{ $priceFormatted }}</div>
                    </td>
                    <td style="vertical-align: top; text-align: right; width: 150px;">
                        <span class="status-badge {{ $isCheckedIn ? 'status-badge-checked' : '' }}">
                            {{ $isCheckedIn ? 'Sudah Check-In' : 'Tiket Aktif' }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        <table class="pass-body-table">
            <tr>
                <td class="pass-details-cell">
                    <div class="field-group">
                        <div class="field-label">Nama Peserta</div>
                        <div class="field-value">{{ $participant?->name ?? '-' }}</div>
                        <div class="field-subvalue mono">
                            NIM: {{ $participant?->nim ?? '-' }}
                            @if($participant?->university)
                                &bull; {{ $participant->university }}
                            @endif
                        </div>
                    </div>

                    <div class="field-group">
                        <div class="field-label">Jadwal Acara</div>
                        <div class="field-value mono">{{ $eventDateFormatted }}</div>
                    </div>

                    <div class="field-group">
                        <div class="field-label">Lokasi</div>
                        <div class="field-value">{{ $event?->location ?? '-' }}</div>
                    </div>

                    <div class="field-group">
                        <div class="field-label">Kode Unik Tiket</div>
                        <div class="ticket-code-box">{{ $ticket->ticket_code }}</div>
                    </div>
                </td>

                <td class="pass-qr-cell">
                    <div class="qr-frame">
                        <img src="{{ $qrCodeDataUri }}" width="150" height="150" alt="QR Code {{ $ticket->ticket_code }}">
                    </div>
                    <div class="qr-caption">
                        Tunjukkan QR Code ini kepada panitia<br>saat registrasi ulang di lokasi acara.
                    </div>
                </td>
            </tr>
        </table>

        <div class="pass-footer">
            <table class="footer-table">
                <tr>
                    <td>CampusEvent &mdash; Sistem Event &amp; E-Ticket Kampus</td>
                    <td style="text-align: right;" class="mono">Dicetak: {{ now()->format('d M Y, H:i') }}</td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
