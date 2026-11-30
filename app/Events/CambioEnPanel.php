<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class CambioEnPanel implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public string $connection = 'database';
    public string $queue = 'tiempo-real';

    public function __construct(private string $tipo, private array $canales) {}

    public function broadcastAs(): string
    {
        return $this->tipo;
    }

    public function broadcastOn(): array
    {
        return array_map(fn (string $canal) => new PrivateChannel($canal), $this->canales);
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
