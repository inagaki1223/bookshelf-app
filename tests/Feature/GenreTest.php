<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_view_genre_pages(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $this->actingAs($user)->get(route('genres.index'))->assertStatus(200);
        $this->actingAs($user)->get(route('genres.create'))->assertStatus(200);
        $this->actingAs($user)->get(route('genres.show', $genre))->assertStatus(200);
        $this->actingAs($user)->get(route('genres.edit', $genre))->assertStatus(200);
    }

    public function test_users_can_create_and_update_genre(): void
    {
        $user = User::factory()->create();

        // 登録
        $storeResponse = $this->actingAs($user)->post(route('genres.store'), [
            'name' => '技術書',
        ]);
        $storeResponse->assertRedirect(route('genres.index'));
        $this->assertDatabaseHas('genres', ['name' => '技術書']);

        $genre = Genre::where('name', '技術書')->first();

        // 重複登録のバリデーション確認
        $this->actingAs($user)->post(route('genres.store'), [
            'name' => '技術書',
        ])->assertSessionHasErrors(['name']);

        // 更新
        $updateResponse = $this->actingAs($user)->put(route('genres.update', $genre), [
            'name' => 'プログラミング',
        ]);
        $updateResponse->assertRedirect(route('genres.index'));
        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => 'プログラミング',
        ]);
    }

    public function test_genre_cannot_be_deleted_when_books_are_attached(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $genre->books()->attach($book->id);

        // 書籍が紐付いている間は削除できずエラーメッセージ付きでリダイレクト
        $response = $this->actingAs($user)->delete(route('genres.destroy', $genre));
        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('genres', ['id' => $genre->id]);

        // 紐付けを解除すれば削除できる
        $genre->books()->detach($book->id);
        $deleteResponse = $this->actingAs($user)->delete(route('genres.destroy', $genre));
        $deleteResponse->assertRedirect(route('genres.index'));
        $deleteResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
    }
}
