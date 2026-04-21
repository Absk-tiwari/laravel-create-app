<?php

namespace App\Events;

use App\Models\WebNotification;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class Notification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;
    public $message;
    public $userId;
    /**
     * Create a new event instance.
     */
    public function __construct($msg, $id)
    {
        $this->message = $msg;
        $this->userId = $id;

        $notify = WebNotification::create([
            'user_id'   => $this->userId,
            'content'   => $msg['message'],
            'icon'      => 'mdi mdi-alert',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        $this->message['id'] = $notify->id;

    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */


    public function broadcastOn(): array
    {
        return [ new Channel("user-notification{$this->userId}") ];
    }

    public function broadcastAs()
    {
        return 'UserNotification';
    }

}
