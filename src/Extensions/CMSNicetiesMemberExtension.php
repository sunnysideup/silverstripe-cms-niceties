<?php

namespace Sunnysideup\CMSNiceties\Extensions;

use SilverStripe\Forms\FormField;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\DatetimeField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\NumericField;
use SilverStripe\Security\Permission;

/**
 * Class \Sunnysideup\CMSNiceties\Extensions\CMSNicetiesMemberExtension
 *
 * @property Member|CMSNicetiesMemberExtension $owner
 */
class CMSNicetiesMemberExtension extends Extension
{
    private static $fix_locales = [
        'af_ZA' => 'en_GB',
    ];

    public function onBeforeWrite()
    {
        $owner = $this->getOwner();
        $localeFixes = Config::inst()->get(self::class, 'fix_locales') ?: [];
        $owner->Locale = $localeFixes[$owner->Locale] ?? $owner->Locale;
    }

    /**
     * Update Fields
     */
    public function updateCMSFields(FieldList $fields)
    {
        $owner = $this->getOwner();
        if (! $owner->exists()) {
            //ugly-ish but works. Defaults and populateDefaults don't.
            $owner->Locale = 'en_GB';
        }

        if ($fields->fieldByName('Root.Main.LoginToken') instanceof FormField || $fields->dataFieldByName('LoginToken') instanceof FormField) {
            $fields->removeByName('LoginToken');
        }

        if ($fields->fieldByName('Root.Main.TokenExpiry') instanceof FormField || $fields->dataFieldByName('TokenExpiry') instanceof FormField) {
            $fields->removeByName('TokenExpiry');
        }
        if (Permission::check('ADMIN')) {
            $fields->addFieldsToTab('Root.Security', [
                DatetimeField::create('LockedOutUntil', 'Locked Out Until'),
                NumericField::create('FailedLoginCount', 'Failed Login Count'),
            ]);
        }
        // $fields->replaceField('FailedLoginCount', NumericField::create('FailedLoginCount', 'Failed Login Count'));
    }
}
