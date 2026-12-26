# Silverstripe CMS Niceties
[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-cms-niceties.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-cms-niceties)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-cms-niceties/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-cms-niceties/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-cms-niceties/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-cms-niceties?branch=master)

[![Latest Stable Version](https://poser.pugx.org/sunnysideup/cms-niceties/version)](https://packagist.org/packages/sunnysideup/cms-niceties)
[![License](https://poser.pugx.org/sunnysideup/cms-niceties/license)](https://packagist.org/packages/sunnysideup/cms-niceties)
[![Monthly Downloads](https://poser.pugx.org/sunnysideup/cms-niceties/d/monthly)](https://packagist.org/packages/sunnysideup/cms-niceties)


## TL;DR

### Hide CMS fields added by other modules

Removes fields from the SiteTree CMS and Settings forms by name. Data stays in the database.
`AllowCSSInline` and `AllowJSInline` (firesphere/cspheaders) are hidden by default. To change the list:

```yml
Sunnysideup\CMSNiceties\Extensions\HideCMSFieldsExtension:
  fields_to_hide:
    - SomeField
```

### Restrict a ModelAdmin to the default admin

Only the default admin (`SS_DEFAULT_ADMIN_USERNAME`) can see and open the listed ModelAdmins.
Empty by default. If no default admin is set in `.env`, nobody can access them.

```yml
SilverStripe\Admin\ModelAdmin:
  default_admin_only_modeladmins:
    - Firesphere\CSPHeaders\Admins\SRIAdmin
```

### Dependent pages with Subsites

When Subsites is installed, the dependent pages grid can contain content objects
without a `Subsite` relation. Opt in to display a blank subsite for those objects
instead of failing to render the grid:

```yml
Sunnysideup\CMSNiceties\Extensions\DependentPagesSubsiteExtension:
  enabled: true
```

Objects with a `Subsite` relation continue to show its title. The fix is disabled
by default.

To hide the subsite column when none of the dependent objects has a `Subsite`
relation, also set `hide_empty_subsite_column: true` on the same extension. The
whole dependent list is checked, including items on later grid pages. This option
is disabled by default and requires `enabled: true`.

### Files section: image previews always show

In the Files section (tile / gallery mode), core only links to thumbnails that already exist on disk and never
creates missing ones. Images that did not come in through the Files section (older images,
imports, copied assets, cleaned-up image variants) therefore show no preview.

`Sunnysideup\CMSNiceties\Api\CMSNicetiesThumbnailGenerator` replaces the core thumbnail generator for the Files section
and upload fields. Thumbnails are not made while the list is built (a site can have tens of thousands of images).
Instead:

1. The list links a missing thumbnail to `cms-niceties-thumbnail/<id>/<width>/<height>`
   (`CMSNicetiesThumbnailController`, CMS users only, only the sizes the CMS uses).
2. The browser requests that URL for the tiles that are actually shown, each in its own PHP request
   (so each image has its own memory and time).
3. The controller makes the thumbnail and redirects to it. The next time the list is loaded it links straight to the file.

Memory:

- Before resampling, memory is estimated from the file size and the pixel dimensions (read from the file header, the image is not loaded).
- If needed, the memory limit is raised for that request, up to `max_memory_limit` (default `512M`).
- Images over `max_pixels` (default 100 million) or that need more than `max_memory_limit` are not resampled.
- Before an image is resampled it is marked in a cache. If PHP dies anyway, that mark stays and the original
  image is shown from then on (one broken tile at most, once). A flush resets these marks.
- Whatever cannot be resampled (too large, SVG, errors) shows the original file for public images.

Hash repair:

- If a thumbnail is asked for a file that is missing, the hash of the file record may just be out of date (the file is there). `FileHashRepair` then asks the central `FileHasher` of `sunnysideup/resize-all-images` to fix it (draft, live and versions), if the member can edit the file. Switch off with `Sunnysideup\CMSNiceties\Api\FileHashRepair.enabled: false`. Healthy files cost nothing.

Other:

- public thumbnails are linked directly (core drops any thumbnail over 200KB, which is only meant for inline previews of protected files).

Config example:

```yml
Sunnysideup\CMSNiceties\Api\CMSNicetiesThumbnailGenerator:
  max_memory_limit: 768M
  max_pixels: 60000000
```

### CMSNicetiesEasyRelationshipField

#### example usage

##### Basic usage

```php

     $fields->addFieldToTab(
         'Root.RelationFoo',
         CMSNicetiesEasyRelationshipField::create($this, 'RelationFoo')
     );
```

##### Full Usage

```php

     $fields->addFieldToTab(
         'Root.RelationFoo',
         CMSNicetiesEasyRelationshipField::create($this, 'RelationFoo')
             ->setSortField('SortOrder')
             ->setLabelForField('Check this Out')
             ->setHasEditRelation(false) //defaults to TRUE
             ->setHasUnlink(false) //defaults to TRUE
             ->setHasDelete(false) //defaults to TRUE
             ->setHasAdd(false) //defaults to TRUE
             ->setHasAddExisting(false) //defaults to TRUE
             ->setMaxItemsForCheckBoxSet(150) //defaults to 150
             ->setDataColumns(['Title' => 'My Title'])
             ->setSearchFields(['Title', 'Header'])
             ->setSearchOutputFormat('')
     );

```

### CMS Niceties Trait For Can Methods

Simply way to manage canCreate, canEdit, canDelete, when the object is owned by
another object (be it a parent or a child, or something else).

For example:

```php

MyDataObject extends DataObject
{
    use Sunnysideup\CMSNiceties\Traits\CMSNicetiesTraitForCanMethods;

    /**
     *
     * @return ArrayList|DataObject
     */
    public function canEditingOwnerObject()
    {
        // return $this->Children();
        return $this->getParent();
    }

    public function canEditingGroupsCodes() : array
    {
        return [
            'MyOTHERCMS_GROUP'
        ];
    }

}
```

### CMS Niceties Trait For CMS Links

Adds: `CMSEditLink`, `CMSAddLink`, and `CMSListLink` to your `DataObject`

For example:

```php

MyDataObject extends DataObject
{
    use Sunnysideup\CMSNiceties\Traits\CMSNicetiesTraitForCMSLinks;



}

```

### CMS Niceties Trait For Right Titles

Adds a way to add right titles / descriptions to form fields in a simpler way using:
`private static $field_labels_right`.

For example:

```php

MyDataObject extends DataObject
{
    use Sunnysideup\CMSNiceties\Traits\CMSNicetiesTraitForRightTitles;

    private static $field_labels_right = [
        'Title' => 'A bit of extra info about title goes here...'
    ];

    public function getCMSField()
    {
        $fields = parent::getCMSFields();
        //...
        $this->addRightTitles($fields);

        return $fields;
     }

}

```

### CMSNicetiesTraitForTabs

Adds separation between tabs or adds a tab to a specific spot

For example:

```php

MyDataObject extends DataObject
{
    use Sunnysideup\CMSNiceties\Traits\CMSNicetiesTraitForTabs;

    public function getCMSFields() {
        $fields = parent::getCMSFields();

        $this->addSeparator($fields, 'RandomName', 'Content');

        $this->addTab($fields, 'More CMS Fields', 'RandomName');

        return $fields;
    }

}

```

### CMSNicetiesTraitForValidation

Adds basic validation to required and unique fields. In the example below, any value for
`MyUniuqeField` needs to be unique and the editor will be required to enter any value in
the `MyOtherImportantField` field.

```php
MyDataObject extends DataObject
{
    use Sunnysideup\CMSNiceties\Traits\CMSNicetiesTraitForValidation;


    private static $indexes = [
        'MyUniuqeField' => [
            'type' => 'unique'
        ],
    ];

    private static $required_fields = [
        'MyOtherImportantField',
    ];


}

```

### add links to has_one rels

```php

use Sunnysideup\CMSNiceties\Api\AddLinkToHasOneField;

use SilverStripe\ORM\DataObject;

class MyClass extends DataObject
{
    private static $has_one = [
        'Rel' => Class::MyOtherClass,
    ];

    function getCMSFields() {
        $fields = parent::getCMSFields();
        $fields->dataFieldByName('Rel');
        AddLinkToHasOneField::add_link($rel, $this->Rel());
        return $fields;
    }

```

### Dev and test warning colour

The yellow line under the CMS top bars is red in dev mode and orange in test mode. Live stays yellow.
It works without any setup (see `EnvironmentColourExtension`).

### add colours to CMS

```yml

Sunnysideup\CMSNiceties\Extensions\LeftAndMainExtension:
    brand_colours: 
        Light: '#FF0000'
        Dark: '#FF0000'
        Font: '#FF0000'

```

### Nicer Summary in GridField

```yml

MyDataObject:
  extensions: 
    - Sunnysideup\CMSNiceties\Extensions\CMSNicetiesRecordSummaryExtension
```

### Sudo Mode

```.env 

SS_DISABLE_SUDO_MODE=true

```

#### Outstanding issues (Silverstripe 6 review)

- composer.json: `symbiote/silverstripe-grouped-cms-menu` (suggest) has no Silverstripe 6 compatible release (requires silverstripe/admin ^1.3 || ^2.0); optional, minor.


## Requirements



See [composer.json](composer.json) for details


### Suggested Modules



See [composer.json](composer.json) for details


## Installation


```
composer require sunnysideup/cms-niceties
```

### Configuration



In the `_config` folder you will find the `cms-niceties.yml.example`
file that shows options for the configuration of this module.

We recommend that you:

  1. copy these `cms-niceties.yml.example` files into your
`mysite/_config` folder (where available - otherwise search for `private static $` in the module to see what can be configured)
  2. remove the .example extension,
  3. delete the lines you do not care about, and
  4. adjust the configurations that you would like to use.


## Contributing



We welcome any contributions. See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance



You can pay us to create an improved / adapted version of this module for your own projects.  Please contact us if you like to find out more: [www.sunnysideup.co.nz](http://www.sunnysideup.co.nz).  For exmaple, we can write tests for this module.

## Author



Sunny Side Up Ltd.


## Care to see more modules?

To find other modules, please visit [ssmods.com](http://ssmods.com/).
