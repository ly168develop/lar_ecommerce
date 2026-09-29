<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the customer their order moved; shown in-app (bell) and emailed. */
class OrderStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Order $order, public readonly ?string $note = null)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Đơn hàng {$this->order->code}: {$this->order->status->label()}")
            ->greeting("Xin chào {$this->order->customer_name},")
            ->line("Đơn hàng {$this->order->code} của bạn hiện ở trạng thái: {$this->order->status->label()}.");

        if ($this->note) {
            $mail->line("Ghi chú: {$this->note}");
        }

        return $mail->action('Xem đơn hàng', route('orders.show', $this->order));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'order_code' => $this->order->code,
            'status' => $this->order->status->value,
            'message' => "Đơn hàng {$this->order->code}: {$this->order->status->label()}",
            'note' => $this->note,
            'url' => route('orders.show', $this->order),
        ];
    }
}
