<?php

namespace Sunnysideup\CMSNiceties\Api;

use Psr\Log\LoggerInterface;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Flysystem\FlysystemAssetStore;
use SilverStripe\Assets\Folder;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Assets\Storage\AssetStore;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\DB;
use Throwable;

/**
 * Repairs a file record whose hash does not match the file on disk.
 *
 * The Files section treats such a file as "missing" (no preview, broken image),
 * even though the file is right there in the (public) assets folder.
 * This typically happens after files were copied around, migrated, or overwritten outside of Silverstripe.
 *
 * The hash of the record (draft, live and the current version) is set to the hash of the file on disk.
 * Only public files that are not found are looked at, so there is no cost for healthy files.
 *
 * For all files in one go, use the `fix-hashes` task of sunnysideup/resize-all-images.
 */
class FileHashRepair
{
    use Injectable;
    use Configurable;

    /**
     * Repair bad hashes while browsing the Files section.
     *
     * @var bool
     */
    private static $enabled = true;

    /**
     * Returns true if the hash was repaired. Reload the file afterwards.
     */
    public function repair(AssetContainer $file): bool
    {
        if (! $this->config()->get('enabled')) {
            return false;
        }

        if (! $file instanceof File || $file instanceof Folder || empty($file->ID)) {
            return false;
        }

        $filename = (string) $file->getFilename();
        $oldHash = (string) $file->getHash();
        if ('' === $filename || '' === $oldHash || ! $file->canEdit()) {
            return false;
        }

        try {
            $store = Injector::inst()->get(AssetStore::class);
            if (! $store instanceof FlysystemAssetStore) {
                return false;
            }

            $filesystem = $store->getPublicFilesystem();
            if (! $filesystem->has($filename)) {
                return false;
            }

            $stream = $filesystem->readStream($filename);
            if (! is_resource($stream)) {
                return false;
            }

            try {
                $context = hash_init('sha1');
                hash_update_stream($context, $stream);
                $newHash = hash_final($context);
            } finally {
                fclose($stream);
            }

            if ($newHash === $oldHash) {
                return false;
            }

            $id = (int) $file->ID;
            foreach (['File', 'File_Live'] as $table) {
                DB::prepared_query(
                    'UPDATE "' . $table . '" SET "FileHash" = ? WHERE "ID" = ? AND "FileHash" = ?',
                    [$newHash, $id, $oldHash]
                );
            }

            DB::prepared_query(
                'UPDATE "File_Versions" SET "FileHash" = ? WHERE "RecordID" = ? AND "FileHash" = ?',
                [$newHash, $id, $oldHash]
            );

            Injector::inst()->get(LoggerInterface::class)->info(
                sprintf('Repaired hash of %s (#%d): %s => %s', $filename, $id, $oldHash, $newHash)
            );

            return true;
        } catch (Throwable $throwable) {
            Injector::inst()->get(LoggerInterface::class)->warning(
                'Could not repair hash of ' . $filename . ': ' . $throwable->getMessage()
            );

            return false;
        }
    }
}
