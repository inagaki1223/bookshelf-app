<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reviews = [
            [
                'user_email' => 'yamada@example.com',
                'book_isbn'  => '978-4-00-000001-1',
                'title'      => 'とても読みやすい入門書でした！',
                'body'       => '図解が多くて初心者でもスムーズに理解できました。手元に置いて辞書がわりに使いたいです。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'suzuki@example.com',
                'book_isbn'  => '978-4-00-000001-1',
                'title'      => '基礎固めに最適',
                'body'       => '後半の応用例は少し難しかったですが、全体的に丁寧に解説されていて好印象です。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'sato@example.com',
                'book_isbn'  => '978-4-00-000001-1',
                'title'      => 'もう少しサンプルコードが欲しかった',
                'body'       => '概念の理解には役立ちますが、実際に手を動かすコード例がもう少し多いと良かったです。',
                'rating'     => 3,
            ],

            [
                'user_email' => 'tanaka@example.com',
                'book_isbn'  => '978-4-00-000002-8',
                'title'      => '実務で即役に立ちました',
                'body'       => '設計思想の部分が非常にクリアになりました。現場での設計レビューにも使えそうです。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'takahashi@example.com',
                'book_isbn'  => '978-4-00-000002-8',
                'title'      => '読み応え十分の良書',
                'body'       => 'ボリュームがありますが、最後まで飽きずに読めました。中級者以上におすすめです。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'yamada@example.com',
                'book_isbn'  => '978-4-00-000002-8',
                'title'      => '内容は良いが前提知識が必要',
                'body'       => '初学者がいきなり読むと挫折するかもしれません。基本を学んだあとに読むと発見が多いです。',
                'rating'     => 3,
            ],

            [
                'user_email' => 'suzuki@example.com',
                'book_isbn'  => '978-4-00-000003-5',
                'title'      => '概念の図解が素晴らしい',
                'body'       => '文字だけだと理解しにくい抽象的なテーマが、イラストでわかりやすく整理されています。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'sato@example.com',
                'book_isbn'  => '978-4-00-000003-5',
                'title'      => '繰り返し読み返したい一冊',
                'body'       => '1回読むだけでなく、プロジェクトの節目で読み返すことで新しい気づきが得られます。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'tanaka@example.com',
                'book_isbn'  => '978-4-00-000003-5',
                'title'      => '標準的な内容でした',
                'body'       => '期待通りの内容でしたが、他の類似本と比べて特別な目新しさは感じられませんでした。',
                'rating'     => 3,
            ],

            [
                'user_email' => 'takahashi@example.com',
                'book_isbn'  => '978-4-00-000004-2',
                'title'      => 'チーム開発の参考になりました',
                'body'       => 'コミュニケーションや運用ルールについての記述が非常に参考になりました。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'yamada@example.com',
                'book_isbn'  => '978-4-00-000004-2',
                'title'      => '具体的な事例が豊富',
                'body'       => '失敗談も含めたリアルな事例が多く掲載されており、説得力があります。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'suzuki@example.com',
                'book_isbn'  => '978-4-00-000004-2',
                'title'      => 'テンポ良く読めました',
                'body'       => '文章が軽快で、週末の2日間で一気に読み進めることができました。',
                'rating'     => 4,
            ],

            [
                'user_email' => 'sato@example.com',
                'book_isbn'  => '978-4-00-000005-9',
                'title'      => '思考の整理に役立つ',
                'body'       => '普段何気なく行っていた作業を見直す良いきっかけになりました。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'tanaka@example.com',
                'book_isbn'  => '978-4-00-000005-9',
                'title'      => '期待以上のクオリティ',
                'body'       => '目次を見て購入を決めましたが、本文の解説も期待以上に深くて満足です。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'takahashi@example.com',
                'book_isbn'  => '978-4-00-000005-9',
                'title'      => '用語の補足が助かる',
                'body'       => '専門用語の注釈が細かく用意されているため、途中で躓かずに読めました。',
                'rating'     => 4,
            ],

            [
                'user_email' => 'yamada@example.com',
                'book_isbn'  => '978-4-00-000006-6',
                'title'      => '個人的なバイブルになりました',
                'body'       => '何度も読み返しています。特に第3章の解説は必読の価値があります。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'suzuki@example.com',
                'book_isbn'  => '978-4-00-000006-6',
                'title'      => '分かりやすい構成です',
                'body'       => '章ごとに要約がまとめられており、復習しやすい工夫がされています。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'sato@example.com',
                'book_isbn'  => '978-4-00-000006-6',
                'title'      => '可もなく不可もなく',
                'body'       => '網羅性は高いですが、各トピックの掘り下げが少し物足りなく感じました。',
                'rating'     => 3,
            ],

            [
                'user_email' => 'tanaka@example.com',
                'book_isbn'  => '978-4-00-000007-3',
                'title'      => '新しい視点を得られました',
                'body'       => 'これまで意識していなかったアプローチが紹介されており、目から鱗でした。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'takahashi@example.com',
                'book_isbn'  => '978-4-00-000007-3',
                'title'      => '練習問題が充実している',
                'body'       => '各章の末尾にある演習問題を解くことで、理解度がぐっと深まります。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'yamada@example.com',
                'book_isbn'  => '978-4-00-000007-3',
                'title'      => '基本の復習になりました',
                'body'       => '知っている内容も多かったですが、頭の整理にはちょうど良かったです。',
                'rating'     => 3,
            ],

            [
                'user_email' => 'suzuki@example.com',
                'book_isbn'  => '978-4-00-000008-0',
                'title'      => 'イラストがかわいくて親しみやすい',
                'body'       => '堅苦しいテーマですが、親しみやすいデザインのおかげで最後まで読めました。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'sato@example.com',
                'book_isbn'  => '978-4-00-000008-0',
                'title'      => '実践向きの一冊',
                'body'       => '理論に偏らず、明日からの業務にすぐに使えるテクニックが満載です。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'tanaka@example.com',
                'book_isbn'  => '978-4-00-000008-0',
                'title'      => '少しボリュームが少ない',
                'body'       => 'サクッと読める反面、もう少し深い解説まで踏み込んでほしかったです。',
                'rating'     => 3,
            ],

            [
                'user_email' => 'takahashi@example.com',
                'book_isbn'  => '978-4-00-000009-7',
                'title'      => '素晴らしい解説書',
                'body'       => 'つまづきやすいポイントが先回りで解説されていて、ストレスなく読み進められました。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'yamada@example.com',
                'book_isbn'  => '978-4-00-000009-7',
                'title'      => '手元に置きたい1冊',
                'body'       => 'インデックスがしっかりしていて、後から必要な情報を取り出しやすいです。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'suzuki@example.com',
                'book_isbn'  => '978-4-00-000009-7',
                'title'      => '学習のロードマップが明確',
                'body'       => '次に何を学ぶべきかの指針が示されており、モチベーションが上がりました。',
                'rating'     => 4,
            ],

            [
                'user_email' => 'sato@example.com',
                'book_isbn'  => '978-4-00-000010-3',
                'title'      => '買って正解でした',
                'body'       => '悩んでいた課題に対する直接的なヒントが得られました。非常に満足です。',
                'rating'     => 5,
            ],
            [
                'user_email' => 'tanaka@example.com',
                'book_isbn'  => '978-4-00-000010-3',
                'title'      => '全体的にまとまりが良い',
                'body'       => '各テーマの配分が絶妙で、バランス良く知識を吸収できます。',
                'rating'     => 4,
            ],
            [
                'user_email' => 'takahashi@example.com',
                'book_isbn'  => '978-4-00-000010-3',
                'title'      => '入門にはやや難しいかも',
                'body'       => 'コードの解説が少なめなので、完全に初めての方には少しハードルが高い印象です。',
                'rating'     => 3,
            ],

            [
                'user_email' => 'yamada@example.com',
                'book_isbn' => '978-4-00-000011-0',
                'title' => '最新トレンドが把握できる',
                'body' => '業界の最新動向が綺麗に整理されており、キャッチアップに便利でした。',
                'rating' => 5,
            ],
            [
                'user_email' => 'suzuki@example.com',
                'book_isbn' => '978-4-00-000011-0',
                'title' => '読みやすくておすすめ',
                'body' => '図表のセンスが良く、頭にすんなり入ってきます。同僚にも勧めました。',
                'rating' => 4,
            ],
        ];

        foreach ($reviews as $data) {

        $user = User::where('email', $data['user_email'])->first();
            $book = Book::where('isbn', $data['book_isbn'])->first();

            if (!$user || !$book) {
                continue;
            }
            Review::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                ],
                [
                    'title' => $data['title'],
                    'body' => $data['body'],
                    'rating' => $data['rating'],
                ]
            );
        }
    }
}
