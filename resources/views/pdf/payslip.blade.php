{{-- Rendered by App\Services\Payroll\PayslipPdf. mPDF knows only simple CSS, hence the tables for layout. --}}
@php
    use App\Support\Bidi;
    use Carbon\CarbonImmutable;

    $money = fn (int $cents) => Bidi::ltr(number_format($cents / 100, 2));
    $label = fn (string $key) => __("messages.pdf.{$key}");
    $time = fn (int $minutes) => $minutes < 60 ? "{$minutes} {$label('minutes')}" : intdiv($minutes, 60)." {$label('hours')}".($minutes % 60 ? ' '.($minutes % 60)." {$label('minutes')}" : '');
    $quantity = fn (array $line) => match ($line['unit']) {
        'days' => trans_choice('messages.pdf.days', $line['quantity']),
        'minutes' => $time($line['quantity']),
        'percent' => Bidi::ltr((string) ($line['quantity'] / 100).'%'),
        default => '',
    };

    $settings = app(App\Support\Settings::class);
    $company = $settings->get('company_name');
    $currency = $settings->get('currency');
    $month = CarbonImmutable::parse($payslip->payroll->month.'-01')->translatedFormat('F Y');
    $sides = [
        ['earnings', array_filter($payslip->lines, fn (array $line) => $line['amount'] >= 0), $payslip->gross],
        ['deductions', array_filter($payslip->lines, fn (array $line) => $line['amount'] < 0), $payslip->deductions],
    ];
    $days = $payslip->attendance;
    [$start, $end] = app()->getLocale() === 'ar' ? ['right', 'left'] : ['left', 'right'];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $label('payslip') }} {{ $payslip->payroll->month }}</title>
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
            <td class="end">{{ $label('page') }} {{ Bidi::ltr('{PAGENO} / {nbpg}') }}</td>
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
                <div class="title">{{ $label('payslip') }}</div>
                <div>{{ $month }}</div>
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

    <table style="margin-bottom: 8mm">
        <tr>
            <td style="width: 40%">
                <div class="soft small">{{ $label('employee') }}</div>
                <div style="font-size: 12pt; font-weight: bold">{{ Bidi::text($payslip->profile['name']) }}</div>
            </td>
            <td style="width: 15%"><div class="soft small">{{ $label('code') }}</div><div>{{ Bidi::ltr($payslip->profile['code']) }}</div></td>
            <td style="width: 22%"><div class="soft small">{{ $label('department') }}</div><div>{{ Bidi::text($payslip->profile['department']) }}</div></td>
            <td><div class="soft small">{{ $label('position') }}</div><div>{{ Bidi::text($payslip->profile['position']) }}</div></td>
        </tr>
    </table>

    @foreach ($sides as [$title, $lines, $total])
        <table class="items" style="margin-bottom: 6mm; page-break-inside: avoid">
            <thead>
                <tr><th style="width: 52%">{{ $label($title) }}</th><th class="end">&nbsp;</th><th class="end">{{ Bidi::text($currency) }}</th></tr>
            </thead>
            <tbody>
                @forelse ($lines as $line)
                    <tr>
                        <td>{{ $label("lines.{$line['code']}") }}@if ($line['note']) <span class="soft">– {{ Bidi::text($line['note']) }}</span>@endif</td>
                        <td class="end soft">{{ $quantity($line) }}</td>
                        <td class="end">{{ $money(abs($line['amount'])) }}</td>
                    </tr>
                @empty
                    <tr><td class="soft" colspan="3">{{ $label('nothing') }}</td></tr>
                @endforelse
                <tr><td style="font-weight: bold">{{ $label('total') }}</td><td></td><td class="end" style="font-weight: bold">{{ $money($total) }}</td></tr>
            </tbody>
        </table>
    @endforeach

    <table class="totals" style="page-break-inside: avoid">
        <tr class="grand"><td>{{ $label('net') }} ({{ Bidi::text($currency) }})</td><td class="end">{{ $money($payslip->net) }}</td></tr>
    </table>

    <table style="margin-top: 8mm; page-break-inside: avoid">
        <tr>
            <td style="width: 25%"><div class="soft small">{{ $label('present') }}</div><div>{{ $days['present'] + $days['incomplete'] }}</div></td>
            <td style="width: 25%"><div class="soft small">{{ $label('leave') }}</div><div>{{ $days['leave'] }}</div></td>
            <td style="width: 25%"><div class="soft small">{{ $label('absent') }}</div><div>{{ $days['absent'] }}</div></td>
            <td><div class="soft small">{{ $label('late') }}</div><div>{{ $time($days['late_minutes'] + $days['early_minutes']) }}</div></td>
        </tr>
    </table>
</body>
</html>
