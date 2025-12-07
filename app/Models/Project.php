<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'image_url',
        'slug',
        'short_description',
        'body',
        'location',
        'target_trees',
        'cost_per_tree',
        'partner_name',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'body' => 'array',
        ];
    }

    public function donations()
    {
        return $this->hasMany(Donation::class);
    }

    public function projectUpdates()
    {
        return $this->hasMany(ProjectUpdate::class)->latest();
    }
}
