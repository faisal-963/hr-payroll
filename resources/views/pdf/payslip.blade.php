@extends('pdf.layout')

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

    $currency = app(App\Support\Settings::class)->get('currency');
    $month = CarbonImmutable::parse($payslip->payroll->month.'-01')->translatedFormat('F Y');
    $sides = [
        ['earnings', array_filter($payslip->lines, fn (array $line) => $line['amount'] >= 0), $payslip->gross],
        ['deductions', array_filter($payslip->lines, fn (array $line) => $line['amount'] < 0), $payslip->deductions],
    ];
    $days = $payslip->attendance;
@endphp

@section('title', $label('payslip'))
@section('subtitle', $month)

@section('content')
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
@endsection
