<?php

namespace Sunnysideup\CMSNiceties\Control;

use SilverStripe\AssetAdmin\Controller\AssetAdmin;
use SilverStripe\AssetAdmin\Controller\AssetAdminOpen;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Storage\AssetStore;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injector;
use Sunnysideup\CMSNiceties\Api\CMSNicetiesThumbnailGenerator;
use Throwable;

/**
 * Creates the thumbnail of one image, when the browser asks for it, and sends the browser to it.
 * See CMSNicetiesThumbnailGenerator.
 *
 * If the thumbnail cannot be made, the browser is sent to the original file so there is always a preview.
 */
class CMSNicetiesThumbnailController extends Controller
{
    private const string URL_SEGMENT = 'cms-niceties-thumbnail';

    private static $allowed_actions = [
        'index',
    ];

    public static function link_for(int $id, int $width, int $height): string
    {
        return Controller::join_links(Director::baseURL(), self::URL_SEGMENT, $id, $width, $height);
    }

    public function index(HTTPRequest $request): HTTPResponse
    {
        $id = (int) $request->param('ID');
        $width = (int) $request->param('Width');
        $height = (int) $request->param('Height');

        if (! AssetAdminOpen::singleton()->canView()) {
            return $this->respond(403);
        }

        if (! in_array([$width, $height], $this->getAllowedSizes(), true)) {
            return $this->respond(400);
        }

        /** @var File|null $file */
        $file = File::get()->byID($id);
        if (! $file || ! $file->exists() || ! $file->canView() || ! $file->getIsImage()) {
            return $this->respond(404);
        }

        Environment::increaseTimeLimitTo(120);

        $originalUrl = (string) $file->getURL();
        $generator = Injector::inst()->create(CMSNicetiesThumbnailGenerator::class);
        $generator->setGenerates(true);

        // if PHP dies half way, this mark stays and the image is not tried again.
        $generator->markBlocked($file, $width, $height);
        try {
            $thumbnail = $generator->generateThumbnail($file, $width, $height);
        } catch (Throwable) {
            $thumbnail = null;
        }

        if ($thumbnail && $thumbnail->exists() && $thumbnail->getIsImage()) {
            $generator->clearBlocked($file, $width, $height);
            if (AssetStore::VISIBILITY_PUBLIC === $thumbnail->getVisibility()) {
                return $this->redirectTo($thumbnail->getURL());
            }

            return $this->respond(200)
                ->addHeader('Content-Type', $thumbnail->getMimeType())
                ->setBody($thumbnail->getString());
        }

        return $this->redirectTo($originalUrl);
    }

    /**
     * Only the sizes the CMS uses, so this cannot be abused to make any size of image.
     *
     * @return array<int, array{0: int, 1: int}>
     */
    protected function getAllowedSizes(): array
    {
        return [
            [
                (int) UploadField::config()->uninherited('thumbnail_width'),
                (int) UploadField::config()->uninherited('thumbnail_height'),
            ],
            [
                (int) AssetAdmin::config()->uninherited('thumbnail_width'),
                (int) AssetAdmin::config()->uninherited('thumbnail_height'),
            ],
        ];
    }

    protected function redirectTo(string $url): HTTPResponse
    {
        return $this->respond(302)->addHeader('Location', $url);
    }

    protected function respond(int $status): HTTPResponse
    {
        return HTTPResponse::create('', $status)->addHeader('Cache-Control', 'no-store');
    }
}
