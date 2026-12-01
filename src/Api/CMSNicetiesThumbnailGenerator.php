<?php

namespace Sunnysideup\CMSNiceties\Api;

use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use SilverStripe\AssetAdmin\Model\ThumbnailGenerator;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injector;
use Sunnysideup\CMSNiceties\Control\CMSNicetiesThumbnailController;
use Throwable;

/**
 * Makes sure image previews (tiles) always show in the Files section of the CMS,
 * without running out of memory.
 *
 * Out of the box, the Files section only links to thumbnails that already exist on disk
 * and nothing creates them for images that were not uploaded through the Files section
 * (older images, imports, files copied between servers, flushed or cleaned-up variants, etc...).
 *
 * Generating them while the listing is built does not scale (a folder can hold hundreds of images,
 * a site tens of thousands) and one large image can exhaust PHP memory for the whole listing.
 * Therefore, with DeferGeneration switched on (Files section), a missing thumbnail is linked to
 * CMSNicetiesThumbnailController instead. The browser requests that URL for the tiles actually
 * shown, each in its own request, so every image gets its own memory and a failure only
 * affects that one image.
 *
 * Files that show as missing only because their hash is out of date (the file is on disk)
 * are repaired on the fly, see FileHashRepair.
 *
 * Before resampling an image, we estimate how much memory it needs, raise the memory limit
 * if we can, and skip it if we cannot. Images that cannot be resampled
 * (too large, unsupported, crashed before) are remembered and fall back on the original file.
 */
class CMSNicetiesThumbnailGenerator extends ThumbnailGenerator
{
    /**
     * The memory limit will never be raised above this to resample an image.
     *
     * @var int|string
     */
    private static $max_memory_limit = '512M';

    /**
     * Images with more pixels than this are not resampled. Set to 0 to disable the limit.
     *
     * @var int
     */
    private static $max_pixels = 100000000;

    /**
     * How long (in seconds) an image that could not be resampled is left alone.
     * A flush also resets this.
     *
     * @var int
     */
    private static $blocked_ttl = 604800;

    private const int BASE_MEMORY_OVERHEAD = 16777216;

    private const int HEADER_BYTES = 524288;

    protected bool $deferGeneration = false;

    public function getDeferGeneration(): bool
    {
        return $this->deferGeneration;
    }

    public function setDeferGeneration(bool $deferGeneration): static
    {
        $this->deferGeneration = $deferGeneration;

        return $this;
    }

    public function generateThumbnail(AssetContainer $file, $width, $height)
    {
        $generates = $this->getGenerates();
        if ($generates && ! $this->prepareMemoryFor($file)) {
            $this->setGenerates(false);
        }

        try {
            return parent::generateThumbnail($file, $width, $height);
        } catch (Throwable $throwable) {
            Injector::inst()->get(LoggerInterface::class)->warning(
                'Could not create thumbnail for ' . $file->getFilename() . ': ' . $throwable->getMessage()
            );

            return null;
        } finally {
            $this->setGenerates($generates);
        }
    }

    public function generateThumbnailLink(AssetContainer $file, $width, $height, $graceful = false)
    {
        $link = parent::generateThumbnailLink($file, $width, $height, $graceful);
        if (null === $link && ! $file->exists() && FileHashRepair::singleton()->repair($file)) {
            // the file was there all along, only its hash was out of date.
            $file = File::get()->byID($file->ID) ?: $file;
            $link = parent::generateThumbnailLink($file, $width, $height, $graceful);
        }

        if (null !== $link || ! $file->exists() || ! $file->getIsImage()) {
            return $link;
        }

        if (
            $this->getDeferGeneration() &&
            ! empty($file->ID) &&
            ! $this->isBlocked($file, $width, $height)
        ) {
            return CMSNicetiesThumbnailController::link_for((int) $file->ID, (int) $width, (int) $height);
        }

        return $this->hasUrlLinks($file) ? $file->getURL() : null;
    }

