<?php

declare(strict_types=1);

namespace App\Validator;

use Marketplace\Persistence\Entity\Storefront\FooterLink;
use Marketplace\Persistence\Storefront\FooterLinkKinds;

final class FooterLinkValidator
{
    /** @return list<string> */
    public function validate(FooterLink $link): array
    {
        $errors = [];
        $label = trim($link->getLabel());
        if ($label === '') {
            $errors[] = 'Label is required.';
        }

        $kind = $link->getLinkKind();
        if (!FooterLinkKinds::isValid($kind)) {
            $errors[] = 'Invalid link type.';
        }

        $href = $link->getHref();
        if ($kind === FooterLinkKinds::LINK_GROUP) {
            if ($href !== null && trim($href) !== '') {
                $errors[] = 'Link groups should not have a URL.';
            }
        } elseif ($kind === FooterLinkKinds::EXTERNAL) {
            if ($href === null || !preg_match('#^https?://#i', $href)) {
                $errors[] = 'External links need an https:// URL.';
            }
        } else {
            if ($href === null || trim($href) === '' || !str_starts_with($href, '/')) {
                $errors[] = 'Internal links must start with /.';
            }
        }

        return $errors;
    }
}