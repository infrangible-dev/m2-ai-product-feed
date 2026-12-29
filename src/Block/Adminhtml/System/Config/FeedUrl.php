<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Block\Adminhtml\System\Config;

use Infrangible\AiProductFeed\Model\OpenAi\FeedFile;
use Magento\Backend\Block\Template\Context;

/**
 * Shows the addresses of the OpenAI feeds: of the store view of the scope, or of all store views.
 */
class FeedUrl extends \Infrangible\CatalogProductFeed\Block\Adminhtml\System\Config\FeedUrl
{
    /**
     * @param Context $context
     * @param FeedFile $feedFile
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(Context $context, protected FeedFile $feedFile, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * Returns the OpenAI feeds.
     *
     * @return FeedFile
     */
    protected function getFeedFile(): FeedFile
    {
        return $this->feedFile;
    }
}
