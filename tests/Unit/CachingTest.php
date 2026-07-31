<?php

namespace Mavorion\LaravelPdf\Tests\Unit;

use Illuminate\Support\Facades\Cache;
use Mavorion\LaravelPdf\Caching\DefaultPdfCache;
use Mavorion\LaravelPdf\Caching\PdfCache;
use Mavorion\LaravelPdf\Facades\Pdf;
use Mavorion\LaravelPdf\Tests\TestCase;
use Mavorion\LaravelPdf\Tests\TestSupport\FakeDriver;

class CachingTest extends TestCase
{
    protected function setUp()
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_it_does_not_cache_by_default()
    {
        $driver = new FakeDriver;

        Pdf::html('<p>hi</p>')->setDriver($driver)->base64();
        Pdf::html('<p>hi</p>')->setDriver($driver)->base64();

        $this->assertSame(2, $driver->generateCount);
    }

    public function test_it_caches_generated_content_across_renders()
    {
        $driver = new FakeDriver;

        $first = Pdf::html('<p>hi</p>')->setDriver($driver)->cache()->base64();
        $second = Pdf::html('<p>hi</p>')->setDriver($driver)->cache()->base64();

        $this->assertSame(1, $driver->generateCount);
        $this->assertSame($first, $second);
    }

    public function test_it_uses_a_separate_cache_entry_when_the_html_differs()
    {
        $driver = new FakeDriver;

        Pdf::html('<p>one</p>')->setDriver($driver)->cache()->base64();
        Pdf::html('<p>two</p>')->setDriver($driver)->cache()->base64();

        $this->assertSame(2, $driver->generateCount);
    }

    public function test_it_shares_a_cache_entry_when_a_custom_key_is_given()
    {
        $driver = new FakeDriver;

        Pdf::html('<p>one</p>')->setDriver($driver)->cache(null, 'shared')->base64();
        Pdf::html('<p>two</p>')->setDriver($driver)->cache(null, 'shared')->base64();

        $this->assertSame(1, $driver->generateCount);
    }

    public function test_it_serves_a_cached_pdf_when_saving_to_a_path()
    {
        $driver = new FakeDriver('%PDF-cached');
        $path = getTempPath('cached.pdf');

        Pdf::html('<p>hi</p>')->setDriver($driver)->cache()->save($path);
        Pdf::html('<p>hi</p>')->setDriver($driver)->cache()->save($path);

        $this->assertSame(1, $driver->generateCount);
        $this->assertSame(0, $driver->saveCount);
        $this->assertSame('%PDF-cached', file_get_contents($path));
    }

    public function test_it_caches_for_a_day_by_default()
    {
        $this->assertSame(60 * 60 * 24, config('laravel-pdf.cache.ttl'));
    }

    public function test_it_caches_automatically_when_enabled_in_config()
    {
        config()->set('laravel-pdf.cache.automatic', true);

        $driver = new FakeDriver;

        Pdf::html('<p>hi</p>')->setDriver($driver)->base64();
        Pdf::html('<p>hi</p>')->setDriver($driver)->base64();

        $this->assertSame(1, $driver->generateCount);
    }

    public function test_it_can_opt_out_of_automatic_caching_with_dontcache()
    {
        config()->set('laravel-pdf.cache.automatic', true);

        $driver = new FakeDriver;

        Pdf::html('<p>hi</p>')->setDriver($driver)->dontCache()->base64();
        Pdf::html('<p>hi</p>')->setDriver($driver)->dontCache()->base64();

        $this->assertSame(2, $driver->generateCount);
    }

    public function test_it_accepts_a_datetime_as_a_lifetime()
    {
        $driver = new FakeDriver;

        Pdf::html('<p>hi</p>')->setDriver($driver)->cache(now()->addHour())->base64();
        Pdf::html('<p>hi</p>')->setDriver($driver)->cache(now()->addHour())->base64();

        $this->assertSame(1, $driver->generateCount);
    }

    public function test_it_honors_an_expired_lifetime_by_regenerating()
    {
        $driver = new FakeDriver;

        Pdf::html('<p>hi</p>')->setDriver($driver)->cache(now()->subMinute())->base64();
        Pdf::html('<p>hi</p>')->setDriver($driver)->cache(now()->subMinute())->base64();

        $this->assertSame(2, $driver->generateCount);
    }

    public function test_it_uses_the_cache_implementation_bound_in_the_container()
    {
        $override = new class implements PdfCache
        {
            public function remember($fingerprint, $key, $ttl, \Closure $generate)
            {
                return 'overridden-content';
            }
        };

        app()->instance(PdfCache::class, $override);

        $driver = new FakeDriver;

        $content = Pdf::html('<p>hi</p>')->setDriver($driver)->cache()->base64();

        $this->assertSame('overridden-content', base64_decode($content));
        $this->assertSame(0, $driver->generateCount);
    }

    public function test_default_pdf_cache_is_the_default_binding()
    {
        $this->assertInstanceOf(DefaultPdfCache::class, app(PdfCache::class));
    }

    public function test_default_pdf_cache_generates_on_a_miss_and_reuses_on_a_hit()
    {
        $cache = new DefaultPdfCache;
        $calls = 0;

        $generate = function () use (&$calls) {
            $calls++;

            return "%PDF-{$calls}";
        };

        $first = $cache->remember('fingerprint-a', null, null, $generate);
        $second = $cache->remember('fingerprint-a', null, null, $generate);

        $this->assertSame('%PDF-1', $first);
        $this->assertSame('%PDF-1', $second);
        $this->assertSame(1, $calls);
    }

    public function test_default_pdf_cache_round_trips_binary_content()
    {
        $cache = new DefaultPdfCache;
        $binary = random_bytes(2048);

        $result = $cache->remember('binary', null, null, function () use ($binary) {
            return $binary;
        });

        $this->assertSame($binary, $result);
    }

    public function test_default_pdf_cache_stores_content_under_the_configured_prefix()
    {
        config()->set('laravel-pdf.cache.prefix', 'custom-prefix');

        $cache = new DefaultPdfCache;
        $cache->remember('fingerprint-a', null, null, function () {
            return '%PDF';
        });

        $this->assertTrue(Cache::has('custom-prefix:'.sha1('fingerprint-a')));
    }
}
