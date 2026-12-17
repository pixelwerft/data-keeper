<?php

namespace pixelwerft\datakeeper\maintenance;

use Craft;

/**
 * Something a person starts by hand from a key figure card: clearing change records, the trash or the logs, optimizing
 * or checking the database tables.
 *
 * Unlike a retention rule an action has no setting and no schedule. It only ever runs after someone opened its page,
 * saw what it would do and confirmed it (or from the console with `--apply`).
 */
abstract class Action
{
    /** The moment the person saw the numbers, for an action that {@see snapshots()}; null: now. */
    protected ?\DateTimeImmutable $asOf = null;

    /** Stable identifier, used in the address, on the console and in the stored results. */
    abstract public function id(): string;

    /** The key figure (see `Measurements::FIGURES`) whose card offers the action. */
    abstract public function figure(): string;

    /** The text of the button on the card (translated). */
    abstract public function button(): string;

    /** The title of the action (translated). */
    abstract public function label(): string;

    /** What the action does and what it leaves alone (translated). */
    abstract public function description(): string;

    /**
     * What else a person should know before confirming, one paragraph each (translated). Shown below the description.
     *
     * @return string[]
     */
    public function notes(): array
    {
        return [];
    }

    /** A count with its noun, e.g. «3 files» (translated, with plural forms). */
    abstract public function amount(int $count): string;

    /** The outcome as a sentence, e.g. «3 files were removed.» (translated). */
    abstract public function outcome(int $count): string;

    /**
     * What the action would work on right now. Changes nothing.
     *
     * @return array{count: int, mb: ?float, sample: string[]}
     */
    abstract public function preview(): array;

    /**
     * Does the work.
     *
     * @param callable(int, int): void|null $progress receives (done, total)
     * @return array{count: int, problems: string[]} how many items were handled, and what went wrong (untranslated
     *         text from the database, e.g. «mytable: Corrupt»)
     */
    abstract public function run(?callable $progress = null): array;

    /** Whether the action can run on this site (some need a certain database). */
    public function available(): bool
    {
        return true;
    }

    /** Whether the action removes data for good; such an action needs a ticked confirmation. */
    public function permanent(): bool
    {
        return true;
    }

    /**
     * Whether the action can work on what was there when a person saw the numbers (see {@see asOf()}) instead of on
     * what is there now. Such an action still runs while new data keeps arriving – what arrived after the page was shown
     * stays for the next time. The guard stays: it never removes more than was shown, but it may remove less, if part of
     * it changed in the meantime.
     *
     * An action that cannot tell old from new data says no, and is skipped as soon as its numbers changed at all.
     */
    public function snapshots(): bool
    {
        return false;
    }

    /**
     * Fixes the moment the action looks at (only for an action that {@see snapshots()}; others ignore it).
     *
     * @return $this
     */
    public function asOf(?\DateTimeInterface $at): static
    {
        $this->asOf = $at && $this->snapshots() ? \DateTimeImmutable::createFromInterface($at) : null;
        return $this;
    }

    protected static function t(string $message, array $params = []): string
    {
        return Craft::t('data-keeper', $message, $params);
    }
}