    /**
     * The size limit is there to protect inline (base64) thumbnails,
     * it is not relevant for thumbnails that are linked to by URL.
     */
    public function generateLink(?AssetContainer $thumbnail = null)
    {
        if ($thumbnail instanceof AssetContainer && $thumbnail->exists() && $thumbnail->getIsImage() && $this->hasUrlLinks($thumbnail)) {
            return $thumbnail->getURL();
        }

        return parent::generateLink($thumbnail);
    }

    public function isBlocked(AssetContainer $file, $width, $height): bool
    {
        return (bool) $this->getCache()->has($this->getBlockKey($file, $width, $height));
    }

    /**
     * Remember that we are about to resample this image (or failed to).
     * If PHP dies half way, the mark stays, so we never try this image again.
     */
    public function markBlocked(AssetContainer $file, $width, $height): void
    {
        $this->getCache()->set(
            $this->getBlockKey($file, $width, $height),
            1,
            (int) $this->config()->get('blocked_ttl')
        );
    }

    public function clearBlocked(AssetContainer $file, $width, $height): void
    {
        $this->getCache()->delete($this->getBlockKey($file, $width, $height));
    }

    protected function getCache(): CacheInterface
    {
        return Injector::inst()->get(CacheInterface::class . '.cmsnicetiesthumbnails');
    }

    protected function getBlockKey(AssetContainer $file, $width, $height): string
    {
        return md5($file->getFilename() . '|' . $file->getHash() . '|' . $width . 'x' . $height);
    }

    protected function hasUrlLinks(AssetContainer $file): bool
    {
        $rules = $this->config()->get('thumbnail_links');

        return ThumbnailGenerator::URL === ($rules[$file->getVisibility()] ?? null);
    }

    /**
     * Returns false if this image cannot (safely) be resampled.
     * If needed and possible, the memory limit is raised.
     */
    protected function prepareMemoryFor(AssetContainer $file): bool
    {
        $needed = $this->estimateMemoryNeeded($file);
        if (null === $needed) {
            return false;
        }

        $limit = Convert::memstring2bytes(ini_get('memory_limit'));
        if ($limit < 0) {
            return true;
        }

        $target = memory_get_usage() + $needed;
        if ($target <= $limit) {
            return true;
        }

        $max = Convert::memstring2bytes($this->config()->get('max_memory_limit'));
        if ($max > 0 && $target > $max) {
            return false;
        }

        // Environment::increaseMemoryLimitTo() cannot be used: it never goes above the current limit.
        @ini_set('memory_limit', (string) $target);

        $limit = Convert::memstring2bytes(ini_get('memory_limit'));

        return $limit < 0 || $target <= $limit;
    }

    /**
     * Estimated peak memory (bytes) to resample this image, null if it should not be resampled at all.
     */
    protected function estimateMemoryNeeded(AssetContainer $file): ?int
    {
        if ('svg' === strtolower(pathinfo((string) $file->getFilename(), PATHINFO_EXTENSION))) {
            return null;
        }

        $fileSize = (int) $file->getAbsoluteSize();
        $needed = self::BASE_MEMORY_OVERHEAD + ($fileSize * 3);

        [$width, $height] = $this->readDimensions($file);
        $pixels = $width * $height;
        $maxPixels = (int) $this->config()->get('max_pixels');
        if ($maxPixels > 0 && $pixels > $maxPixels) {
            return null;
        }

        // Imagick keeps the decoded pixels outside of the PHP memory limit, GD does not.
        if ($this->usesGd()) {
            $needed += $pixels > 0 ? $pixels * 4 * 2 : $fileSize * 20;
        }

        return $needed;
    }

    protected function usesGd(): bool
    {
        return str_contains(Injector::inst()->get('InterventionImageDriver')::class, '\\Gd\\');
    }

    /**
     * Reads the dimensions from the file header only, so the image is not loaded into memory.
     *
     * @return array{0: int, 1: int}
     */
    protected function readDimensions(AssetContainer $file): array
    {
        $stream = $file->getStream();
        if (! is_resource($stream)) {
            return [0, 0];
        }

        try {
            $data = (string) stream_get_contents($stream, self::HEADER_BYTES);
        } finally {
            fclose($stream);
        }

        $info = '' !== $data ? @getimagesizefromstring($data) : false;

        return $info ? [(int) $info[0], (int) $info[1]] : [0, 0];
    }
}
