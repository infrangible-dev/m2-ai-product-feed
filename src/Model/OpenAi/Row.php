<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\OpenAi;

/**
 * Builds a row of the OpenAI product feed from the values of a product: text values are trimmed, empty values left
 * out, invalid optional values dropped. A row misses a required field if it has no valid value for it.
 */
class Row
{
    /** The fields every row needs. */
    public const REQUIRED_FIELDS = [
        'item_id',
        'title',
        'description',
        'url',
        'brand',
        'seller_name',
        'image_url',
        'availability',
        'price',
        'target_countries',
        'store_country'
    ];

    /** The fields with a list of values. */
    public const LIST_FIELDS = ['additional_image_urls', 'target_countries'];

    /** The fields with an object of strings. */
    public const OBJECT_FIELDS = ['variant_dict', 'dimensions'];

    /** The fields with true or false. */
    public const BOOLEAN_FIELDS = [
        'is_eligible_search',
        'listing_has_variations',
        'accepts_returns',
        'accepts_exchanges',
        'is_digital'
    ];

    /** The fields with a whole number. */
    public const INTEGER_FIELDS = ['review_count', 'return_deadline_in_days', 'store_review_count'];

    /** The fields with an amount and a currency, for example 79.99 USD. */
    public const MONEY_FIELDS = ['price', 'sale_price', 'shipping_price'];

    /** The values of availability that OpenAI accepts. */
    public const AVAILABILITY_VALUES = ['in_stock', 'out_of_stock', 'pre_order', 'backorder', 'unknown'];

    /**
     * Builds the row.
     *
     * @param array $values the values by field name
     * @phpstan-param array<string, mixed> $values
     *
     * @return array the row and the required fields without valid value
     * @phpstan-return array{row: array<string, mixed>, missing: list<string>}
     */
    public function build(array $values): array
    {
        $row = [];

        foreach ($values as $field => $value) {
            $normalizedValue = $this->normalize($field, $value);

            if ($normalizedValue !== null) {
                $row[ $field ] = $normalizedValue;
            }
        }

        if (! array_key_exists('description', $row) && array_key_exists('title', $row)) {
            $row[ 'description' ] = $row[ 'title' ];
        }

        $row = $this->validate($row);

        return [
            'row'     => $row,
            'missing' => array_values(
                array_filter(
                    self::REQUIRED_FIELDS,
                    static fn(string $field): bool => ! array_key_exists($field, $row)
                )
            )
        ];
    }

    /**
     * Returns the value in the type of the field, null for an empty value.
     *
     * @param string $field
     * @param mixed $value
     *
     * @return array|bool|int|string|null
     * @phpstan-return list<string>|array<string, string>|bool|int|string|null
     */
    private function normalize(string $field, mixed $value): array|bool|int|string|null
    {
        if (in_array($field, self::LIST_FIELDS, true)) {
            $list = array_values(
                array_filter(
                    array_map($this->text(...), is_array($value) ? $value : [$value]),
                    static fn(string $item): bool => $item !== ''
                )
            );

            return count($list) > 0 ? array_values(array_unique($list)) : null;
        }

        if (in_array($field, self::OBJECT_FIELDS, true)) {
            if (! is_array($value)) {
                return null;
            }

            $object = [];

            foreach ($value as $key => $item) {
                $text = $this->text($item);

                if ($text !== '') {
                    $object[ (string)$key ] = $text;
                }
            }

            return count($object) > 0 ? $object : null;
        }

        if (in_array($field, self::BOOLEAN_FIELDS, true)) {
            if (is_bool($value)) {
                return $value;
            }

            $text = strtolower($this->text($value));

            return $text === '' ? null : in_array($text, ['1', 'true', 'yes'], true);
        }

        $text = $this->text($value);

        if (in_array($field, self::INTEGER_FIELDS, true)) {
            return preg_match('/^\d+$/', $text) === 1 ? (int)$text : null;
        }

        return $text === '' ? null : $text;
    }

