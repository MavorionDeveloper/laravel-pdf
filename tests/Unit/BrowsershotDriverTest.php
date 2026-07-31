<?php

namespace Mavorion\LaravelPdf\Tests\Unit;

use Spatie\Browsershot\Browsershot;
use Mavorion\LaravelPdf\Drivers\BrowsershotDriver;
use Mavorion\LaravelPdf\Drivers\SupportsReadiness;
use Mavorion\LaravelPdf\Exceptions\CouldNotGeneratePdf;
use Mavorion\LaravelPdf\PdfOptions;
use Mavorion\LaravelPdf\Tests\Concerns\InteractsWithPrivates;
use Mavorion\LaravelPdf\Tests\TestCase;

class BrowsershotDriverTest extends TestCase
{
    use InteractsWithPrivates;

    public function test_it_supports_readiness()
    {
        $this->assertInstanceOf(SupportsReadiness::class, new BrowsershotDriver);
    }

    public function test_it_configures_browsershot_to_wait_for_the_readiness_expression()
    {
        $driver = new BrowsershotDriver;

        $options = new PdfOptions;
        $options->waitForReady = 'window.pdfReady === true';
        $options->waitForReadyTimeout = 5000;

        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['<p>hi</p>', null, null, $options]);

        $this->assertSame('window.pdfReady === true', $this->getBrowsershotAdditionalOption($browsershot, 'function'));
        $this->assertSame(5000, $this->getBrowsershotAdditionalOption($browsershot, 'functionTimeout'));
    }

    public function test_it_defaults_the_readiness_timeout_to_30_seconds()
    {
        $driver = new BrowsershotDriver;

        $options = new PdfOptions;
        $options->waitForReady = 'window.pdfReady === true';

        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['<p>hi</p>', null, null, $options]);

        $this->assertSame(30000, $this->getBrowsershotAdditionalOption($browsershot, 'functionTimeout'));
    }

    public function test_it_does_not_configure_a_wait_function_when_readiness_is_not_requested()
    {
        $driver = new BrowsershotDriver;

        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['<p>hi</p>', null, null, new PdfOptions]);

        $this->assertNull($this->getBrowsershotAdditionalOption($browsershot, 'function'));
    }

    /**
     * @dataProvider binaryPathConfigProvider
     */
    public function test_it_applies_binary_path_configurations($configKey, $property, $testPath)
    {
        $driver = new BrowsershotDriver([$configKey => $testPath]);
        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, new PdfOptions]);

        $this->assertSame($testPath, $this->getProperty($browsershot, $property));
    }

    public function binaryPathConfigProvider()
    {
        return [
            ['node_binary', 'nodeBinary', '/test/node'],
            ['npm_binary', 'npmBinary', '/test/npm'],
            ['include_path', 'includePath', '/test/include'],
            ['node_modules_path', 'nodeModulePath', '/test/modules'],
            ['bin_path', 'binPath', '/test/bin'],
        ];
    }

    public function test_it_applies_chrome_path_configuration()
    {
        $driver = new BrowsershotDriver(['chrome_path' => '/test/chrome']);
        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, new PdfOptions]);

        $this->assertSame('/test/chrome', $this->getBrowsershotAdditionalOption($browsershot, 'executablePath'));
    }

    public function test_it_does_not_apply_configuration_when_values_are_null_or_empty()
    {
        $driver = new BrowsershotDriver(['node_binary' => null, 'chrome_path' => '']);
        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, new PdfOptions]);

        $this->assertNull($this->getProperty($browsershot, 'nodeBinary'));
        $this->assertNull($this->getBrowsershotAdditionalOption($browsershot, 'executablePath'));
    }

    public function test_it_applies_no_sandbox_when_enabled()
    {
        $driver = new BrowsershotDriver(['no_sandbox' => true]);
        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, new PdfOptions]);

        $this->assertTrue($this->getProperty($browsershot, 'noSandbox'));
    }

    public function test_it_applies_margins_format_papersize_landscape_and_page_ranges()
    {
        $driver = new BrowsershotDriver;

        $options = new PdfOptions;
        $options->margins = ['top' => 1.0, 'right' => 2.0, 'bottom' => 3.0, 'left' => 4.0, 'unit' => 'mm'];
        $options->format = 'a4';
        $options->orientation = 'Landscape';
        $options->pageRanges = '1-3, 5';

        $browsershot = $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, $options]);

        $this->assertSame('a4', $this->getBrowsershotAdditionalOption($browsershot, 'format'));
        $this->assertTrue($this->getBrowsershotAdditionalOption($browsershot, 'landscape'));
        $this->assertSame('1-3, 5', $this->getBrowsershotAdditionalOption($browsershot, 'pageRanges'));
        $this->assertSame([
            'top' => '1mm',
            'right' => '2mm',
            'bottom' => '3mm',
            'left' => '4mm',
        ], $this->getBrowsershotAdditionalOption($browsershot, 'margin'));
    }

    public function test_margins_with_a_non_mm_unit_throws_because_old_browsershot_only_supports_mm()
    {
        $this->expectException(CouldNotGeneratePdf::class);

        $driver = new BrowsershotDriver;

        $options = new PdfOptions;
        $options->margins = ['top' => 1.0, 'right' => 1.0, 'bottom' => 1.0, 'left' => 1.0, 'unit' => 'in'];

        $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, $options]);
    }

    public function test_scale_throws_because_old_browsershot_does_not_support_it()
    {
        $this->expectException(CouldNotGeneratePdf::class);

        $driver = new BrowsershotDriver;

        $options = new PdfOptions;
        $options->scale = 0.75;

        $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, $options]);
    }

    public function test_tagged_throws_because_old_browsershot_does_not_support_it()
    {
        $this->expectException(CouldNotGeneratePdf::class);

        $driver = new BrowsershotDriver;

        $options = new PdfOptions;
        $options->tagged = true;

        $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, $options]);
    }

    public function test_on_lambda_throws_because_sidecar_browsershot_is_not_php71_compatible()
    {
        $this->expectException(CouldNotGeneratePdf::class);

        $driver = new BrowsershotDriver;
        $driver->onLambda();

        $this->callMethod($driver, 'buildBrowsershot', ['test', null, null, new PdfOptions]);
    }
}
