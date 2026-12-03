<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\Attribute\Custom;

use Infrangible\CatalogProductFeed\Model\Attribute\Custom\AbstractCustom;

/**
 * The availability in the format of OpenAI: in_stock or out_of_stock, from the stock status of the product.
 */
class Availability extends AbstractCustom
{
    /**
     * Returns in_stock if the stock status of the product is in stock, else out_of_stock.
     *
     * @param int $storeId
     * @param array $productData
     * @param bool $isChild
     * @param array $categoryPaths
     * @param array $urlRewrites
     * @param array $galleryImages
     * @param array $indexedPrices
     * @param array $stockItem
     * @param array $children
     * @param array $bundled
     * @param array $grouped
     * @phpstan-param array<string, mixed> $productData
     * @phpstan-param array<int|string, array<string, mixed>> $categoryPaths
     * @phpstan-param array<int|string, mixed> $urlRewrites
     * @phpstan-param array<int|string, mixed> $galleryImages
     * @phpstan-param array<string, mixed> $indexedPrices
     * @phpstan-param array<string, mixed> $stockItem
     * @phpstan-param array<int|string, array<string, mixed>> $children
     * @phpstan-param array<int|string, array<string, mixed>> $bundled
     * @phpstan-param array<int|string, array<string, mixed>> $grouped
     *
     * @return string
     */
    public function process(
        int $storeId,
        array $productData,
        bool $isChild,
        array $categoryPaths,
        array $urlRewrites,
        array $galleryImages,
        array $indexedPrices,
        array $stockItem,
        array $children,
        array $bundled,
        array $grouped
    ): string {
        // Magento's stock status is also in stock for products whose stock is not managed
        $isInStock = $stockItem[ 'stock_status' ] ?? $stockItem[ 'is_in_stock' ] ?? null;

        return is_numeric($isInStock) && (int)$isInStock === 1 ? 'in_stock' : 'out_of_stock';
    }

    /**
     * Returns the product attributes the field needs: none, the stock comes with the product.
     *
     * @return string[]
     */
    public function requireEavAttributeCodes(): array
    {
        return [];
    }
}
