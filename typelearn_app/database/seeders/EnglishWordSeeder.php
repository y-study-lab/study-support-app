<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\EnglishWord;

class EnglishWordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $words = [
            [
                'word' => 'abandon',
                'meaning' => '放棄する、見捨てる',
                'example_sentence' => 'He decided to abandon his plan.',
            ],
            [
                'word' => 'ability',
                'meaning' => '能力、才能',
                'example_sentence' => 'She has the ability to speak three languages.',
            ],
            [
                'word' => 'absolute',
                'meaning' => '絶対的な、完全な',
                'example_sentence' => 'There is no absolute truth.',
            ],
            [
                'word' => 'accept',
                'meaning' => '受け入れる、承認する',
                'example_sentence' => 'I accept your apology.',
            ],
            [
                'word' => 'access',
                'meaning' => 'アクセス、接近',
                'example_sentence' => 'You need a password to access this system.',
            ],
            [
                'word' => 'achieve',
                'meaning' => '達成する、成し遂げる',
                'example_sentence' => 'We can achieve our goals with hard work.',
            ],
            [
                'word' => 'acknowledge',
                'meaning' => '認める、承認する',
                'example_sentence' => 'I acknowledge my mistake.',
            ],
            [
                'word' => 'acquire',
                'meaning' => '獲得する、習得する',
                'example_sentence' => 'She acquired new skills through training.',
            ],
            [
                'word' => 'adapt',
                'meaning' => '適応する、適合させる',
                'example_sentence' => 'We need to adapt to the new environment.',
            ],
            [
                'word' => 'adequate',
                'meaning' => '適切な、十分な',
                'example_sentence' => 'The preparation was adequate for the exam.',
            ],
        ];

        foreach ($words as $word) {
            EnglishWord::create($word);
        }
    }
}

