<?php

namespace Mavorion\LaravelPdf\Caching;

use Closure;

interface PdfCache
{
    /**
     * Return the cached PDF content for the given render, generating and
     * storing it first when it is not cached yet.
     *
     * @param  string  $fingerprint  A string uniquely describing the render inputs.
     * @param  string|null  $key  A user-supplied cache key that overrides the fingerprint.
     * @param  \DateTimeInterface|\DateInterval|int|null  $ttl  The lifetime in seconds (or as a date/interval), or null to cache forever.
     * @param  Closure  $generate  Generates the (post-processed) PDF content.
     * @return string
     */
    public function remember($fingerprint, $key, $ttl, Closure $generate);
}
