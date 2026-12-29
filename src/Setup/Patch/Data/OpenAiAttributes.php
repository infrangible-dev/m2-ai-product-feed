<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Setup\Patch\Data;

use Infrangible\AiProductFeed\Model\Integration\OpenAi;
use Infrangible\CatalogProductFeed\Setup\FeedAttributes;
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
     * @param FeedAttributes $feedAttributes
     */
    public function __construct(protected FeedAttributes $feedAttributes)
    {
    }

    /**
     * Adds the feed attributes, unless the OpenAI feed has feed attributes already.
     *
     * @return static
     */
    public function apply(): static
    {
        $this->feedAttributes->add(OpenAi::NAME, self::ATTRIBUTES);

        return $this;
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
