<?php

namespace Database\Seeders;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReadingPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $yamada = User::where('email', 'yamada@example.com')
            ->orWhere('name', '山田太郎')
            ->first()
            ?? User::orderBy('id')->first();

        $suzuki = User::where('email', 'suzuki@example.com')
            ->orWhere('name', '鈴木花子')
            ->first()
            ?? User::where('id', '!=', $yamada?->id)->orderBy('id')->first();

        $books = Book::orderBy('id')->take(6)->get();

        if (! $yamada || ! $suzuki || $books->count() < 6) {
            return;
        }

        $today = Carbon::today();

        $plans = [
            // 1. 山田太郎：3日前リマインダー対象
            [
                'user_id' => $yamada->id,
                'book_id' => $books[0]->id,
                'target_date' => $today->copy()->addDays(3)->toDateString(),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            // 2. 山田太郎：当日リマインダー対象
            [
                'user_id' => $yamada->id,
                'book_id' => $books[1]->id,
                'target_date' => $today->copy()->toDateString(),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            // 3. 山田太郎：バッチで Auto-expire 化 + 3日後再エンゲージメント対象（二重シナリオ）
            [
                'user_id' => $yamada->id,
                'book_id' => $books[2]->id,
                'target_date' => $today->copy()->subDays(3)->toDateString(),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            // 4. 山田太郎：リマインダー対象外（7日後）
            [
                'user_id' => $yamada->id,
                'book_id' => $books[3]->id,
                'target_date' => $today->copy()->addDays(7)->toDateString(),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
            // 5. 山田太郎：完了済み
            [
                'user_id' => $yamada->id,
                'book_id' => $books[4]->id,
                'target_date' => $today->copy()->subDays(10)->toDateString(),
                'status' => ReadingPlanStatus::Completed,
                'completed_at' => $today->copy()->subDays(5),
            ],
            // 6. 鈴木花子：他ユーザー認可テスト用（山田太郎ログイン中に /reading-plans/6/edit 直打ちで 403 確認）
            [
                'user_id' => $suzuki->id,
                'book_id' => $books[5]->id,
                'target_date' => $today->copy()->addDays(5)->toDateString(),
                'status' => ReadingPlanStatus::InProgress,
                'completed_at' => null,
            ],
        ];

        foreach ($plans as $plan) {
            ReadingPlan::create($plan);
        }
    }
}
