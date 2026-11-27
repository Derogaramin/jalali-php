<?php

declare(strict_types=1);

/**
 * Thrown by the formatter when it encounters a token that it cannot render.
 *
 * The token character is preserved on the exception to ease debugging of
 * malformed format strings without relying on string parsing of the message.
 */

namespace Jalali\Exception;

final class UnknownFormatException extends JalaliException
{
    /**
     * @param string $token   Single-character format token that was not recognised.
     * @param int    $position Zero-based offset of the token inside the format string.
     */
    public function __construct(
        private readonly string $token,
        private readonly int $position,
    ) {
        parent::__construct(
            \sprintf(
                'Unknown format token %s at position %d',
                \var_export($token, true),
                $position,
            ),
        );
    }

    public function token(): string
    {
        return $this->token;
    }

    public function position(): int
    {
        return $this->position;
    }
}
