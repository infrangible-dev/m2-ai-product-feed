<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Controller\Adminhtml\Openai\Attribute;

use Infrangible\AiProductFeed\Model\Integration\OpenAi;
use Infrangible\AiProductFeed\Traits\OpenAiAttribute;
use Magento\Framework\Model\AbstractModel;

/**
 * Saves a feed attribute of the OpenAI feed.
 */
class Save extends \Infrangible\CatalogProductFeed\Controller\Backend\ProductFeed\Attribute\Save
{
    use OpenAiAttribute;

    /**
     * Assigns the feed attribute to the OpenAI feed.
     *
     * @param AbstractModel $object
     *
     * @return void
     */
    protected function beforeSave(AbstractModel $object): void
    {
        parent::beforeSave($object);

        $object->setData('integration', OpenAi::NAME);
    }
}
