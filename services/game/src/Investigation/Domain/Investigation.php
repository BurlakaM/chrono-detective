<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

final class Investigation
{
    private const int INSPECTIONS = 15;
    public const int MAX_BRANCHES = 2;

    private function __construct(
        public readonly string $id,
        public readonly string $playerId,
        private InvestigationStatus $status,
        private int $inspectionsLeft,
        private ?string $accusedId,
    ) {
    }

    public static function request(string $id, string $playerId): self
    {
        return new self($id, $playerId, InvestigationStatus::Preparing, self::INSPECTIONS, null);
    }

    public static function restore(string $id, string $playerId, InvestigationStatus $status, int $inspectionsLeft, ?string $accusedId): self
    {
        return new self($id, $playerId, $status, $inspectionsLeft, $accusedId);
    }

    public function status(): InvestigationStatus
    {
        return $this->status;
    }

    public function inspectionsLeft(): int
    {
        return $this->inspectionsLeft;
    }

    public function accusedId(): ?string
    {
        return $this->accusedId;
    }

    public function caseFileArrived(): void
    {
        if ($this->status === InvestigationStatus::Preparing) {
            $this->status = InvestigationStatus::Open;
        }
    }

    public function assertOpen(): void
    {
        match ($this->status) {
            InvestigationStatus::Open => null,
            InvestigationStatus::Preparing => throw RuleViolation::notReady(),
            InvestigationStatus::Solved, InvestigationStatus::Failed => throw RuleViolation::closed(),
        };
    }

    /** Повторний огляд того самого місця й години безкоштовний. */
    public function inspect(bool $alreadyInspected): void
    {
        $this->assertOpen();
        if ($alreadyInspected) {
            return;
        }
        if ($this->inspectionsLeft === 0) {
            throw RuleViolation::noInspectionsLeft();
        }
        --$this->inspectionsLeft;
    }

    /** Звинуватити можна лише раз. */
    public function accuse(string $personId, bool $isCulprit): void
    {
        $this->assertOpen();
        $this->accusedId = $personId;
        $this->status = $isCulprit ? InvestigationStatus::Solved : InvestigationStatus::Failed;
    }
}
