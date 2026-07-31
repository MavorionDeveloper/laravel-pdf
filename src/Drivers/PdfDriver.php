<?php

namespace Mavorion\LaravelPdf\Drivers;

use Mavorion\LaravelPdf\PdfOptions;

interface PdfDriver
{
    /**
     * @param  string  $html
     * @param  string|null  $headerHtml
     * @param  string|null  $footerHtml
     * @return string
     */
    public function generatePdf($html, $headerHtml, $footerHtml, PdfOptions $options);

    /**
     * @param  string  $html
     * @param  string|null  $headerHtml
     * @param  string|null  $footerHtml
     * @param  string  $path
     * @return void
     */
    public function savePdf($html, $headerHtml, $footerHtml, PdfOptions $options, $path);
}
