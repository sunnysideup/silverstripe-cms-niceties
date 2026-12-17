<?php

declare(strict_types=1);

namespace Sunnysideup\CMSNiceties\Extensions;

use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;

/**
 * Removes fields from the SiteTree CMS and Settings forms by name, for fields
 * added by modules we do not own. The values stay in the database.
 */
class HideCMSFieldsExtension extends Extension
{
    /**
     * Field names to remove from the SiteTree forms.
     * Names that do not exist (module not installed) are ignored.
     *
     * @var string[]
     */
    private static array $fields_to_hide = [
        // firesphere/cspheaders: editors should not allow inline CSS/JS per page
        'AllowCSSInline',
        'AllowJSInline',
    ];

    public function updateCMSFields(FieldList $fields): void
    {
        $this->hideFields($fields);
    }

    public function updateSettingsFields(FieldList $fields): void
    {
        $this->hideFields($fields);
    }

    protected function hideFields(FieldList $fields): void
    {
        $names = Config::inst()->get(static::class, 'fields_to_hide');
        if (is_array($names) && $names !== []) {
            $fields->removeByName($names);
        }
    }
}
