<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kost extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active_until' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function images()
    {
        return $this->hasMany(KostImage::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'facility_kost', 'kost_id', 'facility_id');
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(KostSubscription::class)->latest();
    }

    public function latestSubscription()
    {
        return $this->hasOne(KostSubscription::class)->latestOfMany();
    }

    public function activeSubscription()
    {
        return $this->hasOne(KostSubscription::class)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now());
            })
            ->latestOfMany();
    }

    public function hasActiveSubscription(): bool
    {
        if ($this->active_until === null || $this->active_until->lte(now())) {
            return false;
        }

        return $this->activeSubscription()->exists();
    }

public function scopePublished($query)
{
    return $query->where('status', 'approved')
        ->whereNotNull('active_until')
        ->where('active_until', '>', now())
        ->whereDoesntHave('latestSubscription', function ($q) {
            $q->where('status', 'rejected');
        });
}

    public function takeDownIfExpired(): bool
    {
        if ($this->active_until !== null && $this->active_until->lte(now())) {
            if ($this->status === 'approved') {
                $this->update(['status' => 'expired']);
            }
            return true;
        }

        return false;
    }
}