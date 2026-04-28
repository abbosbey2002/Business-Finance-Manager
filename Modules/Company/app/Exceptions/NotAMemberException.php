<?php

declare(strict_types=1);

namespace Modules\Company\Exceptions;

use RuntimeException;

/**
 * Thrown by `CompanyService::assertMemberOf()` when the user is not a member
 * of the company (or holds the wrong role).
 */
final class NotAMemberException extends RuntimeException
{
    public static function notAMember(int $userId, int $companyId): self
    {
        return new self("User #{$userId} is not a member of company #{$companyId}.");
    }

    public static function wrongRole(int $userId, int $companyId, string $required): self
    {
        return new self(
            "User #{$userId} does not hold the required role '{$required}' in company #{$companyId}."
        );
    }
}
