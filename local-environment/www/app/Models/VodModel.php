<?php

namespace App\Models;

use CodeIgniter\Model;

class VodModel extends Model
{
    protected $table            = 'vods';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'channel_id', 'title', 'category', 'description', 'source', 'source_file',
        'folder', 'playlist', 'thumbnail', 'duration', 'views', 'status', 'error',
    ];

    /**
     * Joins the creator's data so cards can show the channel name/colour.
     */
    public function withChannel(): static
    {
        return $this->select('vods.*, channels.name AS channel_name, channels.slug AS channel_slug, channels.color AS channel_color')
            ->join('channels', 'channels.id = vods.channel_id');
    }

    /**
     * Only VODs that finished processing, newest first.
     */
    public function ready(?string $category = null): static
    {
        $this->withChannel()->where('vods.status', 'ready');

        if ($category !== null && $category !== '') {
            $this->where('vods.category', $category);
        }

        return $this->orderBy('vods.created_at', 'DESC')->orderBy('vods.id', 'DESC');
    }

    public function incrementViews(int $id): void
    {
        $this->builder()->where('id', $id)->set('views', 'views + 1', false)->update();
    }
}
