<?php

namespace Mavorion\LaravelPdf\Tests\TestSupport;

use Mavorion\LaravelPdf\Drivers\PdfDriver;
use Mavorion\LaravelPdf\Drivers\SupportsReadiness;
use Mavorion\LaravelPdf\PdfOptions;

class FakeDriver implements PdfDriver, SupportsReadiness
{
    /** @var int */
    public $generateCount = 0;

    /** @var int */
    public $saveCount = 0;

    /** @var PdfOptions|null */
    public $lastOptions;

    /** @var string|null */
    public $lastHtml;

    /** @var string */
    public $content;

    public function __construct($content = '%PDF-fake')
    {
        $this->content = $content;
    }

    public function generatePdf($html, $headerHtml, $footerHtml, PdfOptions $options)
    {
        $this->generateCount++;
        $this->lastOptions = $options;
        $this->lastHtml = $html;

        return $this->content;
    }

    public function savePdf($html, $headerHtml, $footerHtml, PdfOptions $options, $path)
    {
        $this->saveCount++;
        $this->lastOptions = $options;
        $this->lastHtml = $html;

        file_put_contents($path, $this->content);
    }
}
