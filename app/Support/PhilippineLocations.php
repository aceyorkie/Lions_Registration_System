<?php

namespace App\Support;

use JsonException;

class PhilippineLocations
{
    /**
     * @var array<string, array<string, list<string>>>|null
     */
    private static ?array $cached = null;

    /**
     * Return the full hierarchical map of Philippine Regions -> Provinces -> Cities/Municipalities.
     *
     * @return array<string, array<string, list<string>>>
     */
    public static function all(): array
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $path = resource_path('data/ph-locations.json');
        if (! is_file($path)) {
            return self::$cached = [];
        }

        try {
            /** @var array<string, array<string, list<string>>> $decoded */
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::$cached = [];
        }

        return self::$cached = $decoded;
    }

    /**
     * @return list<string>
     */
    public static function regions(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return list<string>
     */
    public static function provincesFor(string $region): array
    {
        $map = self::all();

        return isset($map[$region]) ? array_keys($map[$region]) : [];
    }

    /**
     * @return list<string>
     */
    public static function citiesFor(string $region, string $province): array
    {
        $map = self::all();

        return $map[$region][$province] ?? [];
    }

    public static function isValidRegion(string $region): bool
    {
        return array_key_exists($region, self::all());
    }

    public static function isValidProvince(string $region, string $province): bool
    {
        $map = self::all();

        return isset($map[$region]) && array_key_exists($province, $map[$region]);
    }

    public static function isValidCity(string $region, string $province, string $city): bool
    {
        $cities = self::citiesFor($region, $province);

        return in_array($city, $cities, true);
    }

    public static function formatFullAddress(
        ?string $barangay,
        string $city,
        string $province,
        string $region,
    ): string {
        $parts = array_values(array_filter([
            filled($barangay) ? trim((string) $barangay) : null,
            trim($city),
            trim($province),
            trim($region),
        ]));

        return implode(', ', $parts);
    }
}
