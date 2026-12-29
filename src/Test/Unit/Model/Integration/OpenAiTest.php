<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Test\Unit\Model\Integration;

use ArrayIterator;
use Exception;
use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\AiProductFeed\Model\Config;
use Infrangible\AiProductFeed\Model\Integration\OpenAi;
use Infrangible\AiProductFeed\Model\OpenAi\FeedFile;
use Infrangible\AiProductFeed\Model\OpenAi\Row;
use Infrangible\CatalogProductFeed\Helper\Custom;
use Infrangible\CatalogProductFeed\Model\Attribute;
use Infrangible\CatalogProductFeed\Model\ResourceModel\Attribute\Collection;
use Infrangible\CatalogProductFeed\Model\ResourceModel\SuperAttributes;
use Infrangible\Core\Helper\Stores;
use Magento\Eav\Model\Entity\Attribute as EavAttribute;
use Magento\Store\Model\Store;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests writing the OpenAI feed: products, variants of configurable products and the delta export.
 */
class OpenAiTest extends TestCase
{
    /** The feed attributes of the test: code => [product attribute, variant, value format]. */
    private const ATTRIBUTES = [
        'item_id'      => ['sku', true, null],
        'title'        => ['name', true, null],
        'description'  => ['description', true, null],
        'url'          => ['url', true, null],
        'brand'        => ['manufacturer', false, null],
        'image_url'    => ['image', true, null],
        'availability' => ['availability', true, null],
        'price'        => ['price', true, '%.2f USD'],
        'sale_price'   => ['special_price', true, '%.2f USD']
    ];

    /** @var list<array<string, mixed>> the rows written by the full export */
    private array $writtenRows = [];

    /** @var array<string, array<string, mixed>> the rows written by the delta export */
    private array $replacedRows = [];

    /**
     * Creates a product attribute with the code.
     *
     * @param string $attributeCode
     *
     * @return EavAttribute
     */
    private function createEavAttribute(string $attributeCode): EavAttribute
    {
        $eavAttribute = $this->createStub(EavAttribute::class);
        $eavAttribute->method('getAttributeCode')->willReturn($attributeCode);

        return $eavAttribute;
    }

    /**
     * Creates the integration with the feed file of the test.
     *
     * @param array<string, array<string, mixed>> $feedRows the rows of the existing feed
     * @param array<int|string, list<string>> $feedIndex the index of the existing feed
     *
     * @return OpenAi
     */
    private function createIntegration(array $feedRows = [], array $feedIndex = []): OpenAi
    {
        $attributeHelper = $this->createStub(\Infrangible\Core\Helper\Attribute::class);
        $eavAttributes = array_map(
            $this->createEavAttribute(...),
            array_column(array_values(self::ATTRIBUTES), 0)
        );
        $attributeHelper->method('getAttribute')->willReturnCallback(
            static fn(string $entityType, string $attributeId): EavAttribute =>
                $eavAttributes[ (int)$attributeId - 1 ]
        );

        $config = $this->createStub(Config::class);
        $config->method('getSellerName')->willReturn('Luma Store');
        $config->method('getDefaultBrand')->willReturn('');
        $config->method('getTargetCountries')->willReturn(['US']);
        $config->method('getStoreCountry')->willReturn('US');
        $config->method('getWeightUnit')->willReturn('lb');
        $config->method('acceptsReturns')->willReturn(true);
        $config->method('getReturnDeadlineInDays')->willReturn(30);
        $config->method('getReturnPolicy')->willReturn('returns');

        $feedFile = $this->createStub(FeedFile::class);
        $feedFile->method('exists')->willReturn(count($feedRows) > 0);
        $feedFile->method('readRows')->willReturn($feedRows);
        $feedFile->method('readIndex')->willReturn($feedIndex);
        $feedFile->method('write')->willReturnCallback(
            function (array $row): void {
                $this->writtenRows[] = $row;
            }
        );
        $feedFile->method('writeRows')->willReturnCallback(
            function (string $storeCode, array $rows): void {
                $this->replacedRows = $rows;
            }
        );

        $superAttributes = $this->createStub(SuperAttributes::class);
        $superAttributes->method('getAllAttributeCodes')->willReturn(['color', 'size']);
        $superAttributes->method('getAttributes')->willReturn(
            [
                ['attribute_id' => 93, 'attribute_code' => 'color', 'label' => 'Color'],
                ['attribute_id' => 144, 'attribute_code' => 'size', 'label' => 'Size']
            ]
        );

        $store = $this->createStub(Store::class);
        $store->method('getCode')->willReturn('default');
        $store->method('getFrontendName')->willReturn('Default Store View');
        $store->method('getBaseUrl')->willReturn('https://shop.test/');

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStore')->willReturn($store);

        return new OpenAi(
            new Variables(),
            $this->createStub(Arrays::class),
            $attributeHelper,
            $this->createStub(Custom::class),
            $config,
            $feedFile,
            new Row(),
            $superAttributes,
            $storeHelper,
            $this->createStub(LoggerInterface::class)
        );
    }

