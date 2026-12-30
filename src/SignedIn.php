<?php

declare(strict_types=1);

namespace ScraperCheck\Symfony;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * The usual answer to "is this somebody signed in?", for a site with Symfony's security.
 */
final class SignedIn
{
    public function __construct(private readonly ?TokenStorageInterface $tokens)
    {
    }

    public function __invoke(): bool
    {
        return $this->tokens?->getToken()?->getUser() !== null;
    }
}
