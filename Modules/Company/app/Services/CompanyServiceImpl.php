<?php

declare(strict_types=1);

namespace Modules\Company\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Company\Exceptions\NotAMemberException;
use Modules\Company\Models\Company;
use Modules\Company\Models\CompanyInvitation;
use Modules\Company\Models\CompanyMember;
use Modules\Company\Services\Contracts\CompanyService;
use RuntimeException;

final class CompanyServiceImpl implements CompanyService
{
    private const INVITATION_TTL_DAYS = 14;

    public function createForOwner(User $owner, string $name): Company
    {
        return DB::transaction(function () use ($owner, $name): Company {
            $company = Company::create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'default_currency' => 'UZS',
                'timezone' => 'Asia/Tashkent',
                'created_by_user_id' => $owner->id,
            ]);

            CompanyMember::create([
                'company_id' => $company->id,
                'user_id' => $owner->id,
                'role' => CompanyMember::ROLE_OWNER,
                'joined_at' => now(),
            ]);

            $owner->forceFill(['current_company_id' => $company->id])->save();

            return $company;
        });
    }

    public function inviteMember(Company $company, string $email, string $role, User $invitedBy): CompanyInvitation
    {
        if (! in_array($role, CompanyMember::ROLES, true)) {
            throw new RuntimeException("Unknown role '{$role}'.");
        }

        return CompanyInvitation::create([
            'company_id' => $company->id,
            'email' => mb_strtolower($email),
            'role' => $role,
            'token' => $this->uniqueInvitationToken(),
            'invited_by_user_id' => $invitedBy->id,
            'expires_at' => now()->addDays(self::INVITATION_TTL_DAYS),
        ]);
    }

    public function acceptInvitation(string $token, User $user): CompanyMember
    {
        return DB::transaction(function () use ($token, $user): CompanyMember {
            /** @var CompanyInvitation|null $invitation */
            $invitation = CompanyInvitation::query()
                ->where('token', $token)
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                throw new RuntimeException(__('company::messages.invitation_not_found'));
            }

            if (! $invitation->isUsable()) {
                throw new RuntimeException(__('company::messages.invitation_expired_or_used'));
            }

            $invitation->forceFill(['accepted_at' => now()])->save();

            return CompanyMember::firstOrCreate(
                ['company_id' => $invitation->company_id, 'user_id' => $user->id],
                [
                    'role' => $invitation->role,
                    'invited_by_user_id' => $invitation->invited_by_user_id,
                    'invited_at' => $invitation->created_at,
                    'joined_at' => now(),
                ],
            );
        });
    }

    public function setCurrent(User $user, Company $company): void
    {
        $this->assertMemberOf($company, $user);

        $user->forceFill(['current_company_id' => $company->id])->save();
    }

    public function listForUser(User $user): Collection
    {
        /** @var Collection<int, Company> $companies */
        $companies = $user->companies()->get();

        return $companies;
    }

    public function assertMemberOf(Company $company, User $user, ?string $role = null): void
    {
        $query = CompanyMember::query()
            ->where('company_id', $company->id)
            ->where('user_id', $user->id);

        if ($role !== null) {
            $query->where('role', $role);
        }

        if (! $query->exists()) {
            throw new NotAMemberException(
                "User {$user->id} is not a {$role}member of company {$company->id}."
            );
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) !== '' ? Str::slug($name) : 'company';
        $candidate = $base;
        $suffix = 1;

        while (Company::query()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function uniqueInvitationToken(): string
    {
        do {
            $candidate = Str::random(48);
        } while (CompanyInvitation::query()->where('token', $candidate)->exists());

        return $candidate;
    }
}
