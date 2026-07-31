<?php

namespace Mavorion\LaravelPdf;

use Closure;
use Illuminate\Foundation\Bus\PendingDispatch;
use Mavorion\LaravelPdf\Jobs\GeneratePdfJob;

class QueuedPdfResponse
{
    /** @var PendingDispatch */
    protected $dispatch;

    /** @var GeneratePdfJob */
    protected $job;

    public function __construct(PendingDispatch $dispatch, GeneratePdfJob $job)
    {
        $this->dispatch = $dispatch;
        $this->job = $job;
    }

    /**
     * @return $this
     */
    public function then(Closure $callback)
    {
        $this->job->then($callback);

        return $this;
    }

    /**
     * @return $this
     */
    public function catch(Closure $callback)
    {
        $this->job->catch($callback);

        return $this;
    }

    /**
     * @return $this
     */
    public function __call($method, array $parameters)
    {
        call_user_func_array([$this->dispatch, $method], $parameters);

        return $this;
    }
}