    /**
     * Returns the text of a value: the label of an option value, the values of a list separated by comma.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function text(mixed $value): string
    {
        if (is_array($value)) {
            if (array_key_exists('value', $value)) {
                return $this->text($value[ 'value' ]);
            }

            return implode(
                ', ',
                array_filter(
                    array_map($this->text(...), $value),
                    static fn(string $item): bool => $item !== ''
                )
            );
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            // also removes non-breaking spaces, which trim() keeps
            return preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', (string)$value) ?? trim((string)$value);
        }

        return '';
    }

    /**
     * Drops the values that OpenAI does not accept.
     *
     * @param array $row
     * @phpstan-param array<string, mixed> $row
     *
     * @return array
     * @phpstan-return array<string, mixed>
     */
    private function validate(array $row): array
    {
        if (isset($row[ 'availability' ]) &&
            ! in_array($row[ 'availability' ], self::AVAILABILITY_VALUES, true)) {
            unset($row[ 'availability' ]);
        }

        foreach (self::MONEY_FIELDS as $field) {
            if (isset($row[ $field ]) && $this->parseMoney($row[ $field ]) === null) {
                unset($row[ $field ]);
            }
        }

        if (isset($row[ 'sale_price' ]) && ! $this->isSalePrice($row[ 'sale_price' ], $row[ 'price' ] ?? null)) {
            unset($row[ 'sale_price' ]);
        }

        if (isset($row[ 'gtin' ]) && ! $this->isGtin($row[ 'gtin' ])) {
            unset($row[ 'gtin' ]);
        }

        if (isset($row[ 'weight' ]) && ! $this->isPositiveDecimal($row[ 'weight' ])) {
            unset($row[ 'weight' ]);
        }

        if (! isset($row[ 'weight' ])) {
            unset($row[ 'item_weight_unit' ]);
        } elseif (! isset($row[ 'item_weight_unit' ])) {
            unset($row[ 'weight' ]);
        }

        if (isset($row[ 'weight' ]) && is_string($row[ 'weight' ])) {
            $row[ 'weight' ] = $this->formatDecimal($row[ 'weight' ]);
        }

        if (! ($row[ 'accepts_returns' ] ?? false)) {
            unset($row[ 'return_deadline_in_days' ]);
        }

        if (isset($row[ 'return_deadline_in_days' ]) && $row[ 'return_deadline_in_days' ] === 0) {
            unset($row[ 'return_deadline_in_days' ]);
        }

        if (isset($row[ 'star_rating' ]) && ! $this->isStarRating($row[ 'star_rating' ], $row[ 'review_count' ] ?? 0)) {
            unset($row[ 'star_rating' ]);
        }

        if (isset($row[ 'group_id' ], $row[ 'item_id' ]) && $row[ 'group_id' ] === $row[ 'item_id' ]) {
            unset($row[ 'group_id' ], $row[ 'listing_has_variations' ], $row[ 'variant_dict' ]);
        }

        if (! isset($row[ 'group_id' ])) {
            unset($row[ 'listing_has_variations' ], $row[ 'variant_dict' ]);
        }

        return $row;
    }

    /**
     * Returns the amount and the currency of a money value like 79.99 USD, null if it has another format.
     *
     * @param mixed $value
     *
     * @return array{float, string}|null
     */
    private function parseMoney(mixed $value): ?array
    {
        if (! is_string($value) || preg_match('/^(\d+(?:\.\d+)?) ([A-Z]{3})$/', $value, $matches) !== 1) {
            return null;
        }

        return [(float)$matches[ 1 ], $matches[ 2 ]];
    }

    /**
     * Checks whether the sale price is above zero, below the price and in its currency.
     *
     * @param mixed $salePrice
     * @param mixed $price
     *
     * @return bool
     */
    private function isSalePrice(mixed $salePrice, mixed $price): bool
    {
        $sale = $this->parseMoney($salePrice);
        $regular = $this->parseMoney($price);

        return $sale !== null && $regular !== null && $sale[ 1 ] === $regular[ 1 ] && $sale[ 0 ] > 0 &&
            $sale[ 0 ] < $regular[ 0 ];
    }

    /**
     * Checks whether the value is a GTIN with 8, 12, 13 or 14 digits and a valid check digit.
     *
     * @param mixed $value
     *
     * @return bool
     */
    private function isGtin(mixed $value): bool
    {
        // GTIN-8, GTIN-12 (UPC), GTIN-13 (EAN) or GTIN-14
        if (! is_string($value) || preg_match('/^(\d{8}|\d{12,14})$/', $value) !== 1) {
            return false;
        }

        $digits = array_map('intval', str_split(strrev($value)));
        $sum = 0;

        foreach (array_slice($digits, 1) as $index => $digit) {
            $sum += $digit * ($index % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10 === $digits[ 0 ];
    }

    /**
     * Checks whether the value is a decimal number above zero.
     *
     * @param mixed $value
     *
     * @return bool
     */
    private function isPositiveDecimal(mixed $value): bool
    {
        return is_string($value) && is_numeric($value) && (float)$value > 0;
    }

    /**
     * Returns the decimal number without trailing zeros, for example 1.5 for 1.5000.
     *
     * @param string $value
     *
     * @return string
     */
    private function formatDecimal(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }

    /**
     * Checks whether the star rating is a number from 0 to 5 of products with reviews.
     *
     * @param mixed $value
     * @param mixed $reviewCount
     *
     * @return bool
     */
    private function isStarRating(mixed $value, mixed $reviewCount): bool
    {
        return is_string($value) && is_numeric($value) && (float)$value >= 0 && (float)$value <= 5 &&
            is_int($reviewCount) && $reviewCount > 0;
    }
}
