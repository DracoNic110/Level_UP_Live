<?php

namespace App\Models;

use CodeIgniter\Model;

class ChatMessageModel extends Model
{
    protected $table         = 'chat_messages';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['channel_id', 'nickname', 'message', 'created_at'];

    /**
     * Messages of a channel newer than $afterId (oldest first).
     * With $afterId = 0 it returns the latest $limit messages.
     */
    public function since(int $channelId, int $afterId = 0, int $limit = 50): array
    {
        if ($afterId > 0) {
            return $this->where('channel_id', $channelId)
                ->where('id >', $afterId)
                ->orderBy('id', 'ASC')
                ->findAll($limit);
        }

        $rows = $this->where('channel_id', $channelId)
            ->orderBy('id', 'DESC')
            ->findAll($limit);

        return array_reverse($rows);
    }
}
