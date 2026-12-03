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
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Store\Model\Store;

/**
 * Shows the addresses of the OpenAI feeds: of the store view of the scope, or of all store views.
 */
class FeedUrl extends Field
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
     * Returns the addresses as list, with a note for feeds that were not exported yet.
     *
     * @param AbstractElement $element
     *
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        $lines = [];

        foreach ($this->getScopeStores() as $store) {
            $url = $this->feedFile->getUrl($store);
            $line = sprintf(
                '%s: <a href="%s" target="_blank" rel="noopener">%s</a>',
                $this->_escaper->escapeHtml($store->getName()),
                $this->_escaper->escapeUrl($url),
                $this->_escaper->escapeHtml($url)
            );

            if (! $this->feedFile->exists($store->getCode())) {
                $line .= ' ' . $this->_escaper->escapeHtml(__('(not exported yet)')->render());
            }

            $lines[] = $line;
        }

        return implode('<br>', $lines);
    }

    /**
     * Returns the store views of the scope of the settings page.
     *
     * @return Store[]
     */
    private function getScopeStores(): array
    {
        $storeId = $this->getRequest()->getParam('store');
        $websiteId = $this->getRequest()->getParam('website');
        $stores = [];

        foreach ($this->_storeManager->getStores() as $store) {
            if (! $store instanceof Store) {
                continue;
            }

            if (is_scalar($storeId) && (string)$storeId !== '' && (string)$store->getId() !== (string)$storeId) {
                continue;
            }

            if (is_scalar($websiteId) && (string)$websiteId !== '' &&
                (string)$store->getWebsiteId() !== (string)$websiteId) {
                continue;
            }

            $stores[] = $store;
        }

        return $stores;
    }
}
