<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TeamBoardNotification extends Notification
{
    use Queueable;

    /**
     * Create a new database notification instance.
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $category = 'info',
        public ?string $url = null,
        public ?string $actorName = null,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'category' => $this->category,
            'url' => $this->url,
            'actor_name' => $this->actorName,
        ];
    }
}
