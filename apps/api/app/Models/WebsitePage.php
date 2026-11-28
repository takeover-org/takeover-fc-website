<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The words, lists and photos on one of the website's own pages (Home, The
 * club, Academy…). Which blocks a page has, and their shape, is fixed in
 * App\Support\PageContent; editors change the content, never the layout.
 */
#[Fillable(['slug', 'title', 'content', 'updated_by'])]
class WebsitePage extends Model
{
    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
