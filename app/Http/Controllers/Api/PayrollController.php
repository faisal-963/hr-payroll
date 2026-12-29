<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PayslipResource;
use App\Models\Payroll;
use App\Models\Payslip;
use App\Services\Payroll\PayrollCheck;
use App\Services\Payroll\PayrollService;
use App\Support\Money;
use App\Support\Month;
use App\Support\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $payroll) {}

    /** The months, newest first: closed ones with their totals, then those still open. */
    public function index(): JsonResponse
    {
        $open = [];
        for ($month = $this->payroll->nextToClose(); $month <= Month::current(); $month = Month::add($month, 1)) {
            $open[] = ['month' => $month, 'status' => 'open', 'can_close' => $open === [] && $month < Month::current()];
        }

        $closed = Payroll::with('closer')->withCount('payslips')->withSum('payslips', 'net')->orderByDesc('month')->get()
            ->map(fn (Payroll $payroll) => [
                'month' => $payroll->month,
                'status' => $payroll->paid_on ? 'paid' : 'closed',
                'employees' => $payroll->payslips_count,
                'net' => Money::format((int) $payroll->payslips_sum_net),
                'closed_by' => $payroll->closer?->name,
                'closed_at' => $payroll->created_at->toIso8601String(),
            ]);

        return response()->json(['data' => [...array_reverse($open), ...$closed]]);
    }

    public function show(string $month): JsonResponse
    {
        [$payroll, $payslips] = $this->load($month);
        $next = $this->payroll->nextToClose();
        $canClose = ! $payroll && $month === $next && $month < Month::current();

        return response()->json(['data' => [
            'month' => $month,
            'status' => match (true) {
                $payroll === null => 'open',
                $payroll->paid_on === null => 'closed',
                default => 'paid',
            },
            'paid_on' => $payroll?->paid_on?->toDateString(),
            'can_close' => $canClose,
            'can_reopen' => $payroll !== null && $payroll->paid_on === null && $month === Payroll::lastClosed(),
            'next_to_close' => $next,
            'totals' => array_map(fn (string $field) => Money::format($payslips->sum($field)), ['gross' => 'gross', 'deductions' => 'deductions', 'net' => 'net']),
            'check' => $canClose ? $this->check($month, $payslips) : null,
            'incomplete' => $payslips->sum(fn (Payslip $payslip) => $payslip->attendance['incomplete']),
            'payslips' => PayslipResource::collection($payslips),
        ]]);
    }

    public function close(Request $request, string $month): JsonResponse
    {
        $this->payroll->close($month, $request->user());

        return $this->show($month);
    }

    public function reopen(string $month): JsonResponse
    {
        $this->payroll->reopen($month);

        return $this->show($month);
    }

    /** Records the day the salaries were handed out; without a day it takes that back. */
    public function paid(Request $request, string $month): JsonResponse
    {
        $data = $request->validate(['paid_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $this->payroll->markPaid($month, $data['paid_on'] ?? null);

        return $this->show($month);
    }

    /** For the bank or the accountant. The BOM tells Excel that it is UTF-8, or Arabic names turn into symbols. */
    public function export(string $month): StreamedResponse
    {
        [, $payslips] = $this->load($month);

        return response()->streamDownload(function () use ($payslips) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn (string $key) => __("messages.pdf.{$key}"), ['code', 'name', 'department', 'position', 'bank_name', 'bank_account', 'gross', 'deductions', 'net']), escape: '');
            foreach ($payslips as $payslip) {
                // Excel runs a cell that starts with one of these as a formula.
                $texts = array_map(
                    fn (string $text) => preg_match('/^[=+\-@\t\r]/', $text) ? "'{$text}" : $text,
                    array_map(fn (string $key) => (string) ($payslip->profile[$key] ?? ''), ['code', 'name', 'department', 'position', 'bank_name', 'bank_account']),
                );
                fputcsv($out, [...$texts, ...array_map(Money::format(...), [$payslip->gross, $payslip->deductions, $payslip->net])], escape: '');
            }
            fclose($out);
        }, "payroll-{$month}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A person's own payslips. Only closed months: an open one can still change. */
    public function mine(Request $request): JsonResponse
    {
        $id = $request->user()->load('employee')->employee?->id;
        $payslips = Payslip::with('payroll')->where('employee_id', $id)->get()->sortByDesc('payroll.month')->values();

        return response()->json(['data' => PayslipResource::collection($payslips)]);
    }

    public function payslip(Request $request, Payslip $payslip): PayslipResource
    {
        $this->ensureMayRead($request, $payslip);

        return new PayslipResource($payslip->load('payroll'));
    }

    public function pdf(Request $request, Payslip $payslip, Pdf $pdf): Response
    {
        $this->ensureMayRead($request, $payslip);
        $name = "payslip-{$payslip->load('payroll')->payroll->month}-{$payslip->profile['code']}.pdf";

        return response($pdf->render('pdf.payslip', ['payslip' => $payslip]), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=\"{$name}\""]);
    }

    /**
     * What to look at before closing. The month before is always closed by then, unless this is the first one.
     *
     * @param  Collection<int, Payslip>  $payslips
     */
    private function check(string $month, Collection $payslips): array
    {
        $before = Payroll::with('payslips')->where('month', Month::add($month, -1))->first();
        $money = fn (array $change) => ['difference' => Money::format($change['difference'])] + $change;

        return [
            'compared_with' => $before?->month,
            'people' => array_map(fn (array $person) => ['findings' => array_map(
                fn (array $finding) => $finding['code'] === 'changed' ? ['reasons' => array_map($money, $finding['reasons'])] + $money($finding) : $finding,
                $person['findings'],
            )] + $person, (new PayrollCheck)->findings($payslips, $before?->payslips)),
        ];
    }

    /** @return array{Payroll|null, Collection<int, Payslip>} */
    private function load(string $month): array
    {
        $payroll = Payroll::where('month', $month)->first();
        // Without a payroll row, a month before the first one or after this one has nothing to show.
        abort_if(! $payroll && ($month < $this->payroll->nextToClose() || $month > Month::current()), 404);

        return [$payroll, $payroll ? $payroll->payslips()->get()->sortBy('profile.name')->values() : $this->payroll->preview($month)];
    }

    /** Not even a manager reads somebody else's payslip. */
    private function ensureMayRead(Request $request, Payslip $payslip): void
    {
        $user = $request->user()->load('employee');
        abort_unless($user->isHr() || $user->employee?->id === $payslip->employee_id, 404);
    }
}
