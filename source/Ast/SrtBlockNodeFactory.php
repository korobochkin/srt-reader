<?php

declare(strict_types=1);

namespace Korobochkin\SrtReader\Ast;

use Phplrt\Lexer\Token\Token;

/**
 * @psalm-api
 */
class SrtBlockNodeFactory
{
    /**
     * @param array{0: Token, 1: Token, 2: Token, 3: Token, ...<int, Token>} $children
     * @return SrtBlockNode
     * @throws \InvalidArgumentException
     */
    public static function create(array $children): SrtBlockNode
    {
        if (($childrenCounter = \count($children)) < 4) {
            throw new \InvalidArgumentException('Invalid $children structure: expected at least 4 elements but got ' . $childrenCounter);
        }
        return new SrtBlockNode(
            (int) $children[0]->value,
            self::createTime($children[1]),
            self::createTime($children[2]),
            implode(
                ' ',
                array_map(
                    static fn(Token $token) => trim((string) $token->value),
                    \array_slice($children, 3),
                ),
            ),
        );
    }

    /**
     * @param Token $time
     * @return int
     * @psalm-suppress PossiblyNullReference 4 elements guaranteed by grammar
     */
    public static function createTime(Token $time): int
    {
        return
            ((int) $time->captures[0] * 3600000) // hours
            + ((int) $time->captures[1] * 60000) // minutes
            + ((int) $time->captures[2] * 1000) // seconds
            + (int) $time->captures[3]; // milliseconds
    }
}
