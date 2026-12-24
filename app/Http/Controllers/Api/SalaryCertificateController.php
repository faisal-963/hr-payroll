<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Support\Month;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** A letter for a bank or an embassy that confirms what somebody works as and earns. */
class SalaryCertificateController extends Controller
{
    public function __invoke(Request $request, Employee $employee, Pdf $pdf): Response
    {
        $data = $request->validate(['addressed_to' => ['nullable', 'string', 'max:150']]);
        $employee->load(['position.department', 'salaries']);

        $file = $pdf->render('pdf.salary-certificate', [
            'employee' => $employee,
            'salary' => $employee->salaryIn(Month::current()),
            'addressedTo' => $data['addressed_to'] ?? __('messages.certificate.to_whom'),
        ]);

        return response($file, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=\"salary-certificate-{$employee->code}.pdf\""]);
    }
}
