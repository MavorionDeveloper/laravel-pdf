<?php

namespace Mavorion\LaravelPdf;

use Closure;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Assert;

class FakePdfBuilder extends PdfBuilder
{
    /** @var array */
    protected $respondedWithPdf = [];

    /** @var array */
    protected $savedPdfs = [];

    /** @var array */
    protected $queuedPdfs = [];

    public function save($path)
    {
        $this->getHtml();

        $this->savedPdfs[] = [
            'pdf' => clone $this,
            'path' => $path,
        ];

        return $this;
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return Response
     */
    public function toResponse($request)
    {
        $this->respondedWithPdf[] = clone $this;

        return new Response;
    }

    public function assertViewIs($viewName)
    {
        foreach ($this->savedPdfs as $savedPdf) {
            if ($savedPdf['pdf']->viewName === $viewName) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail("Did not save a PDF that uses view `{$viewName}`");
    }

    public function assertViewHas($key, $value = null)
    {
        if ($value === null) {
            foreach ($this->savedPdfs as $savedPdf) {
                if (array_key_exists($key, $savedPdf['pdf']->viewData)) {
                    $this->markAssertionPassed();

                    return;
                }
            }

            Assert::fail("Did not save a PDF that has view data `{$key}`");
        }

        foreach ($this->savedPdfs as $savedPdf) {
            if (! array_key_exists($key, $savedPdf['pdf']->viewData)) {
                continue;
            }

            if ($savedPdf['pdf']->viewData[$key] === $value) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail("Did not save a PDF that has view data `{$key}` with value `{$value}`");
    }

    /**
     * @param  string|callable  $path
     */
    public function assertSaved($path)
    {
        if (is_string($path)) {
            foreach ($this->savedPdfs as $savedPdf) {
                if ($savedPdf['path'] === $path) {
                    $this->markAssertionPassed();

                    return;
                }
            }

            Assert::fail("Did not save a PDF to `{$path}`");
        }

        $callable = $path;
        foreach ($this->savedPdfs as $savedPdf) {
            $result = $callable($savedPdf['pdf'], $savedPdf['path']);

            if ($result === true) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail('Did not save a PDF that matched the expectations');
    }

    /**
     * @param  string|array  $text
     */
    public function assertSee($text)
    {
        Assert::assertNotEmpty($this->savedPdfs, 'No PDF was generated and saved');

        $strings = Arr::wrap($text);

        foreach ($strings as $string) {
            foreach ($this->savedPdfs as $savedPdf) {
                Assert::assertContains((string) $string, $savedPdf['pdf']->html);
            }
        }
    }

    /**
     * @param  string|array  $text
     */
    public function assertDontSee($text)
    {
        Assert::assertNotEmpty($this->savedPdfs, 'No PDF was generated and saved');

        $strings = Arr::wrap($text);

        foreach ($strings as $string) {
            foreach ($this->savedPdfs as $savedPdf) {
                Assert::assertNotContains((string) $string, $savedPdf['pdf']->html);
            }
        }
    }

    public function assertRespondedWithPdf(Closure $expectations)
    {
        Assert::assertNotEmpty($this->respondedWithPdf, 'No PDF was generated and returned as a response');

        foreach ($this->respondedWithPdf as $pdf) {
            $result = $expectations($pdf);

            if ($result === true) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail('Did not respond with a PDF that matched the expectations');
    }

    /**
     * @return FakeQueuedPdfResponse
     */
    public function saveQueued($path, $connection = null, $queue = null)
    {
        $this->getHtml();

        $this->queuedPdfs[] = [
            'pdf' => clone $this,
            'path' => $path,
        ];

        return new FakeQueuedPdfResponse;
    }

    /**
     * @param  string|callable  $path
     */
    public function assertQueued($path)
    {
        if (is_string($path)) {
            foreach ($this->queuedPdfs as $queuedPdf) {
                if ($queuedPdf['path'] === $path) {
                    $this->markAssertionPassed();

                    return;
                }
            }

            Assert::fail("Did not queue a PDF to `{$path}`");
        }

        $callable = $path;
        foreach ($this->queuedPdfs as $queuedPdf) {
            $result = $callable($queuedPdf['pdf'], $queuedPdf['path']);

            if ($result === true) {
                $this->markAssertionPassed();

                return;
            }
        }

        Assert::fail('Did not queue a PDF that matched the expectations');
    }

    /**
     * @param  string|callable|null  $path
     */
    public function assertNotQueued($path = null)
    {
        if ($path === null) {
            Assert::assertEmpty($this->queuedPdfs, 'A PDF was queued unexpectedly');

            $this->markAssertionPassed();

            return;
        }

        if (is_string($path)) {
            foreach ($this->queuedPdfs as $queuedPdf) {
                if ($queuedPdf['path'] === $path) {
                    Assert::fail("A PDF was queued to `{$path}` unexpectedly");
                }
            }

            $this->markAssertionPassed();

            return;
        }

        $callable = $path;
        foreach ($this->queuedPdfs as $queuedPdf) {
            $result = $callable($queuedPdf['pdf'], $queuedPdf['path']);

            if ($result === true) {
                Assert::fail('A queued PDF matched the expectations unexpectedly');
            }
        }

        $this->markAssertionPassed();
    }

    protected function markAssertionPassed()
    {
        Assert::assertTrue(true);
    }
}
