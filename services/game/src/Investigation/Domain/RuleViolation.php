<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** The action breaks the game rules in the current state (HTTP 409). */
final class RuleViolation extends \DomainException
{
    public static function notReady(): self
    {
        return new self('The case is still being prepared.');
    }

    public static function closed(): self
    {
        return new self('The case is already closed.');
    }

    public static function noBranchesLeft(): self
    {
        return new self('No time branches left. Use the ones you have.');
    }

    public static function noInspectionsLeft(): self
    {
        return new self('No inspections left. It is time to accuse someone.');
    }
}
