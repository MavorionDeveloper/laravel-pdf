<?php

namespace Mavorion\LaravelPdf\Support;

use Mavorion\LaravelPdf\Facades\Pdf;
use Mavorion\LaravelPdf\PdfBuilder;

function pdf(string $viewPath = '', array $data = []): PdfBuilder
{
    return Pdf::view($viewPath, $data);
}
