<?php

namespace App\Console\Commands;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Notifications\ReadingPlanReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class ProcessReadingPlansCommand extends Command
{
    protected $signature = 'reading-plans:process';

    protected $description = '期限切れ読書計画の自動失効とリマインダー通知を実行する';

    public function handle(): int
    {
        $today = CarbonImmutable::today();

        // 1. 期限切れ計画の自動失効
        $expiredCount = ReadingPlan::query()
            ->where('status', ReadingPlanStatus::InProgress)
            ->whereDate('target_date', '<', $today)
            ->update([
                'status' => ReadingPlanStatus::Expired,
            ]);

        // 2. 3タイミングのリマインダー通知
        $timings = [
            'three_days_before' => $today->addDays(3),
            'on_due_date' => $today,
            'three_days_after' => $today->subDays(3),
        ];

        $sentCount = 0;

        foreach ($timings as $timing => $targetDate) {
            $plans = ReadingPlan::query()
                ->with(['user', 'book'])
                ->where('status', '!=', ReadingPlanStatus::Completed)
                ->whereDate('target_date', $targetDate)
                ->get();

            foreach ($plans as $plan) {
                if (! $plan->user) {
                    continue;
                }

                $alreadySent = $plan->user->notifications()
                    ->where('type', ReadingPlanReminderNotification::class)
                    ->where('data->reading_plan_id', $plan->id)
                    ->where('data->timing', $timing)
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                $plan->user->notify(new ReadingPlanReminderNotification($plan, $timing));
                $sentCount++;
            }
        }

        $this->info("失効更新: {$expiredCount}件 / リマインダー送信: {$sentCount}件");

        return self::SUCCESS;
    }
}
