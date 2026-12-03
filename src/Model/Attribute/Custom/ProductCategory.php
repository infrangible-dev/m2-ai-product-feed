<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\Attribute\Custom;

use Exception;
use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductFeed\Helper\Custom;
use Infrangible\CatalogProductFeed\Helper\Data;
use Infrangible\CatalogProductFeed\Model\Attribute\Custom\AbstractCustom;
use Infrangible\Core\Helper\Category;
use Infrangible\Core\Helper\Database;
use Infrangible\Core\Helper\Stores;
use Infrangible\Core\Helper\Url;
use Psr\Log\LoggerInterface;

/**
 * The category of the product as path of category names, for example "Gear > Bags".
 */
class ProductCategory extends AbstractCustom
{
    /**
     * @param Variables $variables
     * @param Arrays $arrays
     * @param Database $databaseHelper
     * @param Url $urlHelper
     * @param Stores $storeHelper
     * @param Data $productFeedHelper
     * @param Custom $customHelper
     * @param LoggerInterface $logging
     * @param Category $categoryHelper
     */
    public function __construct(
        Variables $variables,
        Arrays $arrays,
        Database $databaseHelper,
        Url $urlHelper,
        Stores $storeHelper,
        Data $productFeedHelper,
        Custom $customHelper,
        LoggerInterface $logging,
        protected Category $categoryHelper
    ) {
        parent::__construct(
            $variables,
            $arrays,
            $databaseHelper,
            $urlHelper,
            $storeHelper,
            $productFeedHelper,
            $customHelper,
            $logging
        );
    }

    /**
     * Returns the longest path of names among the categories of the product, null without category.
     *
     * The path starts below the root category of the store, also if the product is not in the categories above its
     * own.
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
     * @return string|null
     * @throws Exception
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
    ): ?string {
        $longestPath = [];

        foreach (array_keys($categoryPaths) as $categoryId) {
            $path = $this->getPath($storeId, $categoryPaths, $this->variables->intValue($categoryId));

            if (count($path) > count($longestPath)) {
                $longestPath = $path;
            }
        }

        return count($longestPath) > 0 ? implode(' > ', $longestPath) : null;
    }

    /**
     * Returns the names of the category and of the categories above it, without the root categories.
     *
     * @param int $storeId
     * @param array $categoryPaths
     * @param int $categoryId
     * @phpstan-param array<int|string, array<string, mixed>> $categoryPaths
     *
     * @return string[]
     * @throws Exception
     */
    private function getPath(int $storeId, array $categoryPaths, int $categoryId): array
    {
        $dbAdapter = $this->databaseHelper->getDefaultConnection();
        $idPath = $this->categoryHelper->getCategoryPath($dbAdapter, $categoryId);

        // the path starts with the tree root and the root category of the store
        $pathIds = $idPath !== null ? array_slice(explode('/', $idPath), 2) : [(string)$categoryId];
        $path = [];

        foreach ($pathIds as $pathId) {
            $name = $categoryPaths[ $pathId ][ 'name' ] ?? null;

            if ($this->variables->isEmpty($name)) {
                $name = $this->categoryHelper->getCategoryName(
                    $dbAdapter,
                    $this->variables->intValue($pathId),
                    $storeId
                );
            }

            if ($this->variables->isEmpty($name)) {
                $name = $this->categoryHelper->getCategoryName(
                    $dbAdapter,
                    $this->variables->intValue($pathId),
                    0
                );
            }

            $name = trim($this->variables->stringValueOrDefault($name));

            if ($name !== '') {
                $path[] = $name;
            }
        }

        return $path;
    }

    /**
     * Returns the product attributes the field needs: none, the categories come with the product.
     *
     * @return string[]
     */
    public function requireEavAttributeCodes(): array
    {
        return [];
    }
}
