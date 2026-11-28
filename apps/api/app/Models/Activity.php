<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the panel's history. Written by ActivityObserver; never edited. */
class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'activity_log';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fields' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "Sarah N. edited the player Daniel Okello" in the words the panel uses. */
    public function sentence(): string
    {
        $who = $this->user?->name ?? 'Someone';
        $verb = ['created' => 'added', 'updated' => 'edited', 'deleted' => 'removed'][$this->action] ?? $this->action;
        $what = self::NOUNS[$this->subject_type] ?? strtolower($this->subject_type);

        return "{$who} {$verb} {$what} {$this->subject_label}";
    }

    public const NOUNS = [
        'Player' => 'the player', 'StaffMember' => 'the staff member', 'Team' => 'the team',
        'Fixture' => 'the fixture', 'Article' => 'the article', 'GalleryAlbum' => 'the album',
        'GalleryPhoto' => 'a photo in', 'Video' => 'the video', 'Partner' => 'the partner',
        'WebsitePage' => 'the page', 'Setting' => 'the setting', 'User' => 'the account',
        'Role' => 'the role', 'Enquiry' => 'the enquiry from',
    ];
}
