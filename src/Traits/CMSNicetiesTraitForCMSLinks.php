<?php

namespace Sunnysideup\CMSNiceties\Traits;

use SilverStripe\Admin\ModelAdmin;
// use SilverStripe\Forms\GridField\GridFieldArchiveAction;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\HTMLReadonlyField;
use Sunnysideup\CmsEditLinkField\Api\CMSEditLinkAPI;

trait CMSNicetiesTraitForCMSLinks
{
    protected static array $cms_edit_link_cache = [];

    public function CMSEditLink()
    {
        if ($this instanceof SiteTree) {
            return parent::CMSEditLink();
        }

        // finding the edit link is quite expensive and templates often ask for it several times.
        if (!$this->exists()) {
            return CMSEditLinkAPI::find_edit_link_for_object($this);
        }

        return self::$cms_edit_link_cache[$this->ClassName . '_' . $this->ID] ??= CMSEditLinkAPI::find_edit_link_for_object($this);
    }

    public function CMSEditLinkLimited(): string
    {
        return CMSEditLinkAPI::find_edit_link_for_object($this);
    }

    public function CMSEditLinkField(string $relName, string $name = ''): HTMLReadonlyField
    {
        $obj = $this->{$relName}();
        if ($name === '' || $name === '0') {
            $nameOptions = $this->fieldLabels();
            $name = $nameOptions[$relName] ?? $nameOptions[$relName . 'ID'] ?? 'error';
        }

        if ($obj && $obj->exists()) {
            $value = '<a href="' . $obj->CMSEditLink() . '">' . $obj->getTitle() . '</a>';
        } else {
            $value = '<em>(none)</em>';
        }

        return HTMLReadonlyField::create(
            $relName . 'Link',
            $name,
            $value
        );
    }

    public function CMSAddLink(): string
    {
        return CMSEditLinkAPI::find_add_link_for_object($this->ClassName);
    }

    public function CMSListLink(): string
    {
        $controller = $this->myModelAdminController();
        if ($controller) {
            return $controller->getLinkForModelClass($this->ClassName);
        }

        return '404-cms-list-link-not-found';
    }

    /**
     * @return null|ModelAdmin
     */
    protected function myModelAdminController()
    {
        $modelAdminClassName = $this->Config()->get('primary_model_admin_class');
        if ($modelAdminClassName) {
            return Injector::inst()->get($modelAdminClassName);
        }

        return null;
    }

    /**
     * Sanitise a model class' name for inclusion in a link.
     */
    protected function sanitisedClassName(): string
    {
        $className = (string) $this->hasMethod('classNameForModelAdmin') !== '' && (string) $this->hasMethod('classNameForModelAdmin') !== '0' ? $this->classNameForModelAdmin() : $this->ClassName;

        return str_replace('\\', '-', $className);
    }
}
