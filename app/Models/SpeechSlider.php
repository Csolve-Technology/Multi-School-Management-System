<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpeechSlider extends Model
{
    use HasFactory;

    public const LAYOUT_FEATURED = 'featured';
    public const LAYOUT_MANAGEMENT = 'management';

    protected $fillable = [
        'name',
        'designation',
        'speech',
        'image',
        'layout',
        'display_order',
        'is_active',
        'school_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    public function scopeForSchool($query, $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    public function isFeaturedLayout(): bool
    {
        return ($this->layout ?: self::LAYOUT_FEATURED) === self::LAYOUT_FEATURED;
    }
}
