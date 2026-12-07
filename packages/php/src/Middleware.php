<?php

namespace ReadMe;

class Middleware
{
    private Metrics $metrics;

    public function __construct()
    {
        /** @var mixed $apiKey */
        $apiKey = config('readme.api_key');
        /** @var mixed $groupHandler */
        $groupHandler = config('readme.group_handler');
        if (!is_string($apiKey) || !is_string($groupHandler) || !is_a($groupHandler, Handler::class, true)) {
            throw new MetricsException(
                'ReadMe metrics is not configured. Set `readme.api_key` and a `readme.group_handler` that implements '
                . Handler::class
                . '.'
            );
        }

        $this->metrics = new Metrics(
            $apiKey,
            $groupHandler,
            [
                'development_mode' => config('readme.development_mode', false),
                'blacklist' => config('readme.blacklist', []),
                'whitelist' => config('readme.whitelist', []),
                'base_log_url' => config('readme.base_log_url'),
            ]
        );
    }

    public function handle(\Illuminate\Http\Request $request, \Closure $next): mixed
    {
        return $next($request);
    }

    /**
     * @throws \ReadMe\MetricsException
     */
    public function terminate(
        \Illuminate\Http\Request $request,
        \Symfony\Component\HttpFoundation\Response $response
    ): void {
        $this->metrics->track($request, $response);
    }
}
