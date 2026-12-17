<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $code
    ) {}

    /**
     * تحديد قناة إرسال الإشعار.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * تجهيز رسالة البريد الإلكتروني.
     */

    public function toMail(object $notifiable): MailMessage
    {
        $name = $notifiable instanceof \App\Models\User
            ? $notifiable->name
            : 'عميلنا العزيز';

        return (new MailMessage)
            ->subject('تأكيد البريد الإلكتروني - بيت الزلابيا والبرعي')
            ->greeting('مرحبًا ' . $name)
            ->line('شكرًا لتسجيلك في بيت الزلابيا والبرعي.')
            ->line('استخدم رمز التحقق التالي لإكمال إنشاء حسابك:')
            ->line('**' . $this->code . '**')
            ->line('صلاحية هذا الرمز 5 دقائق فقط.')
            ->line('إذا لم تطلب إنشاء حساب، يمكنك تجاهل هذه الرسالة.')
            ->salutation('مع تحيات فريق بيت الزلابيا والبرعي');
    }
}
