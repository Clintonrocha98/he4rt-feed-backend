<?php

declare(strict_types=1);

namespace App\Actions;

use App\DTOs\NewContributionDTO;
use App\Models\Contribution;

/**
 * Único ponto de escrita: grava a contribuição de forma idempotente. A convergência
 * é garantida pela chave única (repo, type, external_ref) — rodar o backfill repetidamente
 * atualiza a linha existente em vez de duplicar.
 */
final class RecordContribution
{
    public function execute(NewContributionDTO $contribution): Contribution
    {
        return Contribution::query()->updateOrCreate(
            [
                'repo' => $contribution->repo,
                'type' => $contribution->type,
                'external_ref' => $contribution->externalRef,
            ],
            [
                'actor_login' => $contribution->actorLogin,
                'actor_id' => $contribution->actorId,
                'target_ref' => $contribution->targetRef,
                'occurred_at' => $contribution->occurredAt,
                'metadata' => $contribution->metadata,
            ],
        );
    }
}
