<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Treatment extends Model
{
    public const CATEGORY_LABELS = [
        'baby' => 'Baby Spa',
        'kids' => 'Kids Spa',
        'mom' => 'Mom Spa',
    ];

    protected $fillable = [
        'slug',
        'title',
        'description',
        'price_amount',
        'duration_minutes',
        'category',
        'age_groups',
        'age_label',
        'benefits',
        'image_path',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'age_groups' => 'array',
            'benefits' => 'array',
            'price_amount' => 'integer',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Format treatment row into the shared frontend TreatmentItem shape.
     *
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        return [
            'id' => $this->slug,
            'db_id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => 'Rp '.number_format($this->price_amount, 0, ',', '.'),
            'price_amount' => $this->price_amount,
            'duration' => "{$this->duration_minutes} Menit",
            'duration_minutes' => $this->duration_minutes,
            'category' => $this->category,
            'categoryLabel' => self::CATEGORY_LABELS[$this->category] ?? $this->category,
            'ageGroups' => array_values($this->age_groups ?? []),
            'ageLabel' => $this->age_label,
            'benefits' => array_values($this->benefits ?? []),
            'image_url' => $this->image_path ? '/'.ltrim($this->image_path, '/') : null,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
        ];
    }

    /**
     * Return all active treatments formatted for public/user catalogs.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function activeCatalog(): array
    {
        return self::query()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (self $treatment) => $treatment->toFrontendArray())
            ->values()
            ->all();
    }
}

