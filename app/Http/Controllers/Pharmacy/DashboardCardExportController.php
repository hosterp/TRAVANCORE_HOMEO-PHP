<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Services\Pharmacy\DashboardCardExportService;
use App\Services\Pharmacy\WkhtmlToPdf;
use App\Support\Exports\SimpleTableXlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class DashboardCardExportController extends Controller
{
    public function __construct(
        private readonly DashboardCardExportService $exports,
        private readonly WkhtmlToPdf $wkhtmlToPdf,
    ) {}

    public function excel(string $card): Response
    {
        $payload = $this->exports->export($this->validatedKey($card));
        $binary = (new SimpleTableXlsxWriter)->build(
            $payload['title'],
            $payload['headers'],
            $payload['rows'],
            $payload['title'],
        );

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$payload['filename'].'.xlsx"',
        ]);
    }

    public function pdf(Request $request, string $card): View|Response
    {
        $payload = $this->exports->export($this->validatedKey($card));
        $autoPrint = $request->boolean('print');
        $viewData = [
            'title' => $payload['title'],
            'subtitle' => $payload['subtitle'],
            'headers' => $payload['headers'],
            'rows' => $payload['rows'],
            'excelUrl' => route('pharmacy.home.card.excel', ['card' => $payload['key']]),
            'pdfUrl' => route('pharmacy.home.card.pdf', ['card' => $payload['key']]),
            'printUrl' => route('pharmacy.home.card.pdf', ['card' => $payload['key'], 'print' => 1]),
            'autoPrint' => $autoPrint,
        ];

        if ($autoPrint || $request->boolean('html') || $request->boolean('noprint')) {
            return view('pharmacy.dashboard.card-export-print', [...$viewData, 'pdfMode' => false]);
        }

        try {
            $pdf = $this->wkhtmlToPdf->fromHtml(
                view('pharmacy.dashboard.card-export-print', [...$viewData, 'pdfMode' => true])->render(),
                [
                    'page_size' => 'A4',
                    'orientation' => 'Landscape',
                    'margin_top' => '10mm',
                    'margin_bottom' => '10mm',
                    'margin_left' => '8mm',
                    'margin_right' => '8mm',
                    'smart_shrinking' => true,
                    'viewport_size' => '1123x794',
                ],
            );
        } catch (RuntimeException $e) {
            report($e);

            return view('pharmacy.dashboard.card-export-print', [...$viewData, 'pdfMode' => false]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$payload['filename'].'.pdf"',
        ]);
    }

    private function validatedKey(string $card): string
    {
        abort_unless(in_array($card, DashboardCardExportService::KEYS, true), 404);

        return $card;
    }
}
