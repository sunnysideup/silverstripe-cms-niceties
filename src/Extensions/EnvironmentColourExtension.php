<?php

declare(strict_types=1);

namespace Sunnysideup\CMSNiceties\Extensions;

use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Changes the colour of the line under the CMS top bars on dev and test sites,
 * so they are not mistaken for the live site.
 */
class EnvironmentColourExtension extends Extension
{
    protected function onInit()
    {
        $colour = null;
        if (Director::isDev()) {
            $colour = 'var(--bs-red)';
        } elseif (Director::isTest()) {
            $colour = 'var(--bs-orange)';
        }

        if ($colour !== null) {
            // set on the top bars only: other uses of --cmsn-yellow stay yellow
            Requirements::customCSS(
                'body.cms .cms-sitename,
                body.cms .cms-content-header,
                body.cms .toolbar.toolbar--north {
                    --cmsn-yellow: ' . $colour . ';
                }',
                'CMSNicetiesEnvironmentColour'
            );
        }
    }
}
