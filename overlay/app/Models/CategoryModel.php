<?php

namespace App\Models;

class CategoryModel extends BaseUuidModel
{
    protected $table         = 'categories';
    protected $allowedFields = ['id', 'name', 'slug', 'description', 'image_data', 'image_mime', 'is_active', 'sort_order'];

    public function active(): array
    {
        return $this->select('id, name, slug, description, sort_order')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->findAll();
    }

    /** Active categories with the number of published songs in each. */
    public function withCounts(): array
    {
        return $this->select('categories.name, categories.slug, categories.description, COUNT(m.id) AS total, (categories.image_data IS NOT NULL) AS has_image', false)
            ->join('music_categories mc', 'mc.category_id = categories.id', 'left')
            ->join("music m", "m.id = mc.music_id AND m.status = 'published' AND m.deleted_at IS NULL", 'left')
            ->where('categories.is_active', true)
            ->groupBy('categories.id')->orderBy('categories.sort_order')->orderBy('categories.name')->findAll();
    }
}
