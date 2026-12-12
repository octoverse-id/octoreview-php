<?php

declare(strict_types=1);

namespace Octoverse\Octoreview\Model;

/** One entity type's share of a {@see RatingAggregate}. */
final class RatingAggregateGroup
{
    public function __construct(
        public readonly string $entityType,
        public readonly int $entityCount,
        public readonly int $ratedEntityCount,
        public readonly int $ratingCount,
        public readonly ?float $ratingAverage,
        /** @var array<string, mixed> */
        public readonly array $histogram,
        /** @var array<string, mixed> */
        public readonly array $histogramPercent,
        public readonly int $verifiedReviewCount,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            Data::string($data, 'entity_type'),
            Data::int($data, 'entity_count'),
            Data::int($data, 'rated_entity_count'),
            Data::int($data, 'rating_count'),
            Data::nullableFloat($data, 'rating_average'),
            Data::map($data, 'histogram'),
            Data::map($data, 'histogram_percent'),
            Data::int($data, 'verified_review_count'),
        );
    }
}
