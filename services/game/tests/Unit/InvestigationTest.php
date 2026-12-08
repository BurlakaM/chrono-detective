<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Investigation\Domain\Investigation;
use App\Investigation\Domain\InvestigationStatus;
use App\Investigation\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;

final class InvestigationTest extends TestCase
{
    public function test_cannot_inspect_before_the_case_file_arrives(): void
    {
        $this->expectException(RuleViolation::class);

        Investigation::request('case', 'player')->inspect(false);
    }

    public function test_only_new_inspections_cost_points_and_points_run_out(): void
    {
        $investigation = $this->open();
        for ($i = 0; $i < 15; ++$i) {
            $investigation->inspect(false);
        }
        $investigation->inspect(true);
        self::assertSame(0, $investigation->inspectionsLeft());

        $this->expectException(RuleViolation::class);
        $investigation->inspect(false);
    }

    public function test_only_one_accusation_is_allowed(): void
    {
        $investigation = $this->open();
        $investigation->accuse('taras', false);
        self::assertSame(InvestigationStatus::Failed, $investigation->status());

        $this->expectException(RuleViolation::class);
        $investigation->accuse('ivanna', true);
    }

    public function test_late_case_file_does_not_reopen_a_closed_case(): void
    {
        $investigation = $this->open();
        $investigation->accuse('ivanna', true);
        $investigation->caseFileArrived();

        self::assertSame(InvestigationStatus::Solved, $investigation->status());
    }

    private function open(): Investigation
    {
        $investigation = Investigation::request('case', 'player');
        $investigation->caseFileArrived();

        return $investigation;
    }
}
