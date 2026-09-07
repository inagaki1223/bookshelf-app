<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $allUsers = User::all();
        $allReviews = Review::all();

        if ($allUsers->isEmpty() || $allReviews->isEmpty()) {
            return;
        }

        foreach ($allReviews as $review) {
            $availableUsers = $allUsers->except($review->user_id);

            $likeCount = rand(0, 3);

            if ($likeCount > 0) {
                $likerIds = $availableUsers
                    ->random(min($likeCount, $availableUsers->count()))
                    ->pluck('id');
                $review->likedByUsers()->syncWithoutDetaching($likerIds);
            }
        }
    }
}
