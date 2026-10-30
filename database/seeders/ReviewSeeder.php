<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $books = Book::all();

        // ユーザーまたは書籍が存在しない場合は処理しない
        if ($users->isEmpty() || $books->isEmpty()) {
            return;
        }

        // レビュー用ダミーコメントテンプレート
        $comments = [
            5 => [
                '大変勉強になりました。何度も読み返したい名著です！',
                '図解が分かりやすく、初心者でもスラスラ読めました。最高の一冊です。',
                '期待以上の内容でした！実践的なコード例が多く非常に役立ちました。',
                '構成が素晴らしく、最後まで集中して読めました。非常におすすめです。',
            ],
            4 => [
                '全体的に分かりやすく、スムーズに理解できました。満足しています。',
                '実務で役立つノウハウが詰まっています。手元に置いておきたい一冊です。',
                '要点が綺麗に整理されており、知識の再確認にぴったりでした。',
                '少し難しい部分もありましたが、解説が丁寧で理解を深められました。',
            ],
            3 => [
                '基本的な内容は網羅されていますが、もう少し応用例があると良かったです。',
                '入門書としては良いですが、経験者には物足りないかもしれません。',
                '内容は悪くないですが、図解がもう少し多いとより理解しやすいと感じました。',
            ],
        ];

        // 各書籍に配分するレビュー件数（計32件になるよう11冊に配分）
        // 3件×8冊 + 4件x2冊 + 2件x1冊 = 32件
        $reviewCountsPerBook = [3, 4, 3, 3, 2, 4, 3, 3, 3, 2, 2];

        $reviewIndex = 0;

        foreach ($books as $bIndex => $book) {
            $count = $reviewCountsPerBook[$bIndex % count($reviewCountsPerBook)];

            // ユーザーをシャッフルして重複評価を防止
            $shuffledUsers = $users->shuffle();

            for ($i = 0; $i < $count; $i++) {
                $user = $shuffledUsers[$i % $shuffledUsers->count()];

                // 評価を 3〜5 で順次割り当て
                $rating = [5, 4, 3, 5, 4][$reviewIndex % 5];
                $commentList = $comments[$rating];
                $comment = $commentList[$i % count($commentList)];

                Review::create([
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'rating' => $rating,
                    'comment' => $comment,
                ]);

                $reviewIndex++;
            }
        }
    }
}
