@php
    $exportKey = $exportKey ?? null;
    $showExcel = ($showExcel ?? true) === true;
    $showPdf = ($showPdf ?? true) === true;
    $showPrint = ($showPrint ?? false) === true;
    $excelUrl = $excelUrl ?? ($exportKey && $showExcel ? route('pharmacy.home.card.excel', ['card' => $exportKey]) : null);
    $pdfUrl = $pdfUrl ?? ($exportKey && $showPdf ? route('pharmacy.home.card.pdf', ['card' => $exportKey]) : null);
    $printUrl = $printUrl ?? ($exportKey && $showPrint ? route('pharmacy.home.card.pdf', ['card' => $exportKey, 'print' => 1]) : null);
@endphp
@if ($excelUrl || $pdfUrl || $printUrl)
    <div class="tree-export-actions">
        @if ($excelUrl)
            <a class="btn-primary tree-export-btn tree-export-excel" href="{{ $excelUrl }}">
                <i class="fa fa-file-excel-o" aria-hidden="true"></i> Excel
            </a>
        @endif
        @if ($pdfUrl)
            <a class="btn-primary tree-export-btn tree-export-pdf" href="{{ $pdfUrl }}" target="_blank" rel="noopener">
                <i class="fa fa-file-pdf-o" aria-hidden="true"></i> PDF
            </a>
        @endif
        @if ($printUrl)
            <a class="btn-primary tree-export-btn tree-export-print" href="{{ $printUrl }}" target="_blank" rel="noopener">
                <i class="fa fa-print" aria-hidden="true"></i> Print
            </a>
        @endif
    </div>
@endif
