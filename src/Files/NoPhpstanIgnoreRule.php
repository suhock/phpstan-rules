<?php

/*
 * Copyright (c) 2026 Matthew Suhocki. All rights reserved.
 *
 * This software is licensed under the terms of the MIT License <https://opensource.org/licenses/MIT>.
 * The above copyright notice and this notice shall be included in all copies or substantial portions of this software.
 */

declare(strict_types=1);

namespace Suhock\PHPStan\Rules\Files;

use PhpParser\Node;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_diff;
use function array_values;
use function explode;
use function implode;
use function preg_match;
use function preg_replace;
use function sprintf;
use function trim;

/**
 * Reports every `phpstan-ignore` annotation, except those whose ignored error identifiers are all present in the
 * configured allow list. Since `phpstan-ignore-line` and `phpstan-ignore-next-line` do not accept error identifiers,
 * they can never be allow-listed and are always reported.
 *
 * Configure the exceptions via the "allowedIdentifiers" argument, e.g. ["missingType.iterableValue"].
 *
 * @implements Rule<FileNode>
 */
final class NoPhpstanIgnoreRule implements Rule
{
    private const PATTERN = '/@phpstan-ignore(-line|-next-line)?\b(.*)/';

    /**
     * @param list<string> $allowedIdentifiers
     */
    public function __construct(
        private readonly array $allowedIdentifiers = [],
    ) {}

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        $reported = [];

        foreach ((new NodeFinder())->find($node->getNodes(), static fn(Node $found): bool => true) as $found) {
            foreach ($found->getComments() as $comment) {
                foreach (explode("\n", $comment->getText()) as $index => $line) {
                    if (preg_match(self::PATTERN, $line, $matches) !== 1) {
                        continue;
                    }

                    $reportLine = $comment->getStartLine() + $index;

                    if (isset($reported[$reportLine])) {
                        continue;
                    }

                    $identifiers = self::parseIdentifiers($matches[2]);
                    $disallowed = array_values(array_diff($identifiers, $this->allowedIdentifiers));

                    if ($identifiers !== [] && $disallowed === []) {
                        continue;
                    }

                    $reported[$reportLine] = true;

                    $errors[] = RuleErrorBuilder::message(self::message('@phpstan-ignore' . $matches[1], $disallowed))
                        ->identifier('suhock.phpstanIgnore')
                        ->line($reportLine)
                        ->nonIgnorable()
                        ->build();
                }
            }
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private static function parseIdentifiers(string $rest): array
    {
        // Drop a trailing "(reason)" comment and any docblock terminator before reading identifiers.
        $rest = preg_replace('/\(.*$/', '', $rest) ?? $rest;
        $rest = preg_replace('#\*/.*$#', '', $rest) ?? $rest;

        $identifiers = [];

        foreach (explode(',', $rest) as $part) {
            if (preg_match('/[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+)*/', trim($part), $token) === 1) {
                $identifiers[] = $token[0];
            }
        }

        return $identifiers;
    }

    /**
     * @param list<string> $disallowed
     */
    private static function message(string $tag, array $disallowed): string
    {
        return $disallowed === []
            ? sprintf(
                'Suppressing errors via "%s" is not allowed; fix the error or add its identifier to the allowed list.',
                $tag,
            )
            : sprintf(
                'Suppressing error identifier(s) "%s" via "%s" is not allowed; fix the error or add to the allowed list.',
                implode('", "', $disallowed),
                $tag,
            );
    }
}
