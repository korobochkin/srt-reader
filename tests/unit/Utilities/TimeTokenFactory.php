<?php

declare(strict_types=1);

namespace Korobochkin\SrtReader\Tests\Unit\Utilities;

use Korobochkin\SrtReader\SrtParser;
use Phplrt\Lexer\Token\Token;

final class TimeTokenFactory
{
    /**
     * Creates a Composite token representing a timecode value.
     *
     * Structure matches the real lexer output where all child tokens
     * have zero-padded string values (HH, MM, SS as 2 digits, ms as 3 digits).
     *
     * @param int<0, max> $hours
     * @param int<0, max> $minutes
     * @param int<0, max> $seconds
     * @param int<0, max> $milliseconds
     * @return Token
     */
    public static function createTime(
        int $hours,
        int $minutes,
        int $seconds,
        int $milliseconds,
    ): Token {
        return TokenFactory::create(
            SrtParser::T_TIMECODE,
            \sprintf('%02d:%02d:%02d,%03d', $hours, $minutes, $seconds, $milliseconds),
            0,
            array(
                \sprintf('%02d', $hours),
                \sprintf('%02d', $minutes),
                \sprintf('%02d', $seconds),
                \sprintf('%03d', $milliseconds),
            ),
        );
    }
}
