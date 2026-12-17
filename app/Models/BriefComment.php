<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['client_brief_id', 'user_id', 'body'])]
class BriefComment extends Model
{
    public function clientBrief(): BelongsTo
    {
        return $this->belongsTo(ClientBrief::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
