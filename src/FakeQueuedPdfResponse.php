<?php

namespace Mavorion\LaravelPdf;

use Closure;

class FakeQueuedPdfResponse extends QueuedPdfResponse
{
    public function __construct()
    {
        // No-op: skip parent constructor since we don't need a real PendingDispatch
    }

    /**
     * @return $this
     */
    public function then(Closure $callback)
    {
        return $this;
    }

    /**
     * @return $this
     */
    public function catch(Closure $callback)
    {
        return $this;
    }

    /**
     * @return $this
     */
    public function __call($method, array $parameters)
    {
        return $this;
    }
}
