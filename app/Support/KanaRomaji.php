<?php

declare(strict_types=1);

namespace App\Support;

/**
 * ひらがな・カタカナをヘボン式に近いローマ字（小文字の英字だけ）にする。URL の slug を作るのに使う。
 * 長音は母音を重ねたまま（おお → oo、こう → kou）にして、読みがなと1対1で戻せる形にする。
 */
final class KanaRomaji
{
    /** @var array<string, string> */
    private const array DIGRAPHS = [
        'きゃ' => 'kya', 'きゅ' => 'kyu', 'きょ' => 'kyo', 'しゃ' => 'sha', 'しゅ' => 'shu', 'しょ' => 'sho',
        'ちゃ' => 'cha', 'ちゅ' => 'chu', 'ちょ' => 'cho', 'にゃ' => 'nya', 'にゅ' => 'nyu', 'にょ' => 'nyo',
        'ひゃ' => 'hya', 'ひゅ' => 'hyu', 'ひょ' => 'hyo', 'みゃ' => 'mya', 'みゅ' => 'myu', 'みょ' => 'myo',
        'りゃ' => 'rya', 'りゅ' => 'ryu', 'りょ' => 'ryo', 'ぎゃ' => 'gya', 'ぎゅ' => 'gyu', 'ぎょ' => 'gyo',
        'じゃ' => 'ja', 'じゅ' => 'ju', 'じょ' => 'jo', 'ぢゃ' => 'ja', 'ぢゅ' => 'ju', 'ぢょ' => 'jo',
        'びゃ' => 'bya', 'びゅ' => 'byu', 'びょ' => 'byo', 'ぴゃ' => 'pya', 'ぴゅ' => 'pyu', 'ぴょ' => 'pyo',
    ];

    /** @var array<string, string> */
    private const array MONOGRAPHS = [
        'あ' => 'a', 'い' => 'i', 'う' => 'u', 'え' => 'e', 'お' => 'o',
        'か' => 'ka', 'き' => 'ki', 'く' => 'ku', 'け' => 'ke', 'こ' => 'ko',
        'さ' => 'sa', 'し' => 'shi', 'す' => 'su', 'せ' => 'se', 'そ' => 'so',
        'た' => 'ta', 'ち' => 'chi', 'つ' => 'tsu', 'て' => 'te', 'と' => 'to',
        'な' => 'na', 'に' => 'ni', 'ぬ' => 'nu', 'ね' => 'ne', 'の' => 'no',
        'は' => 'ha', 'ひ' => 'hi', 'ふ' => 'fu', 'へ' => 'he', 'ほ' => 'ho',
        'ま' => 'ma', 'み' => 'mi', 'む' => 'mu', 'め' => 'me', 'も' => 'mo',
        'や' => 'ya', 'ゆ' => 'yu', 'よ' => 'yo',
        'ら' => 'ra', 'り' => 'ri', 'る' => 'ru', 'れ' => 're', 'ろ' => 'ro',
        'わ' => 'wa', 'ゐ' => 'i', 'ゑ' => 'e', 'を' => 'o', 'ん' => 'n',
        'が' => 'ga', 'ぎ' => 'gi', 'ぐ' => 'gu', 'げ' => 'ge', 'ご' => 'go',
        'ざ' => 'za', 'じ' => 'ji', 'ず' => 'zu', 'ぜ' => 'ze', 'ぞ' => 'zo',
        'だ' => 'da', 'ぢ' => 'ji', 'づ' => 'zu', 'で' => 'de', 'ど' => 'do',
        'ば' => 'ba', 'び' => 'bi', 'ぶ' => 'bu', 'べ' => 'be', 'ぼ' => 'bo',
        'ぱ' => 'pa', 'ぴ' => 'pi', 'ぷ' => 'pu', 'ぺ' => 'pe', 'ぽ' => 'po',
        'ぁ' => 'a', 'ぃ' => 'i', 'ぅ' => 'u', 'ぇ' => 'e', 'ぉ' => 'o', 'ゃ' => 'ya', 'ゅ' => 'yu', 'ょ' => 'yo', 'ゔ' => 'vu',
    ];

    public static function convert(string $kana): string
    {
        // カタカナをひらがなにそろえる
        $text = mb_convert_kana($kana, 'c');
        $chars = mb_str_split($text);
        $out = '';
        $double = false;

        for ($i = 0, $n = count($chars); $i < $n; $i++) {
            $c = $chars[$i];
            if ($c === 'っ') {
                $double = true;

                continue;
            }
            if ($c === 'ー') {
                continue;
            }
            $pair = $c.($chars[$i + 1] ?? '');
            if (isset(self::DIGRAPHS[$pair])) {
                $roma = self::DIGRAPHS[$pair];
                $i++;
            } elseif (isset(self::MONOGRAPHS[$c])) {
                $roma = self::MONOGRAPHS[$c];
            } else {
                // かな以外（英数字・記号・空白）は英数字だけ残す
                $roma = strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', $c));
            }
            if ($double && $roma !== '') {
                $roma = (str_starts_with($roma, 'ch') ? 't' : $roma[0]).$roma;
            }
            $double = false;
            $out .= $roma;
        }

        return $out;
    }
}
