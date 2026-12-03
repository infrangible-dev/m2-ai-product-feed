<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Block\Adminhtml\Attribute;

use Exception;
use Infrangible\AiProductFeed\Model\Integration\OpenAi;
use Infrangible\CatalogProductFeed\Model\ResourceModel\Attribute\Collection;
use Magento\Framework\Data\Collection\AbstractDb;

/**
 * The grid of the feed attributes of the OpenAI feed.
 */
class Grid extends \Infrangible\CatalogProductFeed\Block\Adminhtml\Attribute\Grid
{
    /**
     * Shows only the feed attributes of the OpenAI feed.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    protected function prepareCollection(AbstractDb $collection): void
    {
        if ($collection instanceof Collection) {
            $collection->filterByIntegration(OpenAi::NAME);
            $collection->orderByPosition();
        }
    }

    /**
     * Adds the position in the feed.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareAttributeFields(): void
    {
        $this->addNumberColumn('position', __('Position')->render());
    }

    /**
     * Returns the columns that are hidden: none.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return [];
    }
}
