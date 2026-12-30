<?php

declare(strict_types=1);

namespace Korobochkin\SrtReader;

use Korobochkin\SrtReader\Ast\SrtBlockNode;
use Korobochkin\SrtReader\Ast\SrtDocumentNode;

interface_exists(\Phplrt\Contracts\Source\Exception\SourceExceptionInterface::class);
interface_exists(\Phplrt\Contracts\Source\ReadableInterface::class);
interface_exists(\Phplrt\Contracts\Source\FileInterface::class);
interface_exists(\Phplrt\Contracts\Lexer\ChannelInterface::class);
interface_exists(\Phplrt\Contracts\Lexer\TokenInterface::class);
interface_exists(\Phplrt\Contracts\Lexer\LexerInterface::class);
interface_exists(\Phplrt\Contracts\Lexer\Exception\LexerExceptionInterface::class);
interface_exists(\Phplrt\Contracts\Lexer\Exception\RuntimeExceptionInterface::class);
enum_exists(\Phplrt\Contracts\Lexer\Channel::class);
class_exists(\Phplrt\Contracts\Lexer\UserDefinedChannel::class);
interface_exists(\Phplrt\Contracts\Parser\ParserInterface::class);
interface_exists(\Phplrt\Contracts\Parser\Exception\ParserExceptionInterface::class);
interface_exists(\Phplrt\Contracts\Parser\Exception\RuntimeExceptionInterface::class);

/**
 * @template TResult of SrtDocumentNode
 *
 * @template-implements \Phplrt\Contracts\Parser\ParserInterface<TResult>
 */
readonly class SrtParser implements \Phplrt\Contracts\Parser\ParserInterface
{
    /** @var int */
    public const int T_BOM = 0;
    /** @var int */
    public const int T_TIMECODE = 1;
    /** @var int */
    public const int T_ARROW = 2;
    /** @var int */
    public const int T_INDEX = 3;
    /** @var int */
    public const int T_BLANK = 4;
    /** @var int */
    public const int T_NEWLINE = 5;
    /** @var int */
    public const int T_TEXT = 6;

    /** @var array<int, non-empty-string> */
    private const array PARSER_EXPECTATIONS = array(
        'T_BOM',
        'T_TIMECODE',
        'T_ARROW',
        'T_INDEX',
        'T_BLANK',
        'T_NEWLINE',
        'T_TEXT',
        '/[^\\s]++/',
    );

    /** @var array<int, bool> */
    private const array PARSER_KEPT_TABLE = array(
        true,
        true,
        false,
        false,
        false,
        false,
        false,
        false,
        false,
        false,
        false,
        false,
    );

    /** @var array<int, array<int, true>|null> */
    private const array PARSER_START_PREDICTION_TABLE = array(
        null,
        array(
            3 => true,
        ),
        array(
            3 => true,
        ),
        array(
            5 => true,
        ),
        array(
            1 => true,
        ),
        array(
            2 => true,
        ),
        array(
            6 => true,
        ),
        array(
            6 => true,
        ),
        array(
            6 => true,
        ),
        null,
        null,
        array(
            4 => true,
        ),
    );

    /** @var array<int, list<int>> */
    private const array PARSER_SEQUENCE_PREDICTION_TABLE = array(
        1 => array(
            2,
            3,
            4,
            5,
            4,
            3,
            6,
            -12,
        ),
        7 => array(
            8,
            -4,
        ),
    );

    /**
     * @var \Phplrt\Parser\Parser<TResult>
     */
    protected \Phplrt\Parser\Parser $parser;

    protected readonly \Phplrt\Contracts\Lexer\LexerInterface $lexer;

    public function __construct()
    {
        $this->lexer = new \Phplrt\Lexer\Lexer(
            pattern: '/\\G(?|(?:(?:\\x{FEFF})(*MARK:0))|(?:(?:(\\d{2})[,.:，．。：](\\d{2})[,.:，．。：](\\d{2})[,.:，．。：](\\d{3}))(*MARK:1))|(?:(?:\\h*-->\\h*)(*MARK:2))|(?:(?:(?<=^)\\d+(?=\\r?\\n))(*MARK:3))|(?:(?:\\r?\\n\\r?\\n)(*MARK:4))|(?:(?:\\r?\\n)(*MARK:5))|(?:(?:(?<=^)[^\\r\\n]+)(*MARK:6))|(?:(?:[^\\s]++)(*MARK:7)))/Ssum',
            channels: array(
                'Hidden',
                7 => 'Unknown',
            ),
            names: array(
                'T_BOM',
                'T_TIMECODE',
                'T_ARROW',
                'T_INDEX',
                'T_BLANK',
                'T_NEWLINE',
                'T_TEXT',
            ),
            subgroups: array(
                1 => 4,
            ),
        );

        $this->parser = new \Phplrt\Parser\Parser(
            lexer: $this->lexer,
            grammar: array(
                new \Phplrt\Parser\Grammar\Repetition(1, 0, \INF),
                new \Phplrt\Parser\Grammar\Concatenation(array(2, 3, 4, 5, 4, 3, 6, 10)),
                new \Phplrt\Parser\Grammar\Lexeme(self::T_INDEX, true),
                new \Phplrt\Parser\Grammar\Lexeme(self::T_NEWLINE, false),
                new \Phplrt\Parser\Grammar\Lexeme(self::T_TIMECODE, true),
                new \Phplrt\Parser\Grammar\Lexeme(self::T_ARROW, false),
                new \Phplrt\Parser\Grammar\Repetition(7, 1, \INF),
                new \Phplrt\Parser\Grammar\Concatenation(array(8, 9)),
                new \Phplrt\Parser\Grammar\Lexeme(self::T_TEXT, true),
                new \Phplrt\Parser\Grammar\Optional(3),
                new \Phplrt\Parser\Grammar\Optional(11),
                new \Phplrt\Parser\Grammar\Lexeme(self::T_BLANK, false),
            ),
            initial: 0,
            reducers: array(
                0 => self::reduceDocument(...),
                1 => self::reduceBlock(...),
            ),
            expectations: self::PARSER_EXPECTATIONS,
            kept: self::PARSER_KEPT_TABLE,
            startPrediction: self::PARSER_START_PREDICTION_TABLE,
            sequencePrediction: self::PARSER_SEQUENCE_PREDICTION_TABLE,
        );
    }

    public function parse(\Phplrt\Contracts\Source\ReadableInterface $source): SrtDocumentNode
    {
        return $this->parser->parse($source);
    }

    private static function reduceDocument(\Phplrt\Parser\Context $ctx, mixed $children): SrtDocumentNode
    {
        return \Korobochkin\SrtReader\Ast\SrtDocumentNodeFactory::create($children);
    }

    private static function reduceBlock(\Phplrt\Parser\Context $ctx, mixed $children): SrtBlockNode
    {
        return \Korobochkin\SrtReader\Ast\SrtBlockNodeFactory::create($children);
    }
}
