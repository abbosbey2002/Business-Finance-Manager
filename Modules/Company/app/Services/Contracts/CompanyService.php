<?php

declare(strict_types=1);

namespace Modules\Company\Services\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Company\Models\Company;
use Modules\Company\Models\CompanyInvitation;
use Modules\Company\Models\CompanyMember;

interface CompanyService
{
    /**
     * Create a new company with the given user as its owner. Also creates the
     * matching `company_members` row (role=owner) and sets the user's
     * `current_company_id` so the dashboard shows the new company immediately.
     */
    public function createForOwner(User $owner, string $name): Company;

    /**
     * Issue an invitation. The invited user joins via {@see acceptInvitation}.
     */
    public function inviteMember(Company $company, string $email, string $role, User $invitedBy): CompanyInvitation;

    /**
     * Atomically consume an invitation token and create the membership.
     * Returns the membership row. Throws on expired / already-accepted tokens.
     */
    public function acceptInvitation(string $token, User $user): CompanyMember;

    /**
     * Switch the user's "current" company (the one rendered in the dashboard).
     * Verifies membership before applying.
     */
    public function setCurrent(User $user, Company $company): void;

    /**
     * Companies this user belongs to (any role).
     *
     * @return Collection<int, Company>
     */
    public function listForUser(User $user): Collection;

    /**
     * Throw when the user is not a member of the company, or when a specific
     * role is required and the user's role is different.
     */
    public function assertMemberOf(Company $company, User $user, ?string $role = null): void;
}
