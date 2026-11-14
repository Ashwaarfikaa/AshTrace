<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * In-app (database) notification about a shipment. E-mail delivery is an optional
 * advanced feature enabled with CARGOTRACE_MAIL_NOTIFICATIONS=true.
 */
class ShipmentAlert extends Notification
{
    /**
     * @param  array{kind:string,title:string,message:string,level:string,shipment_id:int,shipment_number:string}  $payload
     */
    public function __construct(public array $payload) {}

    public function via(object $notifiable): array
    {
        return config('cargotrace.notifications.mail') ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[CargoTrace] '.$this->payload['title'])
            ->line($this->payload['message'])
            ->action('Open shipment', route('shipments.show', $this->payload['shipment_id']));
    }
}
