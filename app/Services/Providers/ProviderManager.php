<?php

namespace App\Services\Providers;

use App\Exceptions\UnknownChannelException;
use Illuminate\Contracts\Container\Container;

class ProviderManager
{
    public function __construct(private Container $container)
    {
    }

    public function resolve(string $channel): ProviderInterface
    {
        $map = config('notifications.channels', []);

        if (! isset($map[$channel])) {
            throw new UnknownChannelException("No provider registered for channel \"{$channel}\".");
        }

        return $this->container->make($map[$channel]);
    }
}
