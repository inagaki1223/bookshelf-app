<?php

namespace App\Notifications;

use App\Models\ReadingPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReadingPlanReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ReadingPlan $readingPlan,
        public readonly string $timing
    ) {
    }

    /**
     * 通知送信チャネルを指定する
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * データベース保存用の配列を返す
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $bookTitle = $this->readingPlan->book?->title ?? '書籍';
        $targetDate = $this->readingPlan->target_date?->format('Y-m-d') ?? '';

        [$title, $body] = match ($this->timing) {
            'three_days_before' => [
                '目標日の3日前です',
                "「{$bookTitle}」の読書計画（目標日: {$targetDate}）まであと3日です。",
            ],
            'on_due_date' => [
                '本日が目標日です',
                "「{$bookTitle}」の読書計画の目標日（{$targetDate}）を迎えました。",
            ],
            'three_days_after' => [
                '目標日から3日経過しました',
                "「{$bookTitle}」の読書計画（目標日: {$targetDate}）から3日が経過しています。",
            ],
            default => [
                '読書計画リマインダー',
                "「{$bookTitle}」の読書計画を確認してください。",
            ],
        };

        return [
            'timing' => $this->timing,
            'title' => $title,
            'body' => $body,
            'reading_plan_id' => $this->readingPlan->id,
        ];
    }
}
