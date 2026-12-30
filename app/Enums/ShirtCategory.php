<?php

namespace App\Enums;

enum ShirtCategory: string
{
    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Male',
            self::Female => 'Female',
        };
    }

    /**
     * Allowed sizes for this shirt category.
     *
     * @return list<string>
     */
    public function sizes(): array
    {
        return match ($this) {
            self::Male => ['S', 'M', 'L', 'XL', '2XL', '3XL'],
            self::Female => ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'],
        };
    }

    /**
     * Detailed size guide metadata for registration UI display.
     *
     * @return list<array{size: string, chest: string, length: string}>
     */
    public function sizeSpecs(): array
    {
        return match ($this) {
            self::Male => [
                ['size' => 'S', 'chest' => '38"', 'length' => '27"'],
                ['size' => 'M', 'chest' => '40"', 'length' => '28"'],
                ['size' => 'L', 'chest' => '42"', 'length' => '29"'],
                ['size' => 'XL', 'chest' => '44"', 'length' => '30"'],
                ['size' => '2XL', 'chest' => '46"', 'length' => '31"'],
                ['size' => '3XL', 'chest' => '48"', 'length' => '32"'],
            ],
            self::Female => [
                ['size' => 'XS', 'chest' => '32"', 'length' => '23"'],
                ['size' => 'S', 'chest' => '34"', 'length' => '24"'],
                ['size' => 'M', 'chest' => '36"', 'length' => '25"'],
                ['size' => 'L', 'chest' => '38"', 'length' => '26"'],
                ['size' => 'XL', 'chest' => '40"', 'length' => '27"'],
                ['size' => '2XL', 'chest' => '42"', 'length' => '28"'],
                ['size' => '3XL', 'chest' => '44"', 'length' => '29"'],
            ],
        };
    }

    /**
     * Resolve allowed sizes for a category value or enum instance.
     *
     * @return list<string>
     */
    public static function sizesFor(self|string|null $category): array
    {
        $resolved = $category instanceof self
            ? $category
            : ($category !== null ? self::tryFrom($category) : null);

        return $resolved?->sizes() ?? [];
    }

    /**
     * Return all distinct valid shirt sizes across all categories.
     *
     * @return list<string>
     */
    public static function allSizes(): array
    {
        return ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];
    }
}
