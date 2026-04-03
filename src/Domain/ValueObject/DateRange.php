<?php

declare(strict_types=1);

namespace StatsMaster\Domain\ValueObject;

/**
 * Immutable date range with validation.
 */
final class DateRange
{
    private readonly \DateTimeImmutable $from;
    private readonly \DateTimeImmutable $to;

    public function __construct(string $from, string $to)
    {
        $this->from = new \DateTimeImmutable($from);
        $this->to = new \DateTimeImmutable($to);

        if ($this->from > $this->to) {
            throw new \InvalidArgumentException('Date "from" must be before or equal to "to".');
        }
    }

    public static function lastDays(int $days): self
    {
        $to = new \DateTimeImmutable('today');
        $from = $to->modify("-{$days} days");

        return new self($from->format('Y-m-d'), $to->format('Y-m-d'));
    }

    public static function lastMonths(int $months): self
    {
        $to = new \DateTimeImmutable('today');
        $from = $to->modify("-{$months} months");

        return new self($from->format('Y-m-d'), $to->format('Y-m-d'));
    }

    public function getFrom(): \DateTimeImmutable { return $this->from; }
    public function getTo(): \DateTimeImmutable { return $this->to; }
    public function getFromString(): string { return $this->from->format('Y-m-d'); }
    public function getToString(): string { return $this->to->format('Y-m-d'); }
}
