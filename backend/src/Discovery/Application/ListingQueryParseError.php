<?php

declare(strict_types=1);

namespace App\Discovery\Application;

final class ListingQueryParseError
{
    public const KIND_FILTER = 'filter';
    public const KIND_QUERY = 'query';
    public const KIND_PAGINATION = 'pagination';

    private function __construct(
        public readonly string $kind,
        public readonly string $detail,
    ) {
    }

    public static function invalidFilter(string $detail): self
    {
        return new self(self::KIND_FILTER, $detail);
    }

    public static function invalidQuery(string $detail): self
    {
        return new self(self::KIND_QUERY, $detail);
    }

    public static function invalidPagination(string $detail): self
    {
        return new self(self::KIND_PAGINATION, $detail);
    }
}