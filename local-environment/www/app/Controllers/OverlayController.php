<?php

namespace App\Controllers;

use App\Models\ChannelModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Transparent graphics for OBS ("Browser source"): a lower-third with the
 * channel name, the stream title and the live chat.
 *
 *   http://localhost:8080/overlay/<channel-slug>            lower third
 *   http://localhost:8080/overlay/<channel-slug>?chat=1     lower third + chat
 */
class OverlayController extends BaseController
{
    public function show($slug)
    {
        $channel = (new ChannelModel())->findBySlug((string) $slug);
        if ($channel === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('overlay/index', [
            'channelId' => (int) $channel['id'],
            'slug'      => $channel['slug'],
            'showChat'  => $this->request->getGet('chat') === '1',
        ]);
    }
}
