<?php

namespace Mavorion\LaravelPdf\Tests\Unit;

use Mavorion\LaravelPdf\Exceptions\CouldNotGeneratePdf;
use Mavorion\LaravelPdf\Facades\Pdf;
use Mavorion\LaravelPdf\Tests\Concerns\InteractsWithPrivates;
use Mavorion\LaravelPdf\Tests\TestCase;
use Mavorion\LaravelPdf\Tests\TestSupport\FakeDriver;
use Mavorion\LaravelPdf\Tests\TestSupport\NoReadinessDriver;

class ReadinessTest extends TestCase
{
    use InteractsWithPrivates;

    public function test_it_does_not_wait_for_readiness_by_default()
    {
        $builder = Pdf::html('<p>hi</p>');

        $options = $this->callMethod($builder, 'buildOptions');

        $this->assertNull($options->waitForReady);
    }

    public function test_it_waits_for_the_default_readiness_flag()
    {
        $builder = Pdf::html('<p>hi</p>')->waitUntilReady();

        $options = $this->callMethod($builder, 'buildOptions');

        $this->assertSame('window.pdfReady === true', $options->waitForReady);
    }

    public function test_it_waits_for_a_custom_readiness_expression_with_a_timeout()
    {
        $builder = Pdf::html('<p>hi</p>')->waitUntilReady('window.ready', 5000);

        $options = $this->callMethod($builder, 'buildOptions');

        $this->assertSame('window.ready', $options->waitForReady);
        $this->assertSame(5000, $options->waitForReadyTimeout);
    }

    public function test_it_passes_the_readiness_expression_to_a_supporting_driver()
    {
        $driver = new FakeDriver;

        Pdf::html('<p>hi</p>')->setDriver($driver)->waitUntilReady()->base64();

        $this->assertSame('window.pdfReady === true', $driver->lastOptions->waitForReady);
    }

    public function test_it_throws_when_the_active_driver_does_not_support_readiness()
    {
        $this->expectException(CouldNotGeneratePdf::class);
        $this->expectExceptionMessageRegExp('/does not support waiting for readiness/');

        Pdf::html('<p>hi</p>')->setDriver(new NoReadinessDriver)->waitUntilReady()->base64();
    }
}
