<?php

namespace Mavorion\LaravelPdf;

class PdfOptions
{
    /** @var string|null */
    public $format;

    /** @var array|null */
    public $paperSize;

    /** @var array|null */
    public $margins;

    /** @var string|null */
    public $orientation;

    /** @var float|null */
    public $scale;

    /** @var string|null */
    public $pageRanges;

    /** @var bool */
    public $tagged = false;

    /** @var string|null */
    public $waitForReady;

    /** @var int|null */
    public $waitForReadyTimeout;
}
