<?php

namespace App\Notifications;

use App\Models\Solicitud;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SolicitudNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function __construct(
        public readonly Solicitud $solicitud,
        public readonly string $titulo,
        public readonly string $mensaje,
        public readonly string $tipoEvento,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[{$this->solicitud->codigo}] {$this->titulo}")
            ->greeting("Hola, {$notifiable->name}:")
            ->line($this->mensaje)
            ->line("Solicitud: {$this->solicitud->codigo} — {$this->solicitud->titulo}")
            ->line('Por favor ingresa a la plataforma para revisar el detalle.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'solicitud_id' => $this->solicitud->id,
            'codigo' => $this->solicitud->codigo,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'tipo_evento' => $this->tipoEvento,
        ];
    }
}
