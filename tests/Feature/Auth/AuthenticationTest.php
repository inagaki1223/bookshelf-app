<?php

namespace Tests\Feature\Auth;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 公開ルート（書籍一覧・書籍詳細・ランキング）は未ログインでも閲覧できる
     */
    public function test_guests_can_access_public_routes(): void
    {
        $book = Book::factory()->create();

        $this->get(route('books.index'))->assertStatus(200);
        $this->get(route('books.show', $book))->assertStatus(200);
        $this->get(route('ranking.index'))->assertStatus(200);
    }

    /**
     * 認証必須ルートへ未ログインでアクセスするとログイン画面へリダイレクトされる
     */
    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        // ジャンル管理
        $this->get(route('genres.index'))->assertRedirect('/login');
        $this->get(route('genres.create'))->assertRedirect('/login');
        $this->post(route('genres.store'), ['name' => 'テスト'])->assertRedirect('/login');
        $this->get(route('genres.edit', $genre))->assertRedirect('/login');

        // 書籍作成・編集・削除
        $this->get(route('books.create'))->assertRedirect('/login');
        $this->post(route('books.store'), [])->assertRedirect('/login');
        $this->get(route('books.edit', $book))->assertRedirect('/login');
        $this->delete(route('books.destroy', $book))->assertRedirect('/login');

        // レビュー投稿・編集・削除
        $this->post(route('reviews.store', $book), [])->assertRedirect('/login');
        $this->get(route('reviews.edit', $review))->assertRedirect('/login');
        $this->put(route('reviews.update', $review), [])->assertRedirect('/login');
        $this->delete(route('reviews.destroy', $review))->assertRedirect('/login');

        // お気に入り・いいね
        $this->get(route('favorites.index'))->assertRedirect('/login');
        $this->post(route('favorites.toggle', $book))->assertRedirect('/login');
        $this->post(route('reviews.like', $review))->assertRedirect('/login');
    }

    public function test_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
        ]);
    }

    public function test_users_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
        $this->assertGuest();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect();

        $logoutResponse = $this->post('/logout');
        $this->assertGuest();
        $logoutResponse->assertRedirect();
    }

    public function test_authenticated_users_are_redirected_from_guest_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect();
        $this->actingAs($user)->get('/register')->assertRedirect();
    }
}
