<?php

namespace pixelwerft\datakeeper\helpers;

/**
 * The moment a person saw the numbers on a confirmation page, and the guard that compares what would be removed now
 * with what they confirmed.
 *
 * Data that keeps arriving while the person reads (change records written by a sync, for example) would make the
 * numbers differ every time. With the moment fixed, only what was there then is counted and removed; the guard then
 * only has to make sure it is not more than was shown.
 */
final class Snapshot
{
    /**
     * The moment as a date, from the Unix timestamp the confirmation page sent along (null: none was sent). A moment in
     * the future is taken as now, so it can never reach data that did not exist yet.
     */
    public static function at(?int $timestamp, int $now): ?\DateTimeImmutable
    {
        if ($timestamp === null || $timestamp <= 0) {
            return null;
        }
        return new \DateTimeImmutable('@' . min($timestamp, $now));
    }

    /**
     * Whether the numbers changed so much that the action has to be checked again.
     *
     * @param bool $fixed whether $current was counted at the moment the page was shown: then it can only be less than
     *        what was confirmed (part of it changed or went in the meantime), and only more is a change that matters.
     *        Without a fixed moment, any difference counts.
     */
    public static function changed(int $current, int $confirmed, bool $fixed): bool
    {
        return $fixed ? $current > $confirmed : $current !== $confirmed;
    }
}
