<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = [
        'company_id',
        'user_one_id',
        'user_two_id',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at', 'asc');
    }

    public function latestMessage(): HasMany
    {
        return $this->hasMany(Message::class)->latest()->limit(1);
    }

    /**
     * Get the other participant in the conversation
     */
    public function getOtherUser(User $user): User
    {
        return $this->user_one_id === $user->id ? $this->userTwo : $this->userOne;
    }

    /**
     * Get unread messages count for a user
     */
    public function unreadCountFor(User $user): int
    {
        return $this->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Find or create a conversation between two users
     */
    public static function findOrCreateBetween(User $userOne, User $userTwo, int $companyId): self
    {
        $userOneId = min($userOne->id, $userTwo->id);
        $userTwoId = max($userOne->id, $userTwo->id);

        return self::firstOrCreate(
            [
                'user_one_id' => $userOneId,
                'user_two_id' => $userTwoId,
            ],
            [
                'company_id' => $companyId,
            ]
        );
    }

    /**
     * Scope to get conversations for a user
     */
    public function scopeForUser($query, User $user)
    {
        return $query->where('user_one_id', $user->id)
            ->orWhere('user_two_id', $user->id);
    }
}
