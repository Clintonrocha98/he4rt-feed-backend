<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\ContributionType;

/**
 * Forma normalizada de uma contribuição, montada pelo ingestor e entregue ao
 * RecordContribution. O externalRef é construído no call site via ContributionType::ref().
 */
final readonly class NewContributionDTO
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $repo,
        public ContributionType $type,
        public string $externalRef,
        public string $actorLogin,
        public ?int $actorId,
        public string $occurredAt,
        public ?string $targetRef,
        public array $metadata,
    ) {}
}
