<?php

declare(strict_types=1);

namespace Korobochkin\SrtReader\Tests\Unit\Utilities;

use Korobochkin\SrtReader\SrtParser;
use Phplrt\Contracts\Lexer\TokenInterface;
use Phplrt\Contracts\Lexer\UserDefinedChannel;
use Phplrt\Lexer\Token\Token;

class TokenFactory
{
    /**
     * @var non-empty-string[]
     */
    private static array $names;

    /**
     * @param SrtParser::T_* $id
     * @param string $value
     * @return Token
     */
    public static function create(
        int $id,
        string $value,
        int $offset = TokenInterface::MIN_OFFSET,
        array $captures = array()
    ): Token {
        return new Token(
            $id,
            self::getName($id),
            new UserDefinedChannel('Default'),
            $value,
            $offset,
            $captures
        );
    }

    /**
     * @param SrtParser::T_* $id
     * @return non-empty-string
     * @throws \LogicException
     */
    protected static function getName(int $id): string
    {
        if (!isset(self::$names)) {
            self::prepareNames();
        }
        $name = array_search(
            $id,
            self::$names,
            true
        );
        if (!$name) {
            throw new \LogicException('Invalid $id');
        }
        return $name;
    }

    private static function prepareNames(): void
    {
        self::$names = new \ReflectionClass(SrtParser::class)->getConstants();
    }
}
