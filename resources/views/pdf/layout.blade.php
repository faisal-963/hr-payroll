{{--
    The frame of every PDF: company, title, the bar and the page number. Rendered by App\Support\Pdf.
    A document extends it and fills the sections title, subtitle and content.
    mPDF knows only simple CSS, hence the tables for layout.
--}}
@php
    use App\Support\Bidi;

    $company = app(App\Support\Settings::class)->get('company_name');
    [$start, $end] = app()->getLocale() === 'ar' ? ['right', 'left'] : ['left', 'right'];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    {{-- The colours of the identity (resources/css/kit.css): blue for this project, emerald for actions. --}}
    <style>
        body { font-size: 10pt; color: #10251f; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: {{ $start }}; line-height: 1.65; }
        .end { text-align: {{ $end }}; }
        .soft { color: #52675f; }
        .small { font-size: 9pt; }
        .company { font-size: 13pt; font-weight: bold; }
        .title { font-size: 24pt; font-weight: bold; color: #2f6d9e; line-height: 1.5; }
        .bar td { height: 2.2mm; font-size: 1pt; line-height: 1; padding: 0; }
        .items th { background-color: #edf2ef; color: #52675f; padding: 2.2mm 2.5mm; font-size: 9pt; }
        .items td { padding: 2.4mm 2.5mm; border-bottom: 0.2mm solid #c9d6d0; }
        .totals td { padding: 1.5mm 2.5mm; }
        .totals .grand td { background-color: #2f6d9e; color: #ffffff; font-size: 13pt; font-weight: bold; padding: 2.6mm 2.5mm; }
    </style>
</head>
<body>
    <htmlpagefooter name="footer">
        <table class="small soft"><tr>
            <td>{{ Bidi::text($company) }}</td>
            <td class="end">{{ __('messages.pdf.page') }} {{ Bidi::ltr('{PAGENO} / {nbpg}') }}</td>
        </tr></table>
    </htmlpagefooter>
    <sethtmlpagefooter name="footer" value="on" />

    <table>
        <tr>
            <td style="width: 13mm; padding-top: 1mm">
                <svg viewBox="0 0 40 48" width="9mm" height="10.8mm">
                    <rect x="0" y="0" width="11" height="48" fill="#2f6d9e"/><rect x="13" y="0" width="27" height="11" fill="#2f6d9e"/><rect x="13" y="19" width="18" height="11" fill="#0b6350"/>
                </svg>
            </td>
            <td><div class="company">{{ Bidi::text($company) }}</div></td>
            <td class="end">
                <div class="title">@yield('title')</div>
                <div>@yield('subtitle')</div>
            </td>
        </tr>
    </table>

    {{-- One bar, two saw cuts --}}
    <table class="bar" style="margin: 5mm 0 7mm">
        <tr>
            <td style="width: 62%; background-color: #2f6d9e">&nbsp;</td><td style="width: 1.1mm"></td>
            <td style="width: 24%; background-color: #0b6350">&nbsp;</td><td style="width: 1.1mm"></td>
            <td style="background-color: #c9d6d0">&nbsp;</td>
        </tr>
    </table>

    @yield('content')
</body>
</html>
