<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiProductFeed\Model\OpenAi;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\File\WriteInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;

/**
 * The feed file of a store view in pub/media/ai_product_feed/openai, one product per line as JSON (JSON Lines), and
 * the index of the products in its rows in var/ai_product_feed/openai, which the delta export needs.
 *
 * The full export writes a temporary file and replaces the feed when it is complete, so OpenAI never fetches a part.
 */
class FeedFile
{
    /** The directory of the feeds in pub/media and of the indexes in var. */
    public const DIRECTORY = 'ai_product_feed/openai';

    /** @var WriteInterface|null the temporary file of the running full export */
    private ?WriteInterface $stream = null;

    /**
     * @param Filesystem $filesystem
     */
    public function __construct(protected Filesystem $filesystem)
    {
    }

    /**
     * Returns the path of the feed of the store view in pub/media.
     *
     * @param string $storeCode
     *
     * @return string
     */
    public function getPath(string $storeCode): string
    {
        return sprintf('%s/%s.jsonl', self::DIRECTORY, $storeCode);
    }

    /**
     * Returns the address of the feed of the store view.
     *
     * @param Store $store
     *
     * @return string
     */
    public function getUrl(Store $store): string
    {
        return rtrim($store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA), '/') . '/' .
            $this->getPath($store->getCode());
    }

    /**
     * Checks whether the feed of the store view exists.
     *
     * @param string $storeCode
     *
     * @return bool
     */
    public function exists(string $storeCode): bool
    {
        return $this->filesystem->getDirectoryRead(DirectoryList::MEDIA)->isFile($this->getPath($storeCode));
    }

    /**
     * Starts the temporary file of a full export.
     *
     * @param string $storeCode
     *
     * @return void
     * @throws FileSystemException
     */
    public function start(string $storeCode): void
    {
        $this->stream = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA)->openFile(
            $this->getTemporaryPath($storeCode)
        );
    }

    /**
     * Writes a row to the temporary file of the full export.
     *
     * @param array $row
     * @phpstan-param array<string, mixed> $row
     *
     * @return void
     * @throws FileSystemException
     */
    public function write(array $row): void
    {
        $this->stream?->write($this->encode($row));
    }

    /**
     * Replaces the feed with the temporary file of the full export.
     *
     * @param string $storeCode
     *
     * @return void
     * @throws FileSystemException
     */
    public function finish(string $storeCode): void
    {
        if ($this->stream === null) {
            return;
        }

        $this->stream->close();
        $this->stream = null;

        $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA)->renameFile(
            $this->getTemporaryPath($storeCode),
            $this->getPath($storeCode)
        );
    }

    /**
     * Returns the rows of the feed by item ID.
     *
     * @param string $storeCode
     *
     * @return array
     * @phpstan-return array<string, array<string, mixed>>
     * @throws FileSystemException
     */
    public function readRows(string $storeCode): array
    {
        if (! $this->exists($storeCode)) {
            return [];
        }

        $rows = [];
        $content = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA)->readFile($this->getPath($storeCode));

        foreach (explode("\n", $content) as $line) {
            $row = json_decode($line, true);

            if (is_array($row) && isset($row[ 'item_id' ]) && is_string($row[ 'item_id' ])) {
                $rows[ $row[ 'item_id' ] ] = array_combine(array_map('strval', array_keys($row)), $row);
            }
        }

        return $rows;
    }

    /**
     * Replaces the feed with the rows.
     *
     * @param string $storeCode
     * @param array $rows
     * @phpstan-param array<string, array<string, mixed>> $rows
     *
     * @return void
     * @throws FileSystemException
     */
    public function writeRows(string $storeCode, array $rows): void
    {
        $this->start($storeCode);

        foreach ($rows as $row) {
            $this->write($row);
        }

        $this->finish($storeCode);
    }

    /**
     * Returns the item IDs of the rows by product ID.
     *
     * @param string $storeCode
     *
     * @return array
     * @phpstan-return array<string, list<string>>
     * @throws FileSystemException
     */
    public function readIndex(string $storeCode): array
    {
        $directory = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR);
        $path = $this->getIndexPath($storeCode);

        if (! $directory->isFile($path)) {
            return [];
        }

        $index = json_decode($directory->readFile($path), true);

        if (! is_array($index)) {
            return [];
        }

        $result = [];

        foreach ($index as $productId => $itemIds) {
            if (is_array($itemIds)) {
                $result[ (string)$productId ] = array_values(array_filter($itemIds, 'is_string'));
            }
        }

        return $result;
    }

    /**
     * Saves the item IDs of the rows by product ID.
     *
     * @param string $storeCode
     * @param array $index
     * @phpstan-param array<string, list<string>> $index
     *
     * @return void
     * @throws FileSystemException
     */
    public function writeIndex(string $storeCode, array $index): void
    {
        $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR)->writeFile(
            $this->getIndexPath($storeCode),
            (string)json_encode($index)
        );
    }

    /**
     * Returns the row as line of JSON.
     *
     * @param array $row
     * @phpstan-param array<string, mixed> $row
     *
     * @return string
     */
    private function encode(array $row): string
    {
        return json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) .
            "\n";
    }

    /**
     * Returns the path of the temporary file of the full export in pub/media.
     *
     * @param string $storeCode
     *
     * @return string
     */
    private function getTemporaryPath(string $storeCode): string
    {
        return $this->getPath($storeCode) . '.tmp';
    }

    /**
     * Returns the path of the index of the store view in var.
     *
     * @param string $storeCode
     *
     * @return string
     */
    private function getIndexPath(string $storeCode): string
    {
        return sprintf('%s/%s.json', self::DIRECTORY, $storeCode);
    }
}
