<?php

declare(strict_types=1);

namespace Sunnysideup\CMSNiceties\Extensions;

use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\ORM\DataObject;

class DependentPagesSubsiteExtension extends Extension
{
    private static bool $enabled = false;

    private static bool $hide_empty_subsite_column = false;

    public function updateCMSFields(FieldList $fields): void
    {
        if (!Config::inst()->get(self::class, 'enabled')) {
            return;
        }

        $grid = $fields->dataFieldByName('DependentPages');
        if (!$grid instanceof GridField) {
            return;
        }

        $columns = $grid->getConfig()->getComponentByType(GridFieldDataColumns::class);
        if (!$columns) {
            return;
        }
        $displayFields = $columns->getDisplayFields($grid);
        if (!array_key_exists('Subsite.Title', $displayFields)) {
            return;
        }

        if (Config::inst()->get(self::class, 'hide_empty_subsite_column')) {
            $hasSubsite = false;
            foreach ($grid->getList() as $record) {
                if ($record instanceof DataObject && self::hasSubsite($record)) {
                    $hasSubsite = true;
                    break;
                }
            }
            if (!$hasSubsite) {
                unset($displayFields['Subsite.Title']);
                $columns->setDisplayFields($displayFields);
                return;
            }
        }

        // Backlinks can point to content objects without a Subsite relation.
        $grid->addDataFields([
            'Subsite.Title' => static function (DataObject $record) {
                if (!self::hasSubsite($record)) {
                    return null;
                }

                return $record->relField('Subsite.Title');
            },
        ]);
    }

    private static function hasSubsite(DataObject $record): bool
    {
        return isset($record->hasOne()['Subsite']) || ClassInfo::hasMethod($record, 'Subsite');
    }
}
