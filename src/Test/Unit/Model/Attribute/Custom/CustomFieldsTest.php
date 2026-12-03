<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Test\Unit\Model\Attribute\Custom;

use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\AiProductFeed\Model\Attribute\Custom\AdditionalImageUrls;
use Infrangible\AiProductFeed\Model\Attribute\Custom\Availability;
use Infrangible\AiProductFeed\Model\Attribute\Custom\ProductCategory;
use Infrangible\CatalogProductFeed\Helper\Custom;
use Infrangible\CatalogProductFeed\Helper\Data;
use Infrangible\CatalogProductFeed\Model\Attribute\Custom\AbstractCustom;
use Infrangible\Core\Helper\Category;
use Infrangible\Core\Helper\Database;
use Infrangible\Core\Helper\Stores;
use Infrangible\Core\Helper\Url;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests the custom fields of the OpenAI feed.
 */
class CustomFieldsTest extends TestCase
{
    /**
     * Creates the custom field.
     *
     * @template T of AbstractCustom
     * @param class-string<T> $className
     *
     * @return T
     */
    private function create(string $className): AbstractCustom
    {
        $customHelper = $this->createStub(Custom::class);
        $customHelper->method('getImageUrl')->willReturnCallback(
            static fn(int $storeId, mixed $file): string => 'https://shop.test/media/catalog/product' . $file
        );

        return new $className(
            new Variables(),
            $this->createStub(Arrays::class),
            $this->createStub(Database::class),
            $this->createStub(Url::class),
            $this->createStub(Stores::class),
            $this->createStub(Data::class),
            $customHelper,
            $this->createStub(LoggerInterface::class)
        );
    }

    /**
     * Runs the custom field.
     *
     * @param AbstractCustom $customField
     * @param array<string, mixed> $productData
     * @param array<int|string, array<string, mixed>> $categoryPaths
     * @param array<int|string, mixed> $galleryImages
     * @param array<string, mixed> $stockItem
     *
     * @return mixed
     */
    private function process(
        AbstractCustom $customField,
        array $productData = [],
        array $categoryPaths = [],
        array $galleryImages = [],
        array $stockItem = []
    ): mixed {
        return $customField->process(
            1,
            $productData,
            false,
            $categoryPaths,
            [],
            $galleryImages,
            [],
            $stockItem,
            [],
            [],
            []
        );
    }

    /**
     * The availability follows the stock status.
     */
    public function testReturnsTheAvailability(): void
    {
        $availability = $this->create(Availability::class);

        $this->assertSame('in_stock', $this->process($availability, [], [], [], ['stock_status' => '1']));
        $this->assertSame('out_of_stock', $this->process($availability, [], [], [], ['stock_status' => '0']));
        $this->assertSame('out_of_stock', $this->process($availability));
    }

    /**
     * The category is the longest path of the categories of the product, with the categories above them.
     */
    public function testReturnsTheLongestCategoryPath(): void
    {
        $categoryPaths = [
            '15' => ['name' => 'Hoodies & Sweatshirts', 'parent_id' => '12'],
            '20' => ['name' => 'Sale', 'parent_id' => '2']
        ];

        $database = $this->createStub(Database::class);
        $database->method('getDefaultConnection')->willReturn($this->createStub(AdapterInterface::class));

        $categoryHelper = $this->createStub(Category::class);
        $categoryHelper->method('getCategoryPath')->willReturnCallback(
            static fn(AdapterInterface $dbAdapter, int $categoryId): ?string =>
                [15 => '1/2/11/12/15', 20 => '1/2/20'][ $categoryId ] ?? null
        );
        $categoryHelper->method('getCategoryName')->willReturnCallback(
            static fn(AdapterInterface $dbAdapter, int $categoryId, int $storeId): ?string =>
                $storeId === 0 ? [11 => 'Men', 12 => 'Tops'][ $categoryId ] ?? null : null
        );

        $productCategory = new ProductCategory(
            new Variables(),
            $this->createStub(Arrays::class),
            $database,
            $this->createStub(Url::class),
            $this->createStub(Stores::class),
            $this->createStub(Data::class),
            $this->createStub(Custom::class),
            $this->createStub(LoggerInterface::class),
            $categoryHelper
        );

        $this->assertSame(
            'Men > Tops > Hoodies & Sweatshirts',
            $this->process($productCategory, [], $categoryPaths)
        );
        $this->assertNull($this->process($productCategory));
    }

    /**
     * The additional images are the enabled images in their order, without the base image.
     */
    public function testReturnsTheAdditionalImages(): void
    {
        $galleryImages = [
            ['value' => '/m/b/mb01-back.jpg', 'position' => '3', 'disabled' => '0'],
            ['value' => '/m/b/mb01.jpg', 'position' => '1', 'disabled' => '0'],
            ['value' => '/m/b/mb01-hidden.jpg', 'position' => '2', 'disabled' => '1'],
            ['value' => '/m/b/mb01-side.jpg', 'position' => '2', 'disabled' => '0']
        ];

        $this->assertSame(
            [
                'https://shop.test/media/catalog/product/m/b/mb01-side.jpg',
                'https://shop.test/media/catalog/product/m/b/mb01-back.jpg'
            ],
            $this->process(
                $this->create(AdditionalImageUrls::class),
                ['image' => '/m/b/mb01.jpg'],
                [],
                $galleryImages
            )
        );
    }
}
