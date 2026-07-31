<?php

namespace Mavorion\LaravelPdf;

class PdfFactory
{
    /** @var PdfBuilder|null */
    protected static $defaultPdfBuilder;

    public function __construct()
    {
        self::defaultBuilder();
    }

    /**
     * @return PdfBuilder
     */
    public function __call($method, $parameters)
    {
        $builder = clone static::$defaultPdfBuilder;

        return call_user_func_array([$builder, $method], $parameters);
    }

    /**
     * @return PdfBuilder
     */
    public function default()
    {
        $pdfBuilder = new PdfBuilder;

        self::$defaultPdfBuilder = $pdfBuilder;

        return $pdfBuilder;
    }

    /**
     * @return PdfBuilder
     */
    public static function defaultBuilder()
    {
        if (self::$defaultPdfBuilder === null) {
            self::$defaultPdfBuilder = new PdfBuilder;
        }

        return self::$defaultPdfBuilder;
    }

    public static function resetDefaultBuilder()
    {
        self::$defaultPdfBuilder = null;
    }
}
