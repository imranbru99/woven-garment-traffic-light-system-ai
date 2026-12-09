<?php

namespace App\Notifications;

use App\Models\Alert;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RedFlagAlertNotification extends Notification
{
    use Queueable;

    public function __construct(public Alert $alert) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'mail'];
        if (! empty($notifiable->phone)) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[Woven TLS] {$this->alert->alert_type->getLabel()}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->alert->message)
            ->line("Escalation Level: L{$this->alert->escalation_level}")
            ->action('Open Live Board', url('/admin/live-line-board'));
    }

    public function toSms(object $notifiable): string
    {
        return "[TLS L{$this->alert->escalation_level}] {$this->alert->message}";
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->alert->alert_type->getLabel(),
            'body' => $this->alert->message,
            'alert_id' => $this->alert->id,
            'workstation_id' => $this->alert->workstation_id,
            'line_id' => $this->alert->line_id,
            'escalation_level' => $this->alert->escalation_level,
        ];
    }
}
