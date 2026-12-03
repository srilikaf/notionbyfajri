<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['parent_id', 'title', 'icon', 'content', 'is_favorite'];

    protected $casts = ['is_favorite' => 'boolean'];

    protected static function booted(): void
    {
        static::deleting(function (Page $page) {
            $page->children->each->delete();
        });
    }

    public function restoreWithChildren(): void
    {
        $this->restore();
        $this->children()->onlyTrashed()->get()->each->restoreWithChildren();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id');
    }
}