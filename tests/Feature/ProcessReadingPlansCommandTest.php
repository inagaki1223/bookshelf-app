<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Notifications\ReadingPlanReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProcessReadingPlansCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_sends_reminder_and_expires_overdue_reading_plans(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create();

        // 期限切れ（自動失効対象）
        $overduePlan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => ReadingPlanStatus::InProgress,
            'target_date' => now()->subDay()->toDateString(),
        ]);

        // リマインダー対象（期限が近い進行中の計画）
        $reminderPlan = ReadingPlan::factory()->create([
            'user_id' => $otherUser->id,
            'book_id' => $book->id,
            'status' => ReadingPlanStatus::InProgress,
            'target_date' => now()->addDays(3)->toDateString(),
        ]);

        // 完了済み（通知・失効の対象外）
        $completedPlan = ReadingPlan::factory()->completed()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'target_date' => now()->subDay()->toDateString(),
        ]);

        // 日次バッチ実行
        $this->artisan('reading-plans:process')->assertSuccessful();

        // 期限切れ計画が失効ステータスへ更新されること
        $this->assertDatabaseHas('reading_plans', [
            'id' => $overduePlan->id,
            'status' => ReadingPlanStatus::Expired->value,
        ]);

        // 完了済み計画は変更されないこと
        $this->assertDatabaseHas('reading_plans', [
            'id' => $completedPlan->id,
            'status' => ReadingPlanStatus::Completed->value,
        ]);

        // リマインダー通知が対象ユーザーへ送信されること
        Notification::assertSentTo($otherUser, ReadingPlanReminderNotification::class);

        // 対象外のユーザーにはリマインダーが送られないこと
        Notification::assertNotSentTo($user, ReadingPlanReminderNotification::class);
    }
}