    /**
     * Returns the feed attributes of the test.
     *
     * @param string[] $attributeCodes the attributes to return, all if empty
     *
     * @return Collection
     */
    private function createAttributes(array $attributeCodes = []): Collection
    {
        $attributes = [];
        $id = 0;

        foreach (self::ATTRIBUTES as $attributeCode => [$eavAttributeCode, $isVariant, $valueFormat]) {
            $id++;

            if (count($attributeCodes) > 0 && ! in_array($attributeCode, $attributeCodes, true)) {
                continue;
            }

            $attribute = $this->createStub(Attribute::class);
            $attribute->method('getId')->willReturn((string)$id);
            $attribute->method('getAttributeCode')->willReturn($attributeCode);
            $attribute->method('getEavAttributeId')->willReturn($id);
            $attribute->method('isProduct')->willReturn(true);
            $attribute->method('isVariant')->willReturn($isVariant);
            $attribute->method('getValueFormat')->willReturn($valueFormat);

            $attributes[] = $attribute;
        }

        $collection = $this->createStub(Collection::class);
        $collection->method('getIterator')->willReturn(new ArrayIterator($attributes));

        return $collection;
    }

    /**
     * Exports a product with its variants.
     *
     * @param OpenAi $integration
     * @param string $mode
     * @param array<string, mixed> $productData
     * @param list<array<string, mixed>> $children
     * @param array<string, mixed> $reviewSummary
     *
     * @return void
     * @throws Exception
     */
    private function export(
        OpenAi $integration,
        string $mode,
        array $productData,
        array $children = [],
        array $reviewSummary = []
    ): void {
        $integration->exportProductData(
            $mode,
            1,
            $productData,
            [],
            [],
            [],
            [],
            [],
            $reviewSummary,
            $children,
            [],
            []
        );

        foreach ($children as $child) {
            $child[ 'parent' ] = $productData;

            $integration->exportChildData($mode, 1, $child, [], [], [], [], []);
        }
    }

    /**
     * Returns the data of a simple product.
     *
     * @return array<string, mixed>
     */
    private function getSimpleProduct(): array
    {
        return [
            'entity_id'     => '1',
            'type_id'       => 'simple',
            'sku'           => '24-MB01',
            'name'          => 'Joust Duffle Bag',
            'description'   => 'The sporty Joust Duffle Bag.',
            'url'           => 'https://shop.test/joust-duffle-bag.html',
            'image'         => 'https://shop.test/media/mb01.jpg',
            'availability'  => 'in_stock',
            'price'         => '34.000000',
            'special_price' => '29.000000'
        ];
    }

    /**
     * Products get the values of the store, their review summary and their feed attributes.
     *
     * @return void
     * @throws Exception
     */
    public function testWritesProducts(): void
    {
        $integration = $this->createIntegration();

        $integration->startStore('full', 1, [], $this->createAttributes());
        $this->export(
            $integration,
            'full',
            $this->getSimpleProduct(),
            [],
            ['reviews_count' => '3', 'rating_summary' => '90']
        );
        $integration->finishStore('full', 1, []);

        $this->assertCount(1, $this->writtenRows);
        $row = $this->writtenRows[ 0 ];

        $this->assertSame('24-MB01', $row[ 'item_id' ]);
        $this->assertSame('34.00 USD', $row[ 'price' ]);
        $this->assertSame('29.00 USD', $row[ 'sale_price' ]);
        $this->assertSame('Luma Store', $row[ 'brand' ]);
        $this->assertSame('Luma Store', $row[ 'seller_name' ]);
        $this->assertSame(['US'], $row[ 'target_countries' ]);
        $this->assertSame('https://shop.test/returns', $row[ 'return_policy' ]);
        $this->assertSame(3, $row[ 'review_count' ]);
        $this->assertSame('4.50', $row[ 'star_rating' ]);
        $this->assertArrayNotHasKey('group_id', $row);
    }

