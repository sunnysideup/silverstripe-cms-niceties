<?php

declare(strict_types=1);

namespace Sunnysideup\CMSNiceties\Extensions;

use SilverStripe\CMS\Controllers\CMSMain;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\Form;

/**
 * Sorts the "Page type" options in the CMS page search form alphabetically.
 *
 * @property CMSMain|CMSMainSearchFormExtension $owner
 */
class CMSMainSearchFormExtension extends Extension
{
    public function updateSearchForm(Form $form)
    {
        $field = null;
        foreach (['Search__ClassName', 'q[ClassName]', 'ClassName'] as $name) {
            $field = $form->Fields()->dataFieldByName($name);
            if ($field) {
                break;
            }
        }

        if ($field instanceof DropdownField) {
            $source = $field->getSource();
            if (is_array($source)) {
                asort($source, SORT_NATURAL | SORT_FLAG_CASE);
                $field->setSource($source);
            }
        }
    }
}
