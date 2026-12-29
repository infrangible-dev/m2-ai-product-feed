<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\Integration;

use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\AiProductFeed\Model\Config;
use Infrangible\AiProductFeed\Model\OpenAi\FeedFile;
use Infrangible\AiProductFeed\Model\OpenAi\Row;
use Infrangible\CatalogProductFeed\Helper\Custom;
use Infrangible\CatalogProductFeed\Model\Integration\Rows;
use Infrangible\CatalogProductFeed\Model\ResourceModel\SuperAttributes;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Stores;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

/**
 * Writes the product feed of OpenAI for ChatGPT shopping: one row per product that can be bought, the variants of
 * configurable products as rows with the values of their parent where they have none.
 */
class OpenAi extends Rows
{
    /** The name of the integration, the value of the column integration of its feed attributes. */
    public const NAME = 'openai';

    /** The fields that variants do not take from their parent. */
    public const OWN_VARIANT_FIELDS = ['item_id', 'price', 'sale_price', 'availability', 'gtin', 'mpn', 'weight'];

    /** The fields that the integration computes for every row. */
    public const COMPUTED_FIELDS = [
        'group_id',
        'listing_has_variations',
        'variant_dict',
        'review_count',
        'star_rating'
    ];

    /**
     * @param Variables $variables
     * @param Arrays $arrays
     * @param Attribute $attributeHelper
     * @param Custom $productFeedCustomHelper
     * @param Config $config
     * @param FeedFile $feedFile
     * @param Row $row
     * @param SuperAttributes $superAttributesResource
     * @param Stores $storeHelper
     * @param LoggerInterface $logging
     */
    public function __construct(
        Variables $variables,
        Arrays $arrays,
        Attribute $attributeHelper,
        Custom $productFeedCustomHelper,
        protected Config $config,
        FeedFile $feedFile,
        protected Row $row,
        SuperAttributes $superAttributesResource,
        Stores $storeHelper,
        LoggerInterface $logging
    ) {
        parent::__construct(
            $variables,
            $arrays,
            $attributeHelper,
            $productFeedCustomHelper,
            $feedFile,
            $superAttributesResource,
            $storeHelper,
            $logging
        );
    }

    /**
     * Checks whether the store view has an OpenAI feed.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->config->isEnabled($storeId);
    }

    /**
     * Checks whether the delta export updates the changed products in the feed of the store view.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function useForDelta(int $storeId): bool
    {
        return $this->config->useForDelta($storeId);
    }

    /**
     * The full export follows the schedule of the settings.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isScheduled(int $storeId): bool
    {
        return true;
    }

    /**
     * Returns the schedule of the full export.
     *
     * @param int $storeId
     *
     * @return string[]
     */
    public function getScheduleExpression(int $storeId): array
    {
        $schedule = $this->config->getSchedule();

        return $schedule !== '' ? [$schedule] : [];
    }

    /**
     * Returns the name of the feed in the log.
     *
     * @return string
     */
    protected function getFeedName(): string
    {
        return 'OpenAI';
    }

    /**
     * Returns the field with the ID of the row.
     *
     * @return string
     */
    protected function getIdField(): string
    {
        return 'item_id';
    }

    /**
     * Returns the field with the address of the product page.
     *
     * @return string
     */
    protected function getLinkField(): string
    {
        return 'url';
    }

    /**
     * Returns the fields that variants do not take from their parent.
     *
     * @return string[]
     */
    protected function getOwnVariantFields(): array
    {
        return self::OWN_VARIANT_FIELDS;
    }

    /**
     * Returns the fields that the integration computes for every row.
     *
     * @return string[]
     */
    protected function getComputedFields(): array
    {
        return self::COMPUTED_FIELDS;
    }

    /**
     * Returns the values of the settings that all rows of the store view have.
     *
     * @param int $storeId
     *
     * @return array
     * @phpstan-return array<string, mixed>
     * @throws NoSuchEntityException
     */
    protected function getStoreValues(int $storeId): array
    {
        $store = $this->storeHelper->getStore($storeId);
        $sellerName = $this->config->getSellerName($storeId, $store->getFrontendName());
        $defaultBrand = $this->config->getDefaultBrand($storeId);
        $returnPolicy = $this->config->getReturnPolicy($storeId);

        if ($returnPolicy !== '' && preg_match('#^https?://#i', $returnPolicy) !== 1) {
            $returnPolicy = $store->getBaseUrl() . ltrim($returnPolicy, '/');
        }

        return [
            'brand'                   => $defaultBrand !== '' ? $defaultBrand : $sellerName,
            'seller_name'             => $sellerName,
            'seller_url'              => $store->getBaseUrl(),
            'target_countries'        => $this->config->getTargetCountries($storeId),
            'store_country'           => $this->config->getStoreCountry($storeId),
            'item_weight_unit'        => $this->config->getWeightUnit($storeId),
            'accepts_returns'         => $this->config->acceptsReturns($storeId),
            'return_deadline_in_days' => $this->config->getReturnDeadlineInDays($storeId),
            'return_policy'           => $returnPolicy
        ];
    }

    /**
     * Returns the group of the variant and the values it differs in.
     *
     * @param string $parentId ID of the row of the parent
     * @param array $variantValues
     * @phpstan-param list<array{attribute_code: string, label: string, value: string}> $variantValues
     *
     * @return array
     * @phpstan-return array<string, mixed>
     */
    protected function getVariantFields(string $parentId, array $variantValues): array
    {
        return [
            'group_id'               => $parentId,
            'listing_has_variations' => true,
            'variant_dict'           => array_column($variantValues, 'value', 'label')
        ];
    }

    /**
     * Checks the values and returns the row, and the required fields that it misses.
     *
     * @param array $values
     * @phpstan-param array<string, mixed> $values
     *
     * @return array
     * @phpstan-return array{row: array<string, mixed>, missing: string[]}
     */
    protected function buildRow(array $values): array
    {
        return $this->row->build($values);
    }

    /**
     * Returns the number of reviews and the average rating of the product.
     *
     * @param array $productData
     * @param array $reviewSummary
     * @phpstan-param array<string, mixed> $productData
     * @phpstan-param array<string, mixed> $reviewSummary
     *
     * @return array
     * @phpstan-return array<string, mixed>
     */
    protected function getProductValues(array $productData, array $reviewSummary): array
    {
        $reviewCount = $reviewSummary[ 'reviews_count' ] ?? null;
        $ratingSummary = $reviewSummary[ 'rating_summary' ] ?? null;

        if (! is_numeric($reviewCount) || (int)$reviewCount === 0) {
            return [];
        }

        $values = ['review_count' => (int)$reviewCount];

        if (is_numeric($ratingSummary) && (float)$ratingSummary > 0) {
            // Magento keeps the average rating in percent
            $values[ 'star_rating' ] = number_format((float)$ratingSummary / 20, 2, '.', '');
        }

        return $values;
    }
}
