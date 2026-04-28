<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Company\Exceptions\NotAMemberException;
use Modules\Company\Models\Company;
use Modules\Company\Models\CompanyMember;
use Modules\Company\Services\Contracts\CompanyService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->companies = app(CompanyService::class);
});

test('createForOwner creates company, owner membership and sets current company', function (): void {
    $user = User::factory()->create();

    $company = $this->companies->createForOwner($user, 'Acme MChJ');

    expect($company)->toBeInstanceOf(Company::class)
        ->and($company->name)->toBe('Acme MChJ')
        ->and($company->slug)->not->toBeEmpty();

    $member = CompanyMember::query()
        ->where('company_id', $company->id)
        ->where('user_id', $user->id)
        ->first();

    expect($member)->not->toBeNull()
        ->and($member->role)->toBe(CompanyMember::ROLE_OWNER);

    expect($user->fresh()->current_company_id)->toBe($company->id);
});

test('assertMemberOf throws when user is not a member', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $company = $this->companies->createForOwner($owner, 'A');

    $this->companies->assertMemberOf($company, $owner); // ok

    $this->companies->assertMemberOf($company, $other);
})->throws(NotAMemberException::class);

test('assertMemberOf with role rejects wrong role', function (): void {
    $owner = User::factory()->create();
    $company = $this->companies->createForOwner($owner, 'A');

    // Owner is owner, not staff.
    $this->companies->assertMemberOf($company, $owner, CompanyMember::ROLE_STAFF);
})->throws(NotAMemberException::class);

test('inviteMember + acceptInvitation creates membership', function (): void {
    $owner = User::factory()->create();
    $company = $this->companies->createForOwner($owner, 'A');
    $invitee = User::factory()->create(['email' => 'jane@demo.uz']);

    $invitation = $this->companies->inviteMember(
        $company,
        $invitee->email,
        CompanyMember::ROLE_ACCOUNTANT,
        $owner,
    );

    $member = $this->companies->acceptInvitation($invitation->token, $invitee);

    expect($member->role)->toBe(CompanyMember::ROLE_ACCOUNTANT)
        ->and($member->company_id)->toBe($company->id)
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('expired invitation cannot be accepted', function (): void {
    $owner = User::factory()->create();
    $company = $this->companies->createForOwner($owner, 'A');
    $invitee = User::factory()->create();

    $invitation = $this->companies->inviteMember($company, $invitee->email, CompanyMember::ROLE_STAFF, $owner);
    $invitation->forceFill(['expires_at' => now()->subDay()])->save();

    $this->companies->acceptInvitation($invitation->token, $invitee);
})->throws(RuntimeException::class);
