<?php

namespace pixelwerft\datakeeper\cleanup;

use Craft;
use pixelwerft\datakeeper\models\Settings;

/**
 * One retention rule: what is old enough to go, how much of it there is, and how to remove it.
 *
 * A rule only ever removes anything when it is switched on in the settings AND a run is explicitly applied (not a
 * dry run).
 */
abstract class Rule
{
    /** The moment the age limit counts back from; null: now (see {@see asOf()}). */
    protected ?\DateTimeImmutable $asOf = null;

    public function __construct(protected Settings $settings)
    {
    }

    /**
     * Counts the age limit back from a fixed moment instead of from now: the moment a person saw the numbers. What is
     * old enough then is what was shown; what only becomes old enough afterwards waits for the next run. With an earlier
     * moment a rule can only find less than it would find now, never more.
     *
     * @return $this
     */
    public function asOf(?\DateTimeInterface $at): static
    {
        $this->asOf = $at ? \DateTimeImmutable::createFromInterface($at) : null;
        return $this;
    }

    /** Stable identifier, used in the console (`--rule=`), in logs and in the notification state. */
    abstract public function id(): string;

    /** Short name (translated). */
    abstract public function label(): string;

    /** What the rule does, in one sentence (translated). */
    abstract public function description(): string;

    abstract public function enabled(): bool;

    /** The retention period as a sentence for the privacy policy (translated). */
    abstract public function retention(): string;

    /**
     * What a run would remove right now. Deletes nothing.
     *
     * @return array{count: int, mb: ?float, oldest: ?int, sample: string[]} `oldest` is a Unix timestamp
     */
    abstract public function preview(): array;

    /**
     * Removes what {@see preview()} counts.
     *
     * @param callable(int, int): void|null $progress receives (done, total)
     * @return int how many items were removed
     */
    abstract public function run(?callable $progress = null): int;

    /** A count with its noun, e.g. «1 version», «5 versions» (translated, with plural forms). */
    abstract public function amount(int $count): string;

    protected static function t(string $message, array $params = []): string
    {
        return Craft::t('data-keeper', $message, $params);
    }

    protected function cutoff(int $days): \DateTime
    {
        $from = $this->asOf ? \DateTime::createFromImmutable($this->asOf) : new \DateTime('now');
        return $from->setTimezone(new \DateTimeZone('UTC'))->modify("-$days days");
    }
}
