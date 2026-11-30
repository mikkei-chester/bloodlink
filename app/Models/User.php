<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Support\SystemHealth;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'city', 'province', 'avatar_path', 'text_size', 'sidebar_theme', 'reduce_motion', 'high_contrast', 'email_notifications', 'drive_announcements', 'terms_accepted_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
            'reduce_motion' => 'boolean',
            'high_contrast' => 'boolean',
            'email_notifications' => 'boolean',
            'drive_announcements' => 'boolean',
        ];
    }

    /**
     * An account is exactly one of three types: admin, organization account, or member.
     * Only a member can hold a donor card or post a blood request.
     */
    /**
     * Deleting an account also removes its private files: the profile picture, the donor card
     * and the organization's verification document. Their database rows go with the account;
     * without this the files would stay on disk with nothing pointing at them. Proof documents
     * on blood requests are kept, because the requests themselves are kept.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            $paths = array_filter([
                $user->avatar_path,
                $user->donorProfile?->id_document_path,
                $user->organization?->document_path,
            ]);

            if ($paths) {
                Storage::disk('local')->delete($paths);
            }
        });
    }

    /**
     * The organization this account owns when that organization has records, which makes the account
     * impossible to delete: deleting it would delete the organization and, with it, its stock, bag
     * history, drives and staff list. An organization with nothing yet (an applicant) can still go.
     */
    public function organizationThatKeepsThisAccount(): ?Organization
    {
        $owned = $this->organization()->first();

        return $owned?->hasRecords() ? $owned : null;
    }

    /**
     * The password reset email in BloodLink's words instead of Laravel's.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * The "confirm your email" message in BloodLink's words. A mail server that is down must not break
     * signing up, so a failure is logged (and shown on the admin System health card) and the person asks
     * for another link from the banner. Returns whether the mail server accepted it.
     */
    public function sendEmailVerificationNotification(): bool
    {
        try {
            $this->notify(new VerifyEmailNotification);

            return true;
        } catch (\Throwable $e) {
            SystemHealth::markMailFailed($e);

            return false;
        }
    }

    /**
     * Where this account lands after signing in or confirming its email: its own portal's home, or
     * an organization's application page until the organization is approved.
     */
    public function homeUrl(): string
    {
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        }

        if ($this->isOrganizationAccount() && ($organization = $this->organization)) {
            return $organization->verification_status === 'approved'
                ? route('organization.dashboard')
                : route('organizations.show', $organization);
        }

        return route('dashboard');
    }

    /**
     * Address of the profile picture, or null when there is none. The version on the end
     * changes when the picture does, so a browser never shows a stale one.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path
            ? route('avatars.show', ['user' => $this->id, 'v' => $this->updated_at?->timestamp])
            : null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * An organization account is the account that registered an organization or one of its staff,
     * including removed staff: they never turn into a member account (the account-type rule).
     */
    public function isOrganizationAccount(): bool
    {
        return $this->organization()->exists() || $this->staffMembership()->exists();
    }

    /**
     * An administrator suspended this account (`suspended_at`). It cannot sign in until reinstated.
     * Never mass-assignable: only the admin suspend and reinstate actions set it, with forceFill.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Signed out everywhere straight away: their sessions end, and a new remember token makes any
     * "Remember me" cookie they hold worthless (as when staff are removed).
     */
    public function endSessions(): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)->delete();
        $this->forceFill(['remember_token' => Str::random(60)])->save();
    }

    /** Staff whose organization removed them: they cannot sign in any more. */
    public function isRemovedStaff(): bool
    {
        return ! $this->organization()->exists()
            && $this->staffMembership()->whereNotNull('removed_at')->exists();
    }

    /** owner, manager, staff, or null for an account that does not work for an organization. */
    public function organizationRole(): ?string
    {
        if ($this->getRelationValue('organization')) {
            return 'owner';
        }

        $membership = $this->getRelationValue('staffMembership');

        return $membership?->isActive() ? $membership->role : null;
    }

    /** The owner and managers add, change and remove staff and edit the organization's settings. */
    public function canManageOrganization(): bool
    {
        return in_array($this->organizationRole(), ['owner', 'manager'], true);
    }

    public function isMember(): bool
    {
        return ! $this->isAdmin() && ! $this->isOrganizationAccount();
    }

    /**
     * The random code in this member's drive check-in QR code, made the first time it is needed.
     * It identifies the member to blood bank staff only; the check-in page is closed to everyone else.
     */
    public function checkinCode(): string
    {
        if (! $this->checkin_code) {
            // No 0/O or 1/I, so a code read aloud or typed from a card is not mistaken.
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            do {
                $code = collect(range(1, 10))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->join('');
            } while (static::where('checkin_code', $code)->exists());

            $this->forceFill(['checkin_code' => $code])->save();
        }

        return $this->checkin_code;
    }

    public function accountType(): string
    {
        return $this->isAdmin() ? 'admin' : ($this->isOrganizationAccount() ? 'organization' : 'member');
    }

    /**
     * A user has one donor profile. Having one is what makes them a donor, whatever their role.
     */
    public function donorProfile(): HasOne
    {
        return $this->hasOne(DonorProfile::class);
    }

    /**
     * The organization this user registered (they are its owner). For the organization a user works for,
     * owner or staff, read $user->organization, which the accessor below fills in.
     */
    public function organization(): HasOne
    {
        return $this->hasOne(Organization::class);
    }

    /** This user's place on an organization's staff, if they are staff rather than the owner. */
    public function staffMembership(): HasOne
    {
        return $this->hasOne(OrganizationStaff::class);
    }

    /**
     * $user->organization: the organization this user works for, as its owner or as active staff. Every
     * organization page reads it, so staff see and act for their organization exactly as the owner does.
     * Removed staff get null and are let in nowhere.
     */
    public function getOrganizationAttribute(): ?Organization
    {
        if ($owned = $this->getRelationValue('organization')) {
            return $owned;
        }

        $membership = $this->getRelationValue('staffMembership');

        return $membership?->isActive() ? $membership->organization : null;
    }

    /**
     * A user can post many blood requests (as a requester).
     */
    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class, 'requester_id');
    }

    /**
     * A user can log many donations (as a donor).
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'donor_id');
    }

    /**
     * A user can respond to many blood requests (as a donor).
     */
    public function responses(): HasMany
    {
        return $this->hasMany(Response::class, 'donor_id');
    }
}
