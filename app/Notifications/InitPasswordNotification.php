<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class InitPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $url;
    protected $name;

    /**
     * Create a new notification instance.
     *
     * @param string $url  The signed URL to set password
     * @param string $name User's name
     */
    public function __construct($url, $name)
    {
        $this->url = $url;
        $this->name = $name;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];  // send by email
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Initialize Your Password')
            ->view('emails.password_init', [
                'name' => $this->name,
                'link' => $this->url,
            ]);
    }
    /**
     * Get the array representation of the notification.
     * (Optional, for database or other channels)
     */
    public function toArray($notifiable)
    {
        return [
            'url' => $this->url,
        ];
    }
}
