<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\Attribute\Custom;

use Infrangible\CatalogProductFeed\Model\Attribute\Custom\AbstractCustom;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The URLs of the other images of the product gallery, without the base image and the hidden images.
 */
class AdditionalImageUrls extends AbstractCustom
{
    /** The most images that are exported besides the base image. */
    public const MAX_IMAGES = 10;

    /**
     * Returns the URLs of the enabled gallery images in their order, without the base image.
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
     * @return string[]
     * @throws NoSuchEntityException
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
    ): array {
        $baseImage = $this->variables->stringValueOrDefault($productData[ 'image' ] ?? null);
        $images = [];

        foreach ($galleryImages as $galleryImage) {
            if (! is_array($galleryImage)) {
                continue;
            }

            $disabled = $galleryImage[ 'disabled' ] ?? null;
            $file = $this->variables->stringValueOrDefault($galleryImage[ 'value' ] ?? null);

            if ($file === '' || $file === $baseImage || (is_numeric($disabled) && (int)$disabled === 1)) {
                continue;
            }

            $position = $galleryImage[ 'position' ] ?? null;

            $images[ $file ] = is_numeric($position) ? (int)$position : PHP_INT_MAX;
        }

        asort($images);

        $urls = [];

        foreach (array_keys($images) as $file) {
            $url = $this->customHelper->getImageUrl($storeId, $file);

            if ($url !== null) {
                $urls[] = $url;
            }
        }

        return array_slice($urls, 0, self::MAX_IMAGES);
    }

    /**
     * Returns the product attributes the field needs: the base image, which is left out.
     *
     * @return string[]
     */
    public function requireEavAttributeCodes(): array
    {
        return ['image'];
    }
}
