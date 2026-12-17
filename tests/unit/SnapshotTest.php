<?php

namespace pixelwerft\datakeeper\tests\unit;

use PHPUnit\Framework\TestCase;
use pixelwerft\datakeeper\helpers\Snapshot;

class SnapshotTest extends TestCase
{
    private const NOW = 1_800_000_000;

    public function testNoMomentMeansNone(): void
    {
        $this->assertNull(Snapshot::at(null, self::NOW));
        $this->assertNull(Snapshot::at(0, self::NOW));
    }

    public function testAMomentInThePastIsKept(): void
    {
        $at = Snapshot::at(self::NOW - 90, self::NOW);

        $this->assertSame(self::NOW - 90, $at?->getTimestamp());
        $this->assertSame('+00:00', $at?->getTimezone()->getName());
    }

    public function testAMomentInTheFutureIsTakenAsNow(): void
    {
        $this->assertSame(self::NOW, Snapshot::at(self::NOW + 3600, self::NOW)?->getTimestamp());
    }

    public function testWithAFixedMomentLessIsFine(): void
    {
        // part of what was shown was changed in the meantime (a sync saved the element again): it stays, the rest goes
        $this->assertFalse(Snapshot::changed(59_000, 60_000, true));
        $this->assertFalse(Snapshot::changed(60_000, 60_000, true));
    }

    public function testWithAFixedMomentMoreIsAChange(): void
    {
        $this->assertTrue(Snapshot::changed(60_001, 60_000, true));
    }

    public function testWithoutAFixedMomentAnyDifferenceIsAChange(): void
    {
        $this->assertTrue(Snapshot::changed(59_999, 60_000, false));
        $this->assertTrue(Snapshot::changed(60_001, 60_000, false));
        $this->assertFalse(Snapshot::changed(60_000, 60_000, false));
    }
}
