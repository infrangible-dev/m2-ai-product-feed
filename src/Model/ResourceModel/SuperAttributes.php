<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Database;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * Reads the attributes that the variants of configurable products differ in (color, size).
 */
class SuperAttributes
{
    /**
     * @var array<string, list<array{attribute_id: int, attribute_code: string, label: string}>> by product and store
     */
    private array $attributes = [];

    /** @var list<string>|null */
    private ?array $attributeCodes = null;

    /**
     * @param Database $databaseHelper
     * @param MetadataPool $metadataPool
     * @param Variables $variables
     */
    public function __construct(
        protected Database $databaseHelper,
        protected MetadataPool $metadataPool,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the codes of all attributes that configurable products use for their variants.
     *
     * @return string[]
     */
    public function getAllAttributeCodes(): array
    {
        if ($this->attributeCodes === null) {
            $select = $this->databaseHelper->select(
                ['super_attribute' => $this->databaseHelper->getTableName('catalog_product_super_attribute')],
                []
            );

            $select->join(
                ['attribute' => $this->databaseHelper->getTableName('eav_attribute')],
                'attribute.attribute_id = super_attribute.attribute_id',
                ['attribute_code']
            );

            $select->distinct();

            $this->attributeCodes = array_values(
                array_map(
                    fn(mixed $attributeCode): string => $this->variables->stringValueOrDefault($attributeCode),
                    $this->databaseHelper->fetchCol($select)
                )
            );
        }

        return $this->attributeCodes;
    }

    /**
     * Returns the attributes of the variants of the configurable product, with their labels in the store view.
     *
     * @param int $productId
     * @param int $storeId
     *
     * @return list<array{attribute_id: int, attribute_code: string, label: string}>
     * @throws Exception
     */
    public function getAttributes(int $productId, int $storeId): array
    {
        $key = sprintf('%d-%d', $productId, $storeId);

        if (! array_key_exists($key, $this->attributes)) {
            $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();

            $select = $this->databaseHelper->select(
                ['super_attribute' => $this->databaseHelper->getTableName('catalog_product_super_attribute')],
                ['attribute_id']
            );

            $select->join(
                ['product' => $this->databaseHelper->getTableName('catalog_product_entity')],
                sprintf('product.%s = super_attribute.product_id', $linkField),
                []
            );

            $select->join(
                ['attribute' => $this->databaseHelper->getTableName('eav_attribute')],
                'attribute.attribute_id = super_attribute.attribute_id',
                ['attribute_code', 'frontend_label']
            );

            $select->joinLeft(
                ['label' => $this->databaseHelper->getTableName('eav_attribute_label')],
                $this->databaseHelper->getDefaultConnection()->quoteInto(
                    'label.attribute_id = super_attribute.attribute_id AND label.store_id = ?',
                    $storeId
                ),
                ['store_label' => 'value']
            );

            $select->where('product.entity_id = ?', $productId);
            $select->group('super_attribute.attribute_id');
            $select->order('super_attribute.position ASC');

            $this->attributes[ $key ] = [];

            foreach ($this->databaseHelper->fetchAll($select) as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $label = trim($this->variables->stringValueOrDefault($row[ 'store_label' ] ?? null));

                $this->attributes[ $key ][] = [
                    'attribute_id'   => $this->variables->intValue($row[ 'attribute_id' ] ?? null),
                    'attribute_code' => $this->variables->stringValueOrDefault($row[ 'attribute_code' ] ?? null),
                    'label'          => $label !== '' ? $label :
                        trim($this->variables->stringValueOrDefault($row[ 'frontend_label' ] ?? null))
                ];
            }
        }

        return $this->attributes[ $key ];
    }
}
