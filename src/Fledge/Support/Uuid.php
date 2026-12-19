<?php

namespace Fledge\Support;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use JsonSerializable;
use LogicException;
use Webpatser\Uuid\Uuid as BaseUuid;

use function array_slice;
use function chr;
use function is_int;
use function ord;
use function sprintf;
use function strlen;

/**
 * The UUID value object Fledge hands out from Str::uuid() and friends.
 *
 * It extends webpatser/uuid and adds the ramsey/uuid style API that Laravel code
 * and user land rely on (toString, getBytes, equals, getDateTime, fromString,
 * fromBytes, uuid4, uuid7), so upstream call sites only swap their import.
 */
final class Uuid extends BaseUuid implements JsonSerializable
{
    /**
     * Generate a random (version 4) UUID.
     */
    #[\NoDiscard]
    public static function uuid4(): static
    {
        return new static(static::mintRand());
    }

    /**
     * Generate a Unix time based (version 7) UUID, optionally for the given time.
     */
    #[\NoDiscard]
    public static function uuid7(?DateTimeInterface $time = null): static
    {
        if ($time === null) {
            return new static(static::mintTimeV7());
        }

        return static::fromTimestampAndRandom((int) $time->format('Uv'), static::VERSION_7);
    }

    /**
     * Generate a time-ordered UUID with Laravel's "timestamp first COMB" layout.
     *
     * Matches ramsey/uuid's CombGenerator + TimestampFirstCombCodec: the first 48
     * bits hold the time in 10 microsecond units, the rest is a random version 4 UUID.
     */
    #[\NoDiscard]
    public static function ordered(): static
    {
        [$fraction, $seconds] = explode(' ', microtime());

        return static::fromTimestampAndRandom((int) ($seconds.substr($fraction, 2, 5)), static::VERSION_4);
    }

    /**
     * Create a UUID from its string representation.
     *
     * @throws \InvalidArgumentException
     */
    #[\NoDiscard]
    public static function fromString(string $uuid): static
    {
        $hex = static::normalizeHex($uuid);

        if ($hex === null) {
            throw new InvalidArgumentException("Invalid UUID string: {$uuid}");
        }

        return new static((string) hex2bin($hex));
    }

    /**
     * Create a UUID from its 16 byte binary representation.
     *
     * @throws \InvalidArgumentException
     */
    #[\NoDiscard]
    public static function fromBytes(string $bytes): static
    {
        if (strlen($bytes) !== 16) {
            throw new InvalidArgumentException('$bytes string should contain 16 characters.');
        }

        return new static($bytes);
    }

    /**
     * Determine if the given string is a valid UUID (hyphens, braces and URN prefix allowed).
     */
    #[\NoDiscard]
    public static function isValid(string $uuid): bool
    {
        return static::normalizeHex($uuid) !== null;
    }

    /**
     * Determine if the given hyphenated UUID string is of the given version, "nil" (0) or "max".
     *
     * @param  int|string  $version  Version 1 to 8, 0 or 'nil', or 'max'; anything else is false
     */
    #[\NoDiscard]
    public static function isVersion(string $uuid, int|string $version): bool
    {
        if (! preg_match('~'.static::VALID_UUID_REGEX.'~D', $uuid)) {
            return false;
        }

        $bytes = (string) hex2bin(str_replace('-', '', $uuid));

        $isNil = $bytes === str_repeat("\x00", 16);
        $isMax = $bytes === str_repeat("\xff", 16);

        return match (true) {
            $version === 0 || $version === 'nil' => $isNil,
            $version === 'max' => $isMax,
            $isNil || $isMax => false,
            (ord($bytes[8]) & 0xC0) !== static::VAR_RFC => false,
            ! is_int($version) || $version < 1 || $version > 8 => false,
            default => (ord($bytes[6]) >> 4) === $version,
        };
    }

    public function toString(): string
    {
        return $this->string;
    }

    public function getBytes(): string
    {
        return $this->bytes;
    }

    public function getHex(): string
    {
        return bin2hex($this->bytes);
    }

    public function getUrn(): string
    {
        return 'urn:uuid:'.$this->string;
    }

    public function getVersion(): ?int
    {
        return (ord($this->bytes[8]) & 0xC0) === static::VAR_RFC ? ord($this->bytes[6]) >> 4 : null;
    }

    /**
     * Compare this UUID with another one, byte for byte (-1, 0 or 1).
     */
    public function compareTo(self $other): int
    {
        return strcmp($this->bytes, $other->bytes) <=> 0;
    }

    /**
     * Determine if the given value is the same UUID.
     */
    public function equals(?object $other): bool
    {
        if ($other instanceof self) {
            return hash_equals($this->bytes, $other->bytes);
        }

        return $other instanceof \Stringable && static::compare($this->string, (string) $other);
    }

    /**
     * Get the timestamp of a time based (version 1, 2, 6 or 7) UUID.
     *
     * @throws \LogicException
     */
    public function getDateTime(): DateTimeImmutable
    {
        $fields = unpack('Nlow/nmid/nhigh', $this->bytes);

        if ($fields === false) {
            throw new LogicException('Unable to read the UUID bytes.');
        }

        $gregorian = match ($this->getVersion()) {
            1 => (($fields['high'] & 0x0FFF) << 48) | ($fields['mid'] << 32) | $fields['low'],
            2 => (($fields['high'] & 0x0FFF) << 48) | ($fields['mid'] << 32),
            6 => ($fields['low'] << 28) | ($fields['mid'] << 12) | ($fields['high'] & 0x0FFF),
            7 => null,
            default => throw new LogicException('Not a time-based UUID.'),
        };

        if ($gregorian === null) {
            $unpacked = unpack('J', "\x00\x00".substr($this->bytes, 0, 6));

            if ($unpacked === false) {
                throw new LogicException('Unable to read the UUID bytes.');
            }

            $milliseconds = $unpacked[1];
            $seconds = intdiv($milliseconds, 1000);
            $microseconds = ($milliseconds % 1000) * 1000;
        } else {
            $unix = $gregorian - static::INTERVAL;
            $seconds = intdiv($unix, 10_000_000);
            $microseconds = intdiv($unix % 10_000_000, 10);
        }

        return new DateTimeImmutable(sprintf('@%d.%06d', $seconds, $microseconds));
    }

    #[\Override]
    public function jsonSerialize(): string
    {
        return $this->string;
    }

    /**
     * Build a UUID from a 48 bit timestamp followed by random bits.
     */
    protected static function fromTimestampAndRandom(int $timestamp, int $version): static
    {
        $bytes = substr(pack('J', $timestamp), 2).static::randomBytes(10);

        $bytes[6] = chr((ord($bytes[6]) & static::CLEAR_VER | $version) & 0xFF);
        $bytes[8] = chr((ord($bytes[8]) & static::CLEAR_VAR | static::VAR_RFC) & 0xFF);

        return new static($bytes);
    }

    /**
     * Strip the URN prefix, braces and hyphens, returning 32 lowercase hex characters or null.
     */
    protected static function normalizeHex(string $uuid): ?string
    {
        if (! preg_match('/^(?:urn:uuid:)?\{?([0-9a-f]{8})-?([0-9a-f]{4})-?([0-9a-f]{4})-?([0-9a-f]{4})-?([0-9a-f]{12})\}?$/iD', $uuid, $matches)) {
            return null;
        }

        return strtolower(implode('', array_slice($matches, 1)));
    }
}
