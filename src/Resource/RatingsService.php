<?php

declare(strict_types=1);

namespace Octoverse\Octoreview\Resource;

use Octoverse\Octoreview\CallOptions;
use Octoverse\Octoreview\Model\BatchRating;
use Octoverse\Octoreview\Model\EntityRating;
use Octoverse\Octoreview\Model\RatingAggregate;
use Octoverse\Octoreview\Model\RatingSummary;
use Octoverse\Octoreview\Transport;

/** Rating summaries of published reviews. */
final class RatingsService extends Service
{
    public function __construct(Transport $transport, private readonly EntitiesService $entities)
    {
        parent::__construct($transport);
    }

    public function forEntity(string $entityId, ?CallOptions $options = null): EntityRating
    {
        return $this->one('getEntityRating', [$entityId], [], $options, EntityRating::fromArray(...));
    }

    /**
     * One summary per external id, in request order (a listing page); unknown ids answer zeros.
     *
     * @param list<string> $externalIds
     *
     * @return list<BatchRating>
     */
    public function query(string $entityType, array $externalIds, ?CallOptions $options = null): array
    {
        return $this->many(
            'queryRatings',
            [],
            ['entity_type' => $entityType, 'external_ids' => array_values($externalIds)],
            $options,
            static fn(array $data): BatchRating => BatchRating::fromArray($data),
        );
    }

    /**
     * The namespace rating aggregate: one summary over every entity of the call's namespace, such
     * as a store's products. Needs octoreview server >= 1.3.0, and a namespace, on the client
     * (ClientOptions::withNamespace()) or the call (CallOptions::inNamespace()); without one it
     * throws ConfigurationException before sending anything. `entity_type` counts one entity type
     * only; `group_by` `'entity_type'` adds one summary per type in `groups`. Its cost grows with
     * the namespace's entity count: cache each answer (up to 60 s) and revalidate with
     * CallOptions::ifNoneMatch().
     *
     * @param array{entity_type?: string, group_by?: 'entity_type'} $filters
     */
    public function aggregate(array $filters = [], ?CallOptions $options = null): RatingAggregate
    {
        if (array_key_exists('group_by', $filters) && $filters['group_by'] !== 'entity_type') {
            throw new \InvalidArgumentException(sprintf(
                'octoreview: ratings()->aggregate takes group_by "entity_type" only, not %s',
                var_export($filters['group_by'], true),
            ));
        }

        return $this->one('getRatingAggregate', [], $filters, $options, RatingAggregate::fromArray(...));
    }

    /**
     * The summary of {entityType, externalId} without knowing the entity id (the ratingsByKey
     * helper; it composes entities()->lookup). An entity that does not exist yet throws
     * ApiException with status 404 and code `not_found` (`ErrorCode::NOT_FOUND`); `query` answers
     * zeros for it instead.
     */
    public function get(string $entityType, string $externalId, ?CallOptions $options = null): RatingSummary
    {
        return $this->entities->lookup($entityType, $externalId, $options)->rating;
    }
}
