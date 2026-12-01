# Files section: image previews always show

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

Other:

- public thumbnails are linked directly (core drops any thumbnail over 200KB, which is only meant for inline previews of protected files).

Config example:

```yml
Sunnysideup\CMSNiceties\Api\CMSNicetiesThumbnailGenerator:
  max_memory_limit: 768M
  max_pixels: 60000000
```

# CMSNicetiesEasyRelationshipField

## example usage

### Basic usage

```php

     $fields->addFieldToTab(
         'Root.RelationFoo',
         CMSNicetiesEasyRelationshipField::create($this, 'RelationFoo')
     );
```

### Full Usage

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

# CMS Niceties Trait For Can Methods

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

# CMS Niceties Trait For CMS Links

Adds: `CMSEditLink`, `CMSAddLink`, and `CMSListLink` to your `DataObject`

For example:

```php

MyDataObject extends DataObject
{
    use Sunnysideup\CMSNiceties\Traits\CMSNicetiesTraitForCMSLinks;



}

```

# CMS Niceties Trait For Right Titles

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

# CMSNicetiesTraitForTabs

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

# CMSNicetiesTraitForValidation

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

# add links to has_one rels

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

# add colours to CMS

```yml

Sunnysideup\CMSNiceties\Extensions\LeftAndMainExtension:
    brand_colours: 
        Light: '#FF0000'
        Dark: '#FF0000'
        Font: '#FF0000'

```

# Nicer Summary in GridField

```yml

MyDataObject:
  extensions: 
    - Sunnysideup\CMSNiceties\Extensions\CMSNicetiesRecordSummaryExtension
```

# Sudo Mode

```.env 

SS_DISABLE_SUDO_MODE=true

```

## Outstanding issues (Silverstripe 6 review)

- composer.json: `symbiote/silverstripe-grouped-cms-menu` (suggest) has no Silverstripe 6 compatible release (requires silverstripe/admin ^1.3 || ^2.0); optional, minor.
