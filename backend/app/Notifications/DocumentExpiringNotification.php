<?php

namespace App\Notifications;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentExpiringNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Document $document,
        public int $daysBefore,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $when = $this->daysBefore === 0
            ? 'hari ini'
            : "dalam {$this->daysBefore} hari";

        return (new MailMessage)
            ->subject("Pengingat: {$this->document->title} akan habis masa berlaku")
            ->greeting("Halo {$notifiable->name},")
            ->line("Dokumen \"{$this->document->title}\" akan habis masa berlakunya {$when}, tepatnya pada {$this->document->expiry_date->translatedFormat('d F Y')}.")
            ->line('Segera lakukan perpanjangan agar tidak terkena denda atau kesulitan administrasi.')
            ->salutation('Salam, Arsipku');
    }
}