    /**
     * Configurable products have no row; their variants have the values of their parent where they have none.
     *
     * @return void
     * @throws Exception
     */
    public function testWritesVariants(): void
    {
        $integration = $this->createIntegration();
        $parent = [
            'entity_id'     => '10',
            'type_id'       => 'configurable',
            'sku'           => 'MH01',
            'name'          => 'Classic Hoodie',
            'description'   => 'Ideal for cold-weather training.',
            'url'           => 'https://shop.test/chaz-kangeroo-hoodie.html',
            'manufacturer'  => ['id' => '5', 'value' => 'Luma'],
            'image'         => 'https://shop.test/media/mh01.jpg',
            'availability'  => 'in_stock',
            'price'         => '52.000000',
            'special_price' => '39.000000'
        ];
        $children = [
            [
                'entity_id'    => '11',
                'type_id'      => 'simple',
                'sku'          => 'MH01-XS-Black',
                'name'         => 'Classic Hoodie-XS-Black',
                'availability' => 'out_of_stock',
                'price'        => '52.000000',
                'color'        => ['id' => '49', 'value' => 'Black'],
                'size'         => ['id' => '167', 'value' => 'XS']
            ]
        ];

        $integration->startStore('full', 1, [], $this->createAttributes());
        $this->export($integration, 'full', $parent, $children);
        $integration->finishStore('full', 1, []);

        $this->assertCount(1, $this->writtenRows);
        $row = $this->writtenRows[ 0 ];

        $this->assertSame('MH01-XS-Black', $row[ 'item_id' ]);
        $this->assertSame('MH01', $row[ 'group_id' ]);
        $this->assertTrue($row[ 'listing_has_variations' ]);
        $this->assertSame(['Color' => 'Black', 'Size' => 'XS'], $row[ 'variant_dict' ]);
        $this->assertSame('https://shop.test/chaz-kangeroo-hoodie.html#93=49&144=167', $row[ 'url' ]);
        $this->assertSame('Classic Hoodie-XS-Black', $row[ 'title' ]);
        $this->assertSame('Ideal for cold-weather training.', $row[ 'description' ]);
        $this->assertSame('Luma', $row[ 'brand' ]);
        $this->assertSame('https://shop.test/media/mh01.jpg', $row[ 'image_url' ]);
        $this->assertSame('out_of_stock', $row[ 'availability' ]);
        $this->assertSame('52.00 USD', $row[ 'price' ]);
        $this->assertArrayNotHasKey('sale_price', $row, 'the sale price of the parent is not the one of the variant');
    }

    /**
     * The delta export replaces the rows of the changed products and keeps the fields it does not export.
     *
     * @return void
     * @throws Exception
     */
    public function testReplacesChangedProducts(): void
    {
        $previousRow = [
            'item_id'     => '24-MB01',
            'title'       => 'Joust Duffle Bag',
            'description' => 'The old description.',
            'url'         => 'https://shop.test/joust-duffle-bag.html',
            'image_url'   => 'https://shop.test/media/mb01.jpg',
            'sale_price'  => '29.00 USD',
            'gtin'        => '4006381333931'
        ];
        $otherRow = ['item_id' => '24-MB02', 'title' => 'Fusion Backpack'];

        $integration = $this->createIntegration(
            ['24-MB01' => $previousRow, '24-MB02' => $otherRow],
            ['1' => ['24-MB01'], '2' => ['24-MB02']]
        );

        $product = $this->getSimpleProduct();
        unset($product[ 'special_price' ]);

        $integration->startStore(
            'delta',
            1,
            [1],
            $this->createAttributes(['item_id', 'price', 'sale_price', 'availability'])
        );
        $this->export($integration, 'delta', $product);
        $integration->finishStore('delta', 1, [1]);

        $this->assertSame(['24-MB02', '24-MB01'], array_keys($this->replacedRows));
        $row = $this->replacedRows[ '24-MB01' ];

        $this->assertSame('34.00 USD', $row[ 'price' ]);
        $this->assertArrayNotHasKey('sale_price', $row, 'the sale ended');
        $this->assertSame('The old description.', $row[ 'description' ]);
        $this->assertSame('4006381333931', $row[ 'gtin' ]);
        $this->assertSame($otherRow, $this->replacedRows[ '24-MB02' ]);
    }

    /**
     * Without a full export, the delta export writes no feed.
     *
     * @return void
     * @throws Exception
     */
    public function testSkipsTheDeltaExportWithoutFeed(): void
    {
        $integration = $this->createIntegration();

        $integration->startStore('delta', 1, [1], $this->createAttributes());
        $this->export($integration, 'delta', $this->getSimpleProduct());
        $integration->finishStore('delta', 1, [1]);

        $this->assertSame([], $this->writtenRows);
        $this->assertSame([], $this->replacedRows);
    }
}
