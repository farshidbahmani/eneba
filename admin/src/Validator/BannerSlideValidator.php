<?php

declare(strict_types=1);

namespace App\Validator;

use Marketplace\Persistence\Entity\Storefront\BannerSlide;

final class BannerSlideValidator
{
    /**
     * @return list<string>
     */
    public function validate(BannerSlide $slide): array
    {
        $errors = [];

        if (trim($slide->getCollapsedImageUrl()) === '') {
            $errors[] = 'Collapsed image is required.';
        }
        if (trim($slide->getExpandedImageUrl()) === '') {
            $errors[] = 'Expanded image is required.';
        }
        if (trim($slide->getHref()) === '') {
            $errors[] = 'Destination URL is required.';
        }

        return $errors;
    }
}