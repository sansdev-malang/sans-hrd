<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'api_url',
        'api_token',
        'is_active',
        'is_internal',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_internal' => 'boolean',
    ];

    public function scopeExternal($query)
    {
        return $query->where(function ($q) {
            $q->where('is_internal', false)->orWhereNull('is_internal');
        })->whereNotNull('api_url')->where('api_url', '!=', '');
    }

    public function scopeInternal($query)
    {
        return $query->where('is_internal', true);
    }

    public function isExternal(): bool
    {
        return ! $this->is_internal && ! empty($this->api_url);
    }
}
