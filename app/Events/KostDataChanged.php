<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KostDataChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $entityType,
        public int $recordId,
        public int $ownerId,
        public ?int $tenantId = null,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('owners.'.$this->ownerId)];

        if ($this->tenantId !== null) {
            $channels[] = new PrivateChannel('tenants.'.$this->tenantId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'kost.data.changed';
    }

    /**
     * Expose only the entity reference; clients reload authorized props.
     *
     * @return array{entityType: string, recordId: int}
     */
    public function broadcastWith(): array
    {
        return [
            'entityType' => $this->entityType,
            'recordId' => $this->recordId,
        ];
    }
}
