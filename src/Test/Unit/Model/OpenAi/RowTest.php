<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Test\Unit\Model\OpenAi;

use Infrangible\AiProductFeed\Model\OpenAi\Row;
use PHPUnit\Framework\TestCase;

/**
 * Tests building the rows of the OpenAI feed.
 */
class RowTest extends TestCase
{
    /**
     * Returns the values of a product with all required fields.
     *
     * @return array<string, mixed>
     */
    private function getValues(): array
    {
        return [
            'item_id'          => 'MH01',
            'title'            => ' Classic Hoodie ',
            'description'      => 'Ideal for cold-weather training.',
            'url'              => 'https://shop.test/chaz-kangeroo-hoodie.html',
            'brand'            => ['id' => '12', 'value' => 'Luma'],
            'seller_name'      => 'Luma Store',
            'image_url'        => 'https://shop.test/media/catalog/product/m/h/mh01.jpg',
            'availability'     => 'in_stock',
            'price'            => '52.00 USD',
            'target_countries' => ['US'],
            'store_country'    => 'US'
        ];
    }

    /**
     * Option values become their label, texts are trimmed, empty values are left out.
     */
    public function testBuildsTheRow(): void
    {
        $result = (new Row())->build(
            array_merge(
                $this->getValues(),
                [
                    'additional_image_urls'   => [],
                    'product_category'        => 'Men > Tops > Hoodies',
                    'gtin'                    => '',
                    'accepts_returns'         => true,
                    'return_deadline_in_days' => 30
                ]
            )
        );

        $this->assertSame([], $result[ 'missing' ]);
        $this->assertSame('Classic Hoodie', $result[ 'row' ][ 'title' ]);
        $this->assertSame('Luma', $result[ 'row' ][ 'brand' ]);
        $this->assertSame(['US'], $result[ 'row' ][ 'target_countries' ]);
        $this->assertSame('Men > Tops > Hoodies', $result[ 'row' ][ 'product_category' ]);
        $this->assertTrue($result[ 'row' ][ 'accepts_returns' ]);
        $this->assertSame(30, $result[ 'row' ][ 'return_deadline_in_days' ]);
        $this->assertArrayNotHasKey('additional_image_urls', $result[ 'row' ]);
        $this->assertArrayNotHasKey('gtin', $result[ 'row' ]);
    }

    /**
     * A row without a required value or with an invalid one names the missing fields.
     */
    public function testNamesTheMissingFields(): void
    {
        $values = $this->getValues();
        $values[ 'image_url' ] = null;
        $values[ 'availability' ] = 'available';
        $values[ 'price' ] = '52,00 €';

        $this->assertSame(['image_url', 'availability', 'price'], (new Row())->build($values)[ 'missing' ]);
    }

    /**
     * Without description, the title describes the product.
     */
    public function testUsesTheTitleWithoutDescription(): void
    {
        $values = $this->getValues();
        $values[ 'description' ] = " \u{00A0}";

        $result = (new Row())->build($values);

        $this->assertSame([], $result[ 'missing' ]);
        $this->assertSame('Classic Hoodie', $result[ 'row' ][ 'description' ]);
    }

    /**
     * The sale price needs to be below the price, in the same currency.
     */
    public function testKeepsOnlyLowerSalePrices(): void
    {
        $row = new Row();

        $salePrices = ['39.00 USD' => true, '52.00 USD' => false, '60.00 USD' => false, '39.00 EUR' => false];

        foreach ($salePrices as $salePrice => $kept) {
            $values = $this->getValues();
            $values[ 'sale_price' ] = $salePrice;

            $this->assertSame($kept, isset($row->build($values)[ 'row' ][ 'sale_price' ]), $salePrice);
        }
    }

    /**
     * Only GTINs with a valid check digit are kept.
     */
    public function testKeepsOnlyValidGtinValues(): void
    {
        $row = new Row();

        $gtinValues = [['4006381333931', true], ['4006381333932', false], ['012345678905', true], ['123', false]];

        foreach ($gtinValues as [$gtin, $kept]) {
            $values = $this->getValues();
            $values[ 'gtin' ] = $gtin;

            $this->assertSame($kept, isset($row->build($values)[ 'row' ][ 'gtin' ]), $gtin);
        }
    }

    /**
     * The weight needs a positive value and its unit.
     */
    public function testKeepsTheWeightWithUnit(): void
    {
        $row = new Row();
        $values = $this->getValues();

        $values[ 'weight' ] = '1.5000';
        $values[ 'item_weight_unit' ] = 'lb';
        $result = $row->build($values)[ 'row' ];
        $this->assertSame('1.5', $result[ 'weight' ]);
        $this->assertSame('lb', $result[ 'item_weight_unit' ]);

        $values[ 'weight' ] = '0.0000';
        $result = $row->build($values)[ 'row' ];
        $this->assertArrayNotHasKey('weight', $result);
        $this->assertArrayNotHasKey('item_weight_unit', $result);
    }

    /**
     * Variants have a group that is not their own item ID.
     */
    public function testKeepsVariantsOnlyWithAGroup(): void
    {
        $row = new Row();
        $values = $this->getValues();
        $values[ 'item_id' ] = 'MH01-XS-Black';
        $values[ 'group_id' ] = 'MH01';
        $values[ 'listing_has_variations' ] = true;
        $values[ 'variant_dict' ] = ['Size' => 'XS', 'Color' => 'Black'];

        $result = $row->build($values)[ 'row' ];
        $this->assertSame('MH01', $result[ 'group_id' ]);
        $this->assertTrue($result[ 'listing_has_variations' ]);
        $this->assertSame(['Size' => 'XS', 'Color' => 'Black'], $result[ 'variant_dict' ]);

        $values[ 'group_id' ] = 'MH01-XS-Black';
        $result = $row->build($values)[ 'row' ];
        $this->assertArrayNotHasKey('group_id', $result);
        $this->assertArrayNotHasKey('listing_has_variations', $result);
        $this->assertArrayNotHasKey('variant_dict', $result);
    }

    /**
     * The return deadline needs returns, the star rating reviews.
     */
    public function testDropsDependentValues(): void
    {
        $values = $this->getValues();
        $values[ 'accepts_returns' ] = false;
        $values[ 'return_deadline_in_days' ] = 30;
        $values[ 'star_rating' ] = '4.50';

        $result = (new Row())->build($values)[ 'row' ];

        $this->assertFalse($result[ 'accepts_returns' ]);
        $this->assertArrayNotHasKey('return_deadline_in_days', $result);
        $this->assertArrayNotHasKey('star_rating', $result);
    }
}
