<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDelegation extends Model
{
    protected $fillable = [
        'user_id',
        'delegate_user_id',
        'start_date',
        'end_date',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    /** The official whose signing authority is being lent. */
    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The stand-in who signs as Plh. */
    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_user_id');
    }
}
