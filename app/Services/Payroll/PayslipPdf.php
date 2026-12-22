<?php

namespace App\Services\Payroll;

use App\Models\Payslip;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * The payslip as a PDF, in the language of the request. mPDF joins Arabic letters and lays the page out from
 * right to left, which DomPDF cannot do. Only the characters used are embedded, so a file stays small.
 */
class PayslipPdf
{
    public function render(Payslip $payslip): string
    {
        $mpdf = new Mpdf([
            'format' => 'A4',
            'margin_left' => 16,
            'margin_right' => 16,
            'margin_top' => 16,
            'margin_bottom' => 20,
            'tempDir' => storage_path('framework/cache'),
            'fontDir' => [resource_path('fonts/pdf'), base_path('vendor/mpdf/mpdf/ttfonts')],
            'fontdata' => [
                // useOTL switches on the font's own rules for joining Arabic letters.
                'document' => ['R' => 'Document-Regular.ttf', 'B' => 'Document-Bold.ttf', 'useOTL' => 0xFF],
            ] + (new FontVariables)->getDefaults()['fontdata'],
            'default_font' => 'document',
            'useSubstitutions' => true, // anything rarer comes from a font that ships with mPDF
            'backupSubsFont' => ['dejavusanscondensed'],
        ]);
        $mpdf->SetDirectionality(app()->getLocale() === 'ar' ? 'rtl' : 'ltr');
        $mpdf->WriteHTML(view('pdf.payslip', ['payslip' => $payslip->loadMissing('payroll')])->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
