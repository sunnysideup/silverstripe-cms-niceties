<?php

namespace Sunnysideup\CMSNiceties\Api;

use SilverStripe\Assets\File;
use SilverStripe\Assets\Folder;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use Sunnysideup\ResizeAllImages\Api\FileHasher;

/**
 * Repairs a file record whose hash does not match the file on disk.
 *
 * The Files section treats such a file as "missing" (no preview, broken image),
 * even though the file is right there. This typically happens after files were copied around,
 * migrated, or overwritten outside of Silverstripe.
 *
 * The fixing itself is done by the central FileHasher of sunnysideup/resize-all-images
 * (draft, live and versions). This class only decides if we may do it here: it is switched on
 * by config, and the member must be allowed to edit the file.
 * Callers only ask for files that are missing, so there is no cost for healthy files.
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

        if (! $file instanceof File || $file instanceof Folder || empty($file->ID) || ! $file->canEdit()) {
            return false;
        }

        return FileHasher::singleton()->fix($file)['status'] === FileHasher::STATUS_FIXED;
    }
}
