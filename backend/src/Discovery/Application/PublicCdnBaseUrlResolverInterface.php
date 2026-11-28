<?php

declare(strict_types=1);

namespace App\Discovery\Application;

interface PublicCdnBaseUrlResolverInterface
{
    public function resolve(): ?string;
}