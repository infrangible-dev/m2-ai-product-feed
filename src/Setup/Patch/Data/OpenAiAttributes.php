<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Setup\Patch\Data;

use Infrangible\AiProductFeed\Model\Integration\OpenAi;
use Magento\Catalog\Model\Product;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Adds the feed attributes of the OpenAI feed: the fields of OpenAI from the product attributes and the custom fields.
 * The settings of the module add the fields of the store (seller, countries, returns).
 */
class OpenAiAttributes implements DataPatchInterface
{
    /**
     * The feed attributes: feed attribute code => [product attribute or custom field, variants, strip tags].
     */
    private const ATTRIBUTES = [
        'item_id'               => ['eav' => 'sku', 'variant' => true, 'strip_tags' => false],
        'title'                 => ['eav' => 'name', 'variant' => true, 'strip_tags' => true],
        'description'           => ['eav' => 'description', 'variant' => true, 'strip_tags' => true],
        'url'                   => ['custom' => 'product_url', 'variant' => true, 'strip_tags' => false],
        'brand'                 => ['eav' => 'manufacturer', 'variant' => false, 'strip_tags' => false],
        'image_url'             => ['custom' => 'image_url', 'variant' => true, 'strip_tags' => false],
        'additional_image_urls' => [
            'custom'     => 'openai_additional_image_urls',
            'variant'    => true,
            'strip_tags' => false
        ],
        'price'                 => ['custom' => 'price_currency', 'variant' => true, 'strip_tags' => false],
        'sale_price'            => ['custom' => 'final_price_currency', 'variant' => true, 'strip_tags' => false],
        'availability'          => ['custom' => 'openai_availability', 'variant' => true, 'strip_tags' => false],
        'product_category'      => ['custom' => 'openai_product_category', 'variant' => false, 'strip_tags' => false],
        'weight'                => ['eav' => 'weight', 'variant' => true, 'strip_tags' => false]
    ];

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(protected ModuleDataSetupInterface $moduleDataSetup)
    {
    }

    /**
     * Adds the feed attributes, unless the OpenAI feed has feed attributes already.
     *
     * @return static
     */
    public function apply(): static
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('catalog_product_feed_attribute');

        $existing = $connection->fetchOne(
            $connection->select()->from($table, ['COUNT(*)'])->where('integration = ?', OpenAi::NAME)
        );

        if (is_numeric($existing) && (int)$existing > 0) {
            return $this;
        }

        $eavAttributeIds = $this->getProductAttributeIds();
        $now = gmdate('Y-m-d H:i:s');
        $position = 0;
        $rows = [];

        foreach (self::ATTRIBUTES as $attributeCode => $source) {
            $position += 10;
            $eavAttributeId = null;

            if (isset($source[ 'eav' ])) {
                $eavAttributeId = $eavAttributeIds[ $source[ 'eav' ] ] ?? null;

                if ($eavAttributeId === null) {
                    // for example a shop without the attribute manufacturer: the brand of the settings is used
                    continue;
                }
            }

            $rows[] = [
                'eav_attribute_id' => $eavAttributeId,
                'custom_field'     => $source[ 'custom' ] ?? null,
                'position'         => $position,
                'attribute_code'   => $attributeCode,
                'is_product'       => 1,
                'is_variant'       => $source[ 'variant' ] ? 1 : 0,
                'use_for_delta'    => 1,
                'character_data'   => 0,
                'strip_tags'       => $source[ 'strip_tags' ] ? 1 : 0,
                'integration'      => OpenAi::NAME,
                'created_at'       => $now,
                'updated_at'       => $now
            ];
        }

        $connection->insertMultiple($table, $rows);

        return $this;
    }

    /**
     * Returns the IDs of the product attributes of the feed attributes by attribute code.
     *
     * @return array<string, int>
     */
    private function getProductAttributeIds(): array
    {
        $connection = $this->moduleDataSetup->getConnection();

        $select = $connection->select()->from(
            ['attribute' => $this->moduleDataSetup->getTable('eav_attribute')],
            ['attribute_code', 'attribute_id']
        );

        $select->join(
            ['entity_type' => $this->moduleDataSetup->getTable('eav_entity_type')],
            'entity_type.entity_type_id = attribute.entity_type_id',
            []
        );

        $select->where('entity_type.entity_type_code = ?', Product::ENTITY);
        $select->where(
            'attribute.attribute_code IN (?)',
            array_values(array_filter(array_column(self::ATTRIBUTES, 'eav')))
        );

        $attributeIds = [];

        foreach ($connection->fetchPairs($select) as $attributeCode => $attributeId) {
            if (is_numeric($attributeId)) {
                $attributeIds[ (string)$attributeCode ] = (int)$attributeId;
            }
        }

        return $attributeIds;
    }

    /**
     * Returns the patches that have to run before: none.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * Returns the former names of the patch: none.
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
