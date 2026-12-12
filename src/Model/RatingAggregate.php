<?php

declare(strict_types=1);

namespace Octoverse\Octoreview\Model;

use Octoverse\Octoreview\ResponseMeta;

/**
 * The namespace rating aggregate: one rating summary over every entity of a namespace (a store,
 * say), from its published reviews. Each review weighs the same, so `ratingAverage` is not the
 * mean of the entities' averages; it has two decimals, null when the count is 0. Inactive
 * entities count; global ones never do.
 */
final class RatingAggregate
{
    public function __construct(
        public readonly string $namespaceType,
        public readonly string $namespaceId,
        /** The call's `entity_type` filter; null when every entity type counts. */
        public readonly ?string $entityType,
        public readonly int $entityCount,
        public readonly int $ratedEntityCount,
        public readonly int $ratingCount,
        public readonly ?float $ratingAverage,
        /** @var array<string, mixed> */
        public readonly array $histogram,
        /** @var array<string, mixed> */
        public readonly array $histogramPercent,
        public readonly int $verifiedReviewCount,
        /** @var list<RatingAggregateGroup>|null one per entity type, in codepoint order; null unless the call set `group_by` */
        public readonly ?array $groups,
        public readonly ResponseMeta $meta = new ResponseMeta(),
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, ResponseMeta $meta = new ResponseMeta()): self
    {
        return new self(
            Data::string($data, 'namespace_type'),
            Data::string($data, 'namespace_id'),
            Data::nullableString($data, 'entity_type'),
            Data::int($data, 'entity_count'),
            Data::int($data, 'rated_entity_count'),
            Data::int($data, 'rating_count'),
            Data::nullableFloat($data, 'rating_average'),
            Data::map($data, 'histogram'),
            Data::map($data, 'histogram_percent'),
            Data::int($data, 'verified_review_count'),
            is_array($data['groups'] ?? null)
                ? array_map(static fn(array $item): RatingAggregateGroup => RatingAggregateGroup::fromArray($item), Data::list($data, 'groups'))
                : null,
            $meta,
        );
    }
}
