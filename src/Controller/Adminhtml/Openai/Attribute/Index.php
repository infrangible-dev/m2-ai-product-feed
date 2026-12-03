<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Controller\Adminhtml\Openai\Attribute;

use Infrangible\AiProductFeed\Traits\OpenAiAttribute;

/**
 * The list of the feed attributes of the OpenAI feed.
 */
class Index extends \Infrangible\CatalogProductFeed\Controller\Backend\ProductFeed\Attribute\Index
{
    use OpenAiAttribute;
}
