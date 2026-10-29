<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;

class ReviewLikeController extends Controller
{

    public function toggle(Review $review)
    {
        auth()->user()->likedReviews()->toggle($review->id);

        return redirect()->back();
    }
}
