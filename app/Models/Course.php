<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'fee',
        'quota',
        'start_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'fee' => 'integer',
            'quota' => 'integer',
            'start_date' => 'date',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'enrollments')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function registeredCount(): int
    {
        if (array_key_exists('registered_count', $this->attributes)) {
            return (int) $this->attributes['registered_count'];
        }

        return $this->enrollments()
            ->where('status', 'registered')
            ->count();
    }

    public function remainingQuota(): int
    {
        return max(0, (int) $this->quota - $this->registeredCount());
    }

    public function isFull(): bool
    {
        return $this->remainingQuota() <= 0;
    }

    public function isAvailableForRegistration(): bool
    {
        return $this->status === 'open' && !$this->isFull();
    }
}
