<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * 住所から緯度・経度を調べる。
 * 国土地理院の住所検索 API を使う（無料・API キー不要。日本の住所だけ）。
 *
 * @see https://msearch.gsi.go.jp/address-search/AddressSearch
 */
class Geocoder
{
    public const string ENDPOINT = 'https://msearch.gsi.go.jp/address-search/AddressSearch';

    /**
     * 一番それらしい候補の緯度・経度を返す。見つからない・API に繋がらないときは null。
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function locate(string $address): ?array
    {
        $address = trim($address);
        if ($address === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)->retry(2, 500, throw: false)
                ->get(self::ENDPOINT, ['q' => $address]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        // GeoJSON の座標は [経度, 緯度] の順
        $coordinates = $response->json('0.geometry.coordinates');
        if (! is_array($coordinates) || count($coordinates) < 2
            || ! is_numeric($coordinates[0]) || ! is_numeric($coordinates[1])) {
            return null;
        }

        return [
            'latitude' => round((float) $coordinates[1], 6),
            'longitude' => round((float) $coordinates[0], 6),
        ];
    }
}
