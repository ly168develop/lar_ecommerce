<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Helpers\Money;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlaced extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Order $order)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Xác nhận đơn hàng {$this->order->code}")
            ->greeting("Xin chào {$this->order->customer_name},")
            ->line('Cảm ơn bạn đã đặt hàng. Chúng tôi đã nhận được đơn và sẽ liên hệ xác nhận sớm nhất.')
            ->line("Mã đơn: {$this->order->code}");

        foreach ($this->order->items as $item) {
            $mail->line("• {$item->product_name} × {$item->quantity} — ".Money::format($item->line_total));
        }

        return $mail
            ->line('Tổng thanh toán: '.Money::format($this->order->grand_total).' (thanh toán khi nhận hàng)')
            ->action('Xem đơn hàng', route('orders.show', $this->order));
    }
}
