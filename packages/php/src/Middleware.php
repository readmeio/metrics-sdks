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
        // Only `constructGroup()` is ever called on the group handler, so accept any class that has it rather than
        // requiring it to formally implement `ReadMe\Handler`.
        if (
            !is_string($apiKey) ||
            !is_string($groupHandler) ||
            !class_exists($groupHandler) ||
            !method_exists($groupHandler, 'constructGroup')
        ) {
            throw new MetricsException(
                'ReadMe metrics is not configured. Set `readme.api_key` and a `readme.group_handler` class with a '
                . 'static `constructGroup()` method, such as one that implements '
                . Handler::class
                . '.'
            );
        }

        // `blacklist` and `whitelist` are the config keys from before they were renamed.
        /** @var mixed $denylist */
        $denylist = config('readme.denylist');
        /** @var mixed $allowlist */
        $allowlist = config('readme.allowlist');

        $this->metrics = new Metrics(
            $apiKey,
            $groupHandler,
            [
                'development_mode' => config('readme.development_mode', false),
                'denylist' => is_array($denylist) ? $denylist : config('readme.blacklist', []),
                'allowlist' => is_array($allowlist) ? $allowlist : config('readme.whitelist', []),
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
