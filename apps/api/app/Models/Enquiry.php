<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A message sent through one of the website's forms. Never deleted. */
class Enquiry extends Model
{
    public const TYPES = ['General', 'Partnership', 'Sponsorship', 'Media', 'Player', 'Coaching', 'Volunteer', 'Support', 'Careers'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'consent_at' => 'datetime',
            'notified_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** The inbox for a type, from Site settings; everything falls back to the general address. */
    public static function inboxFor(string $type): string
    {
        $contact = Setting::get('contact', []);
        $key = match ($type) {
            'Partnership', 'Sponsorship' => 'partnerships',
            'Media' => 'media',
            'Player', 'Coaching', 'Volunteer' => 'players',
            default => 'general',
        };

        return $contact[$key] ?? $contact['general'] ?? config('mail.club_inbox');
    }
}
