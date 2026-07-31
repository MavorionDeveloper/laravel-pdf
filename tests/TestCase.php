<?php

namespace Mavorion\LaravelPdf\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Mavorion\LaravelPdf\Facades\Pdf;
use Mavorion\LaravelPdf\PdfFactory;
use Mavorion\LaravelPdf\PdfServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp()
    {
        parent::setUp();

        $this->app['view']->addLocation(__DIR__.'/../workbench/resources/views');

        PdfFactory::resetDefaultBuilder();
    }

    protected function getPackageProviders($app)
    {
        return [PdfServiceProvider::class];
    }

    protected function getPackageAliases($app)
    {
        return [
            'Pdf' => Pdf::class,
        ];
    }
}
