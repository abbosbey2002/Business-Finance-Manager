<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use Stringable;

/**
 * Immutable money value object.
 *
 * Money is stored as integer minor units (UZS x 100 = tiyin) — see ADR-0006.
 * All arithmetic happens in integers to avoid float drift.
 */
final readonly class Money implements Stringable
{
    public function __construct(
        public int $minor,
        public string $currency = 'UZS',
    ) {
        if ($this->currency === '' || strlen($this->currency) !== 3) {
            throw new InvalidArgumentException("Currency must be a 3-letter ISO code, got '{$this->currency}'.");
        }
    }

    public static function fromMinor(int $minor, string $currency = 'UZS'): self
    {
        return new self($minor, $currency);
    }

    /**
     * Build from a major-unit amount (so'm, dollars). Rounds half-up.
     */
    public static function fromMajor(int|float|string $major, string $currency = 'UZS'): self
    {
        $minor = (int) round(((float) $major) * 100);

        return new self($minor, $currency);
    }

    /**
     * Parse a human-entered string like "50 000", "50,000.50", "50000".
     * Accepts spaces, NBSPs, commas, and a single dot/comma decimal separator.
     */
    public static function parse(string $value, string $currency = 'UZS'): self
    {
        $clean = trim($value);
        // Strip thin/regular spaces and NBSPs used as thousand separators.
        $clean = (string) preg_replace('/[\s\x{00A0}\x{202F}]/u', '', $clean);

        if ($clean === '' || ! preg_match('/^-?\d+([.,]\d+)?$/', $clean)) {
            throw new InvalidArgumentException("Cannot parse money value: '{$value}'.");
        }

        // Normalize decimal separator.
        $normalized = str_replace(',', '.', $clean);

        return self::fromMajor($normalized, $currency);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor + $other->minor, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor - $other->minor, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->minor === $other->minor && $this->currency === $other->currency;
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }

    /**
     * Return major units as float (for display only — never use for arithmetic).
     */
    public function toMajor(): float
    {
        return $this->minor / 100;
    }

    /**
     * Pretty-format with thin-space thousand separators.
     * Example: Money::fromMinor(5000000000)->format() === '50 000 000 UZS'.
     */
    public function format(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $major = $this->toMajor();

        // Format with locale-aware thousand separators using number_format for stability.
        $isInteger = $this->minor % 100 === 0;
        $formatted = number_format($major, $isInteger ? 0 : 2, '.', "\u{202F}");

        return match ($locale) {
            'ru' => "{$formatted} {$this->currency}",
            default => "{$formatted} {$this->currency}",
        };
    }

    public function __toString(): string
    {
        return $this->format();
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException(
                "Cannot operate on Money with different currencies: {$this->currency} vs {$other->currency}."
            );
        }
    }
}
