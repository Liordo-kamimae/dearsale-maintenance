<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @return array<string, array{title: string, lead: string}>
 */
function sale_notes_index(): array
{
    return [
        'how-to-use' => [
            'title' => 'このサイトの使い方',
            'lead' => '開催中の見方、店舗ページ、カレンダーの使い方を短く説明します。',
        ],
        'mega-ec-sales' => [
            'title' => 'メガECのセールの追いかけ方',
            'lead' => '楽天・Amazon・Yahoo!ショッピングなど、大型モールのセール期間の見方です。',
        ],
        'korea-fashion-beauty' => [
            'title' => '韓国コスメ・ファッションのセールの見方',
            'lead' => '韓国系ショップやファッション・美容ECのセール期間を追うときのポイントです。',
        ],
    ];
}
