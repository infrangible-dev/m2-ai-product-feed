<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\OpenAi;

/**
 * The OpenAI feed of a store view in pub/media/ai_product_feed/openai, one product per line as JSON (JSON Lines).
 */
class FeedFile extends \Infrangible\CatalogProductFeed\Model\FeedFile
{
    /**
     * Returns the directory of the feeds in pub/media and of the indexes in var.
     *
     * @return string
     */
    protected function getDirectory(): string
    {
        return 'ai_product_feed/openai';
    }

    /**
     * Returns the extension of the feed files.
     *
     * @return string
     */
    protected function getExtension(): string
    {
        return 'jsonl';
    }

    /**
     * Returns the field of the rows with their ID.
     *
     * @return string
     */
    protected function getIdField(): string
    {
        return 'item_id';
    }

    /**
     * Returns no lines: the feed only has rows.
     *
     * @param string $storeCode
     *
     * @return string
     */
    protected function getHeader(string $storeCode): string
    {
        return '';
    }

    /**
     * Returns the row as JSON.
     *
     * @param array $row
     * @phpstan-param array<string, mixed> $row
     *
     * @return string
     */
    protected function encode(array $row): string
    {
        return (string)json_encode(
            $row,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    /**
     * Returns the row of the JSON, null if the line has no row.
     *
     * @param string $line
     *
     * @return array|null
     * @phpstan-return array<string, mixed>|null
     */
    protected function decode(string $line): ?array
    {
        $row = json_decode($line, true);

        return is_array($row) ? array_combine(array_map('strval', array_keys($row)), $row) : null;
    }
}
