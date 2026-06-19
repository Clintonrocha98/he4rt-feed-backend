<?php

declare(strict_types=1);

namespace App\Enums;

enum ContributionType: string
{
    case Pr = 'pr';
    case Review = 'review';
    case Issue = 'issue';
    case Comment = 'comment';
    case ReviewComment = 'review_comment';
    case Commit = 'commit';
    case Release = 'release';
    case Fork = 'fork';
    case Star = 'star';
    case Reaction = 'reaction';

    /**
     * Constrói o ref namespaced da contribuição (ex.: "pr:123", "reaction:42").
     */
    public function ref(int|string $id): string
    {
        return $this->value.':'.$id;
    }
}
