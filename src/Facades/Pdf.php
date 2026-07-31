<?php

namespace Mavorion\LaravelPdf\Facades;

use Illuminate\Support\Facades\Facade;
use Mavorion\LaravelPdf\FakePdfBuilder;
use Mavorion\LaravelPdf\PdfBuilder;
use Mavorion\LaravelPdf\PdfFactory;

/**
 * @method static string decrypt(string $pathOrContents, string $password)
 *
 * @mixin PdfBuilder
 * @mixin FakePdfBuilder
 */
class Pdf extends Facade
{
    protected static function getFacadeAccessor()
    {
        return PdfFactory::class;
    }

    public static function fake(): FakePdfBuilder
    {
        $fake = new FakePdfBuilder;

        static::swap($fake);

        return $fake;
    }
}
