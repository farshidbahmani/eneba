<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Storefront;

/** Homepage hero banner section; storefront shows the first {@see SLOT_COUNT} eligible visible slides. */
final class HomepageBannerSlots
{
    public const SECTION_ID = 'e0000000-0000-4000-8000-000000000001';

    /** Number of banner panels rendered on the storefront. */
    public const SLOT_COUNT = 4;

    /** @var list<string> Seed fixture slide ids */
    public const SLOT_IDS = [
        'b0000000-0000-4000-8000-000000000001',
        'b0000000-0000-4000-8000-000000000002',
        'b0000000-0000-4000-8000-000000000003',
        'b0000000-0000-4000-8000-000000000004',
    ];
}