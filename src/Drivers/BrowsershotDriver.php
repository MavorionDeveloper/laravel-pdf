<?php

namespace Mavorion\LaravelPdf\Drivers;

use Spatie\Browsershot\Browsershot;
use Mavorion\LaravelPdf\Enums\Orientation;
use Mavorion\LaravelPdf\Exceptions\CouldNotGeneratePdf;
use Mavorion\LaravelPdf\PdfOptions;

class BrowsershotDriver implements PdfDriver, SupportsReadiness
{
    /** @var array */
    protected $config;

    /** @var bool */
    protected $onLambda = false;

    public function __construct(array $config = [])
    {
        if (! class_exists(Browsershot::class)) {
            throw CouldNotGeneratePdf::browsershotNotInstalled();
        }

        $this->config = $config;
    }

    /**
     * @return $this
     */
    public function onLambda($onLambda = true)
    {
        $this->onLambda = $onLambda;

        return $this;
    }

    /**
     * @return string
     */
    public function generatePdf($html, $headerHtml, $footerHtml, PdfOptions $options)
    {
        $browsershot = $this->buildBrowsershot($html, $headerHtml, $footerHtml, $options);

        return $browsershot->pdf();
    }

    public function savePdf($html, $headerHtml, $footerHtml, PdfOptions $options, $path)
    {
        $browsershot = $this->buildBrowsershot($html, $headerHtml, $footerHtml, $options);

        $browsershot->save($path);
    }

    /**
     * @return Browsershot
     */
    protected function buildBrowsershot($html, $headerHtml, $footerHtml, PdfOptions $options)
    {
        if ($this->onLambda) {
            // wnx/sidecar-browsershot has no PHP 7.1-compatible release, so
            // running Browsershot on AWS Lambda is not supported on this branch.
            throw CouldNotGeneratePdf::onLambdaNotSupported();
        }

        $browsershot = Browsershot::html($html);

        $browsershot->showBackground();

        if ($headerHtml || $footerHtml) {
            $browsershot->showBrowserHeaderAndFooter();

            if (! $headerHtml) {
                $browsershot->hideHeader();
            }

            if (! $footerHtml) {
                $browsershot->hideFooter();
            }

            if ($headerHtml) {
                $browsershot->headerHtml($headerHtml);
            }

            if ($footerHtml) {
                $browsershot->footerHtml($footerHtml);
            }
        }

        if ($options->margins) {
            $unit = isset($options->margins['unit']) ? $options->margins['unit'] : 'mm';
            if ($unit !== 'mm') {
                $this->guardAgainstUnsupportedOption('margins with a unit other than mm');
            }

            $browsershot->margins(
                $options->margins['top'],
                $options->margins['right'],
                $options->margins['bottom'],
                $options->margins['left']
            );
        }

        if ($options->format) {
            $browsershot->format($options->format);
        }

        if ($options->paperSize) {
            $unit = isset($options->paperSize['unit']) ? $options->paperSize['unit'] : 'mm';
            if ($unit !== 'mm') {
                $this->guardAgainstUnsupportedOption('paperSize with a unit other than mm');
            }

            $browsershot->paperSize($options->paperSize['width'], $options->paperSize['height']);
        }

        if ($options->orientation === Orientation::Landscape) {
            $browsershot->landscape();
        }

        if ($options->scale !== null) {
            $this->guardAgainstUnsupportedOption('scale');
        }

        if ($options->pageRanges !== null) {
            $browsershot->pages($options->pageRanges);
        }

        if ($options->tagged) {
            $this->guardAgainstUnsupportedOption('tagged');
        }

        if ($options->waitForReady !== null) {
            $browsershot->waitForFunction($options->waitForReady, null, $options->waitForReadyTimeout ?: 30000);
        }

        $this->applyConfigurationDefaults($browsershot);

        return $browsershot;
    }

    protected function guardAgainstUnsupportedOption($option)
    {
        throw CouldNotGeneratePdf::browsershotOptionNotSupported($option);
    }

    protected function applyConfigurationDefaults(Browsershot $browsershot)
    {
        $nodeBinary = isset($this->config['node_binary']) ? $this->config['node_binary'] : null;
        if ($nodeBinary) {
            $browsershot->setNodeBinary($nodeBinary);
        }

        $npmBinary = isset($this->config['npm_binary']) ? $this->config['npm_binary'] : null;
        if ($npmBinary) {
            $browsershot->setNpmBinary($npmBinary);
        }

        $includePath = isset($this->config['include_path']) ? $this->config['include_path'] : null;
        if ($includePath) {
            $browsershot->setIncludePath($includePath);
        }

        $chromePath = isset($this->config['chrome_path']) ? $this->config['chrome_path'] : null;
        if ($chromePath) {
            $browsershot->setChromePath($chromePath);
        }

        $nodeModulesPath = isset($this->config['node_modules_path']) ? $this->config['node_modules_path'] : null;
        if ($nodeModulesPath) {
            $browsershot->setNodeModulePath($nodeModulesPath);
        }

        $binPath = isset($this->config['bin_path']) ? $this->config['bin_path'] : null;
        if ($binPath) {
            $browsershot->setBinPath($binPath);
        }

        if (! empty($this->config['no_sandbox'])) {
            $browsershot->noSandbox();
        }
    }
}
