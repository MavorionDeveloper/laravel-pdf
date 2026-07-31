<?php

namespace Mavorion\LaravelPdf\Support;

use Spatie\TemporaryDirectory\TemporaryDirectory;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class NodeBrowser
{
    /** @var string|null */
    protected $nodeBinary;

    /** @var string|null */
    protected $npmBinary;

    /** @var string|null */
    protected $nodeModulePath;

    /** @var string */
    protected $includePath = '$PATH:/usr/local/bin';

    /** @var string|null */
    protected $binPath;

    /** @var string */
    protected $html = '';

    /** @var bool */
    protected $noSandbox = false;

    /** @var bool */
    protected $showBackground = false;

    /** @var int */
    protected $timeout = 60;

    /** @var array */
    protected $additionalOptions = [];

    /** @var TemporaryDirectory|null */
    protected $temporaryHtmlDirectory;

    /** @var Process|null */
    protected $lastProcess;

    /**
     * @return static
     */
    public static function html($html)
    {
        $instance = new static;
        $instance->html = $html;

        return $instance;
    }

    /**
     * @return $this
     */
    public function setNodeBinary($nodeBinary)
    {
        $this->nodeBinary = $nodeBinary;

        return $this;
    }

    /**
     * @return $this
     */
    public function setNpmBinary($npmBinary)
    {
        $this->npmBinary = $npmBinary;

        return $this;
    }

    /**
     * @return $this
     */
    public function setIncludePath($includePath)
    {
        $this->includePath = $includePath;

        return $this;
    }

    /**
     * @return $this
     */
    public function setBinPath($binPath)
    {
        $this->binPath = $binPath;

        return $this;
    }

    /**
     * @return $this
     */
    public function setNodeModulePath($nodeModulePath)
    {
        $this->nodeModulePath = $nodeModulePath;

        return $this;
    }

    /**
     * @return $this
     */
    public function setChromePath($executablePath)
    {
        return $this->setOption('executablePath', $executablePath);
    }

    /**
     * @return $this
     */
    public function noSandbox()
    {
        $this->noSandbox = true;

        return $this;
    }

    /**
     * @return $this
     */
    public function showBackground()
    {
        $this->showBackground = true;

        return $this;
    }

    /**
     * @return $this
     */
    public function showBrowserHeaderAndFooter()
    {
        return $this->setOption('displayHeaderFooter', true);
    }

    /**
     * @return $this
     */
    public function headerHtml($html)
    {
        return $this->setOption('headerTemplate', $html);
    }

    /**
     * @return $this
     */
    public function footerHtml($html)
    {
        return $this->setOption('footerTemplate', $html);
    }

    /**
     * @return $this
     */
    public function hideHeader()
    {
        return $this->headerHtml('<p></p>');
    }

    /**
     * @return $this
     */
    public function hideFooter()
    {
        return $this->footerHtml('<p></p>');
    }

    /**
     * @return $this
     */
    public function landscape($landscape = true)
    {
        return $this->setOption('landscape', $landscape);
    }

    /**
     * @return $this
     */
    public function margins($top, $right, $bottom, $left)
    {
        return $this->setOption('margin', [
            'top' => $top.'mm',
            'right' => $right.'mm',
            'bottom' => $bottom.'mm',
            'left' => $left.'mm',
        ]);
    }

    /**
     * @return $this
     */
    public function format($format)
    {
        return $this->setOption('format', $format);
    }

    /**
     * @return $this
     */
    public function paperSize($width, $height)
    {
        return $this
            ->setOption('width', $width.'mm')
            ->setOption('height', $height.'mm');
    }

    /**
     * @return $this
     */
    public function pages($pages)
    {
        return $this->setOption('pageRanges', $pages);
    }

    /**
     * @return $this
     */
    public function waitForFunction($function, $polling = 'raf', $timeout = 0)
    {
        $this->setOption('functionPolling', $polling);
        $this->setOption('functionTimeout', $timeout);

        return $this->setOption('function', $function);
    }

    /**
     * @return $this
     */
    public function setOption($key, $value)
    {
        $this->arraySet($this->additionalOptions, $key, $value);

        return $this;
    }

    public function pdf()
    {
        $command = $this->createPdfCommand();

        $encodedPdf = $this->callBrowser($command);

        return base64_decode($encodedPdf);
    }

    public function savePdf($targetPath)
    {
        $command = $this->createPdfCommand($targetPath);

        $this->callBrowser($command);

        $this->cleanupTemporaryHtmlFile();

        if (! file_exists($targetPath)) {
            throw new ProcessFailedException($this->lastProcess);
        }
    }

    protected function createPdfCommand($targetPath = null)
    {
        $url = $this->createTemporaryHtmlFile();

        $options = [];
        if ($targetPath) {
            $options['path'] = $targetPath;
        }

        $command = $this->createCommand($url, 'pdf', $options);

        if ($this->showBackground) {
            $command['options']['printBackground'] = true;
        }

        return $command;
    }

    protected function createCommand($url, $action, array $options = [])
    {
        $command = compact('url', 'action', 'options');

        $command['options']['args'] = $this->getOptionArgs();

        if (! empty($this->additionalOptions)) {
            $command['options'] = array_merge_recursive($command['options'], $this->additionalOptions);
        }

        return $command;
    }

    protected function getOptionArgs()
    {
        $args = [];

        if ($this->noSandbox) {
            $args[] = '--no-sandbox';
        }

        return $args;
    }

    protected function createTemporaryHtmlFile()
    {
        $this->temporaryHtmlDirectory = (new TemporaryDirectory())->create();

        $temporaryHtmlFile = $this->temporaryHtmlDirectory->path('index.html');
        file_put_contents($temporaryHtmlFile, $this->html);

        return "file://{$temporaryHtmlFile}";
    }

    protected function cleanupTemporaryHtmlFile()
    {
        if ($this->temporaryHtmlDirectory) {
            $this->temporaryHtmlDirectory->delete();
        }
    }

    protected function callBrowser(array $command)
    {
        $fullCommand = $this->getFullCommand($command);

        $process = new Process($fullCommand);
        $process->setTimeout($this->timeout);
        $process->run();

        $this->lastProcess = $process;

        if ($process->isSuccessful()) {
            return rtrim($process->getOutput());
        }

        throw new ProcessFailedException($process);
    }

    protected function getFullCommand(array $command)
    {
        $nodeBinary = $this->nodeBinary ?: 'node';

        $binPath = $this->binPath ?: __DIR__.'/../../bin/browser.js';

        $setIncludePathCommand = "PATH={$this->includePath}";

        $setNodePathCommand = $this->getNodePathCommand($nodeBinary);

        return
            $setIncludePathCommand.' '
            .$setNodePathCommand.' '
            .$nodeBinary.' '
            .escapeshellarg($binPath).' '
            .escapeshellarg(json_encode($command));
    }

    protected function getNodePathCommand($nodeBinary)
    {
        if ($this->nodeModulePath) {
            return "NODE_PATH='{$this->nodeModulePath}'";
        }
        if ($this->npmBinary) {
            return "NODE_PATH=`{$nodeBinary} {$this->npmBinary} root -g`";
        }

        return 'NODE_PATH=`npm root -g`';
    }

    protected function arraySet(array &$array, $key, $value)
    {
        $keys = explode('.', $key);

        while (count($keys) > 1) {
            $segment = array_shift($keys);

            if (! isset($array[$segment]) || ! is_array($array[$segment])) {
                $array[$segment] = [];
            }

            $array = &$array[$segment];
        }

        $array[array_shift($keys)] = $value;

        return $array;
    }
}
