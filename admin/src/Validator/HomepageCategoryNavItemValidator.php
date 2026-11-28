<?php

declare(strict_types=1);

namespace App\Validator;

use Marketplace\Persistence\Entity\Storefront\HomepageCategoryNavItem;
use Marketplace\Persistence\Storefront\HomepageCategoryNavIconTypes;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;

final class HomepageCategoryNavItemValidator
{
    /** @return list<string> */
    public function validate(HomepageCategoryNavItem $item): array
    {
        $errors = [];

        if (trim($item->getLabel()) === '') {
            $errors[] = 'Label is required.';
        }

        $kind = $item->getLinkKind();
        if (!NavigationLinkKinds::isValid($kind) || $kind === NavigationLinkKinds::CATEGORY_MENU) {
            $errors[] = 'Invalid link type.';
        }

        $href = trim($item->getHref());
        if ($kind === NavigationLinkKinds::EXTERNAL) {
            if ($href === '') {
                $errors[] = 'External links require a full URL (https://…).';
            } elseif (!preg_match('#^https?://#i', $href)) {
                $errors[] = 'External URL must start with http:// or https://.';
            }
        } elseif ($href === '') {
            $errors[] = 'Destination URL / path is required.';
        } elseif (!str_starts_with($href, '/')) {
            $errors[] = 'Internal paths must start with / (e.g. /products).';
        }

        $iconType = $item->getIconType();
        if (!HomepageCategoryNavIconTypes::isValid($iconType)) {
            $errors[] = 'Invalid icon type.';
        } elseif (!$item->hasDisplayableIcon()) {
            $errors[] = $iconType === HomepageCategoryNavIconTypes::SVG
                ? 'SVG icon markup is required.'
                : 'Icon image is required.';
        }

        return $errors;
    }
}