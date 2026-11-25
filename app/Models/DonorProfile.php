<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'blood_type', 'last_donation_date', 'eligibility_reminded_at', 'is_available', 'verification_status', 'id_document_path', 'verified_at', 'verified_by', 'rejection_note'])]
/**
 * A member's donor card: blood type, availability, last donation date and the
 * administrator's verification of their ID document.
 *
 * Only member accounts hold one. A first-time donor gets it when a donation is logged
 * (approved at once) or when they submit the card themselves (pending review).
 */
class DonorProfile extends Model
{
    protected function casts(): array
    {
        return [
            'last_donation_date' => 'date',
            'eligibility_reminded_at' => 'datetime',
            'is_available' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /** The member who owns this card. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The administrator who approved or rejected the card (verified_by). */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
