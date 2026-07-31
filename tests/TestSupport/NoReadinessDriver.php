<?php

namespace Mavorion\LaravelPdf\Tests\TestSupport;

use Mavorion\LaravelPdf\Drivers\PdfDriver;
use Mavorion\LaravelPdf\PdfOptions;

class NoReadinessDriver implements PdfDriver
{
    public function generatePdf($html, $headerHtml, $footerHtml, PdfOptions $options)
    {
        return '%PDF-no-readiness';
    }

    public function savePdf($html, $headerHtml, $footerHtml, PdfOptions $options, $path)
    {
        file_put_contents($path, '%PDF-no-readiness');
    }
}
