<?php

namespace Tests\Feature;

use App\Enums\ReadingPlanStatus;
use App\Models\Book;
use App\Models\ReadingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_reading_plans(): void
    {
        $response = $this->get(route('reading-plans.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_can_create_update_target_date_complete_and_delete_own_reading_plan(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        // 作成（book_id と target_date が必須）
        $createResponse = $this->actingAs($user)->post(route('reading-plans.store'), [
            'book_id' => $book->id,
            'target_date' => now()->addDays(10)->toDateString(),
        ]);
        $createResponse->assertRedirect(route('reading-plans.index'));
        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $plan = ReadingPlan::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->firstOrFail();

        // 期限変更（UpdateReadingPlanRequest は target_date 必須）
        $newTargetDate = now()->addDays(20)->toDateString();
        $updateResponse = $this->actingAs($user)->put(route('reading-plans.update', $plan), [
            'target_date' => $newTargetDate,
        ]);
        $updateResponse->assertRedirect(route('reading-plans.index'));
        $this->assertDatabaseHas('reading_plans', [
            'id' => $plan->id,
            'target_date' => $newTargetDate,
        ]);

        // 完了処理
        $completeResponse = $this->actingAs($user)->patch(route('reading-plans.complete', $plan));
        $completeResponse->assertRedirect();
        $this->assertDatabaseHas('reading_plans', [
            'id' => $plan->id,
            'status' => ReadingPlanStatus::Completed->value,
        ]);

        // 削除
        $deleteResponse = $this->actingAs($user)->delete(route('reading-plans.destroy', $plan));
        $deleteResponse->assertRedirect(route('reading-plans.index'));
        $this->assertDatabaseMissing('reading_plans', [
            'id' => $plan->id,
        ]);
    }

    public function test_validation_fails_when_creating_or_updating_with_invalid_data(): void
    {
        $user = User::factory()->create();
        $plan = ReadingPlan::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post(route('reading-plans.store'), [
                'book_id' => 999999,
                'target_date' => 'not-a-date',
            ])
            ->assertSessionHasErrors(['book_id', 'target_date']);

        $this->actingAs($user)
            ->put(route('reading-plans.update', $plan), [
                'target_date' => '',
            ])
            ->assertSessionHasErrors(['target_date']);
    }

    public function test_other_user_cannot_update_complete_or_delete_someone_elses_reading_plan(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $plan = ReadingPlan::factory()->create([
            'user_id' => $owner->id,
            'target_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->actingAs($otherUser)
            ->put(route('reading-plans.update', $plan), [
                'target_date' => now()->addDays(30)->toDateString(),
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patch(route('reading-plans.complete', $plan))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete(route('reading-plans.destroy', $plan))
            ->assertForbidden();
    }

    public function test_user_can_view_reading_plan_index_create_and_edit_pages(): void
    {
        $user = User::factory()->create();
        $plan = ReadingPlan::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('reading-plans.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('reading-plans.create'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('reading-plans.edit', $plan))
            ->assertOk();
    }
}
