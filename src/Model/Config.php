<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model;

use FeWeDev\Base\Variables;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings of the OpenAI product feed.
 */
class Config
{
    /** The group of the settings of the OpenAI feed. */
    public const OPENAI = 'infrangible_aiproductfeed/openai/';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param Variables $variables
     */
    public function __construct(protected ScopeConfigInterface $scopeConfig, protected Variables $variables)
    {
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
        return $this->scopeConfig->isSetFlag(self::OPENAI . 'enable', ScopeInterface::SCOPE_STORE, $storeId);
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
        return $this->scopeConfig->isSetFlag(self::OPENAI . 'use_for_delta', ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Returns the cron expression of the full export.
     *
     * @return string
     */
    public function getSchedule(): string
    {
        return trim($this->getValue('schedule'));
    }

    /**
     * Returns the seller name: the setting, else the store name of the store information, else the store view name.
     *
     * @param int $storeId
     * @param string $storeViewName
     *
     * @return string
     */
    public function getSellerName(int $storeId, string $storeViewName): string
    {
        $sellerName = trim($this->getValue('seller_name', $storeId));

        if ($sellerName === '') {
            $sellerName = trim(
                $this->variables->stringValueOrDefault(
                    $this->scopeConfig->getValue(
                        'general/store_information/name',
                        ScopeInterface::SCOPE_STORE,
                        $storeId
                    )
                )
            );
        }

        return $sellerName !== '' ? $sellerName : $storeViewName;
    }

    /**
     * Returns the brand of products without brand, empty for the seller name.
     *
     * @param int $storeId
     *
     * @return string
     */
    public function getDefaultBrand(int $storeId): string
    {
        return trim($this->getValue('brand', $storeId));
    }

    /**
     * Returns the codes of the countries the products are offered in.
     *
     * @param int $storeId
     *
     * @return string[]
     */
    public function getTargetCountries(int $storeId): array
    {
        return array_values(
            array_filter(
                array_map(
                    static fn(string $country): string => strtoupper(trim($country)),
                    explode(',', $this->getValue('target_countries', $storeId))
                ),
                static fn(string $country): bool => $country !== ''
            )
        );
    }

    /**
     * Returns the code of the country of the store.
     *
     * @param int $storeId
     *
     * @return string
     */
    public function getStoreCountry(int $storeId): string
    {
        return strtoupper(trim($this->getValue('store_country', $storeId)));
    }

    /**
     * Checks whether the store accepts returns.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function acceptsReturns(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::OPENAI . 'accepts_returns', ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Returns the days in which products can be returned, 0 if not set.
     *
     * @param int $storeId
     *
     * @return int
     */
    public function getReturnDeadlineInDays(int $storeId): int
    {
        $days = trim($this->getValue('return_deadline_in_days', $storeId));

        return preg_match('/^\d+$/', $days) === 1 ? (int)$days : 0;
    }

    /**
     * Returns the address of the return policy as entered, absolute or relative to the store.
     *
     * @param int $storeId
     *
     * @return string
     */
    public function getReturnPolicy(int $storeId): string
    {
        return trim($this->getValue('return_policy', $storeId));
    }

    /**
     * Returns the weight unit of the store: kg or lb.
     *
     * @param int $storeId
     *
     * @return string
     */
    public function getWeightUnit(int $storeId): string
    {
        $weightUnit = $this->variables->stringValueOrDefault(
            $this->scopeConfig->getValue('general/locale/weight_unit', ScopeInterface::SCOPE_STORE, $storeId)
        );

        return $weightUnit === 'kgs' ? 'kg' : 'lb';
    }

    /**
     * Returns the setting of the OpenAI feed as string.
     *
     * @param string $field
     * @param int|null $storeId null for the default scope
     *
     * @return string
     */
    private function getValue(string $field, ?int $storeId = null): string
    {
        $value = $storeId === null ? $this->scopeConfig->getValue(self::OPENAI . $field) :
            $this->scopeConfig->getValue(self::OPENAI . $field, ScopeInterface::SCOPE_STORE, $storeId);

        return $this->variables->stringValueOrDefault($value);
    }
}
