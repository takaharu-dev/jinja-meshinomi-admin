<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * 住所から緯度・経度、緯度・経度から市区町村コードを調べる。
 * 国土地理院の住所検索 API と逆ジオコーディング API を使う（無料・API キー不要。日本だけ）。
 *
 * @see https://msearch.gsi.go.jp/address-search/AddressSearch
 * @see https://mreversegeocoder.gsi.go.jp/reverse-geocoder/LonLatToAddress
 */
class Geocoder
{
    public const string ENDPOINT = 'https://msearch.gsi.go.jp/address-search/AddressSearch';

    public const string REVERSE_ENDPOINT = 'https://mreversegeocoder.gsi.go.jp/reverse-geocoder/LonLatToAddress';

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

    /**
     * 緯度・経度のある市区町村のコード（5桁。例：13101）。海の上・API に繋がらないときは null。
     */
    public function municipalityCode(float $latitude, float $longitude): ?string
    {
        try {
            $response = Http::timeout(10)->retry(2, 500, throw: false)
                ->get(self::REVERSE_ENDPOINT, ['lat' => $latitude, 'lon' => $longitude]);
        } catch (ConnectionException) {
            return null;
        }

        $code = $response->successful() ? $response->json('results.muniCd') : null;
        if (! is_string($code) && ! is_int($code)) {
            return null;
        }
        // 頭の 0 が落ちて返ってくることがあるので 5 桁にそろえる（北海道は 01…）
        $code = str_pad((string) $code, 5, '0', STR_PAD_LEFT);

        return preg_match('/^\d{5}$/', $code) === 1 ? $code : null;
    }
}
