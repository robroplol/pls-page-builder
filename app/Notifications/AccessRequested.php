<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccessRequested extends Notification
{
    public function __construct(
        public string $name,
        public string $email,
        public string $reason,
        public bool $alreadyHasAccount = false,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Access request: {$this->name}")
            ->replyTo($this->email, $this->name)
            ->line('Someone asked for access to PLS Page Builder.')
            ->line("**Name:** {$this->name}")
            ->line("**Email:** {$this->email}")
            ->line('**Why they need access:**')
            ->line($this->reason);

        if ($this->alreadyHasAccount) {
            return $message->line('This email address already has an account. They may have forgotten their password.');
        }

        return $message
            ->action('Invite this person', route('admin.users.create', ['name' => $this->name, 'email' => $this->email]))
            ->line('Reply to this email to answer them directly.');
    }
}
