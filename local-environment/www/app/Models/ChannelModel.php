<?php

namespace App\Models;

use CodeIgniter\Model;

class ChannelModel extends Model
{
    protected $table            = 'channels';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'name', 'slug', 'stream_key', 'title', 'category',
        'description', 'color', 'restream_url',
    ];

    /** Colours handed out to new channels. */
    private const COLORS = ['#6246ea', '#d97706', '#0891b2', '#be185d', '#15803d', '#ef4444', '#3b82f6', '#8b5cf6'];

    public function findBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }

    public function findByStreamKey(string $key): ?array
    {
        return $this->where('stream_key', $key)->first();
    }

    /**
     * Creates a channel with a fresh secret stream key. Returns the new id.
     */
    public function createChannel(string $name): int
    {
        $name = trim($name);

        $this->insert([
            'name'        => $name,
            'slug'        => $this->uniqueSlug($name),
            'stream_key'  => self::generateStreamKey(),
            'title'       => $name . ' live',
            'category'    => config('LevelUp')->defaultCategory,
            'description' => '',
            'color'       => self::COLORS[array_rand(self::COLORS)],
        ]);

        return (int) $this->getInsertID();
    }

    public static function generateStreamKey(): string
    {
        return 'lu_' . bin2hex(random_bytes(16));
    }

    /**
     * The slug is the public name of the stream (URL + HLS file name), so it
     * only contains letters, digits, "-" and "_".
     */
    public function uniqueSlug(string $name): string
    {
        $base = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        if ($base === '') {
            $base = 'channel';
        }

        $slug = $base;
        $i    = 2;
        while ($this->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
