<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Block\Adminhtml\Attribute;

use Magento\Framework\Data\Form\Element\Fieldset;

/**
 * The form of a feed attribute of the OpenAI feed.
 */
class Form extends \Infrangible\CatalogProductFeed\Block\Adminhtml\Attribute\Form
{
    /**
     * Adds the position in the feed.
     *
     * @param \Magento\Framework\Data\Form $form
     * @param Fieldset $attributeDataFieldSet
     *
     * @return void
     */
    protected function prepareAttributeFields(
        \Magento\Framework\Data\Form $form,
        Fieldset $attributeDataFieldSet
    ): void {
        $this->addTextField($attributeDataFieldSet, 'position', __('Position')->render());
    }
}
