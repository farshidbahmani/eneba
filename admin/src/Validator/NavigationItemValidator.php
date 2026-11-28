<?php

declare(strict_types=1);

namespace App\Validator;

use Marketplace\Persistence\Entity\Storefront\NavigationItem;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;

final class NavigationItemValidator
{
    /** @return list<string> */
    public function validate(NavigationItem $item): array
    {
        $errors = [];
        $label = trim($item->getLabel());
        if ($label === '') {
            $errors[] = 'Label is required.';
        }

        $kind = $item->getLinkKind();
        if (!NavigationLinkKinds::isValid($kind)) {
            $errors[] = 'Invalid link type.';
        }

        $href = $item->getHref();
        $hrefTrimmed = $href !== null ? trim($href) : null;

        if ($kind === NavigationLinkKinds::EXTERNAL) {
            if ($hrefTrimmed === null || $hrefTrimmed === '') {
                $errors[] = 'External links require a full URL (https://…).';
            } elseif (!preg_match('#^https?://#i', $hrefTrimmed)) {
                $errors[] = 'External URL must start with http:// or https://.';
            }
        } elseif ($kind === NavigationLinkKinds::CATEGORY_MENU) {
            // href optional for pure dropdown parents
        } elseif ($hrefTrimmed === null || $hrefTrimmed === '') {
            $errors[] = 'URL / path is required for this link type.';
        } elseif ($kind === NavigationLinkKinds::SPA_ROUTE || $kind === NavigationLinkKinds::LISTING_FILTER) {
            if (!str_starts_with($hrefTrimmed, '/')) {
                $errors[] = 'Internal paths must start with / (e.g. /products).';
            }
        }

        $parent = $item->getParent();
        if ($parent !== null && $parent->getId()->equals($item->getId())) {
            $errors[] = 'Invalid parent.';
        }

        return $errors;
    }
}