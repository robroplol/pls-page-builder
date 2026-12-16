<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitation extends Notification
{
    public function __construct(
        public string $token,
        public ?User $invitedBy = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = route('invitation.show', ['token' => $this->token, 'email' => $notifiable->email]);
        $days = (int) round(config('auth.passwords.invites.expire') / 60 / 24);
        $who = $this->invitedBy ? "{$this->invitedBy->name} has invited you" : 'You have been invited';

        return (new MailMessage)
            ->subject("You're invited to PLS Page Builder")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$who} to PLS Page Builder by Michigan Virtual as {$notifiable->role->label()}.")
            ->action('Set your password', $url)
            ->line("This link expires in {$days} days and can only be used once.")
            ->line('If you weren\'t expecting this invite, you can ignore this email.');
    }
}
