{{-- From SalaryCertificateController. --}}
@extends('pdf.layout')

@php
    use App\Support\Bidi;

    $label = fn (string $key) => __("messages.certificate.{$key}");
    $field = fn (string $key) => __("messages.pdf.{$key}"); // the words the payslip uses too
    $money = fn (int $cents) => Bidi::ltr(number_format($cents / 100, 2));
    $day = fn ($date) => $date->translatedFormat('j F Y');
    $currency = Bidi::text(app(App\Support\Settings::class)->get('currency'));

    $facts = [
        $field('name') => Bidi::text($employee->name),
        $field('code') => Bidi::ltr($employee->code),
        $field('position') => Bidi::text($employee->position->title),
        $field('department') => Bidi::text($employee->position->department->name),
        $label('since') => $day($employee->hired_on),
    ];
    if ($employee->left_on) {
        $facts[$label('until')] = $day($employee->left_on);
    }
@endphp

@section('title', $label('title'))
@section('subtitle', $day(now()))

@section('content')
    <p style="font-size: 12pt; font-weight: bold">{{ Bidi::text($addressedTo) }}</p>
    <p style="margin: 4mm 0 6mm">{{ $label('intro') }}</p>

    <table class="items" style="margin-bottom: 8mm">
        @foreach ($facts as $name => $value)
            <tr><td class="soft" style="width: 40%">{{ $name }}</td><td>{{ $value }}</td></tr>
        @endforeach
    </table>

    @if ($salary)
        <table class="items">
            <tr><th style="width: 60%">{{ $label('monthly') }}</th><th class="end">{{ $currency }}</th></tr>
            <tr><td>{{ $field('lines.basic') }}</td><td class="end">{{ $money($salary->basic) }}</td></tr>
            <tr><td>{{ $field('lines.allowances') }}</td><td class="end">{{ $money($salary->allowances) }}</td></tr>
        </table>
        <table class="totals">
            <tr class="grand"><td>{{ $field('total') }} ({{ $currency }})</td><td class="end">{{ $money($salary->basic + $salary->allowances) }}</td></tr>
        </table>
    @endif

    <p style="margin: 8mm 0 22mm">{{ $label('purpose') }}</p>

    <table><tr><td style="width: 60%"></td><td style="border-top: 0.3mm solid #52675f; text-align: center">{{ $label('signature') }}</td></tr></table>
@endsection
