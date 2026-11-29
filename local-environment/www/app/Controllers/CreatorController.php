<?php

namespace App\Controllers;

use App\Libraries\LiveStatus;
use App\Libraries\VodProcessor;
use App\Models\ChannelModel;
use App\Models\VodModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Creator Studio: where a creator starts a live broadcast (settings + OBS
 * connection details + restream) and uploads videos.
 *
 * There are no user accounts in this project. A creator "owns" a channel by
 * knowing its secret stream key: creating a channel or signing in with a key
 * stores the channel id in the session.
 */
class CreatorController extends BaseController
{
    private const SESSION_KEY = 'creator_channel_id';

    // ----------------------------------------------------------------- page

    public function index()
    {
        $config  = config('LevelUp');
        $channel = $this->currentChannel();

        $data = [
            'pageTitle'  => 'Creator Studio | Level Up Live',
            'channel'    => $channel,
            'categories' => array_keys($config->categories),
        ];

        if ($channel !== null) {
            $live = new LiveStatus();

            $restreamHost = '';
            if (! empty($channel['restream_url'])) {
                $restreamHost = (string) parse_url($channel['restream_url'], PHP_URL_HOST);
            }

            $data += [
                'isLive'       => $live->isLive($channel['slug']),
                'rtmpServer'   => 'rtmp://' . $this->request->getUri()->getHost() . '/' . $config->rtmpApp,
                'restreamHost' => $restreamHost,
                'extensions'   => $config->uploadExtensions,
                'maxUploadMb'  => $config->maxUploadMb,
                'vods'         => (new VodModel())->where('channel_id', $channel['id'])
                    ->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->findAll(),
            ];
        }

        return view('creator/index', $data);
    }

    // ------------------------------------------------------------- identity

    public function createChannel(): RedirectResponse
    {
        $rules = [
            'channel_name' => [
                'label' => 'Channel name',
                'rules' => 'required|min_length[3]|max_length[30]|is_unique[channels.name]',
                'errors' => ['is_unique' => 'That channel name is already taken.'],
            ],
        ];

        if (! $this->validate($rules)) {
            return $this->fail($this->validator->getErrors(), 'channel');
        }

        $id = (new ChannelModel())->createChannel((string) $this->request->getPost('channel_name'));

        return $this->signInAs($id, 'Channel created. Set up your stream below.');
    }

    public function signIn(): RedirectResponse
    {
        $key     = trim((string) $this->request->getPost('stream_key'));
        $channel = $key !== '' ? (new ChannelModel())->findByStreamKey($key) : null;

        if ($channel === null || ! hash_equals($channel['stream_key'], $key)) {
            return $this->fail(['stream_key' => 'That stream key does not match any channel.'], 'signin');
        }

        return $this->signInAs((int) $channel['id'], 'Welcome back, ' . $channel['name'] . '.');
    }

    public function signOut(): RedirectResponse
    {
        session()->remove(self::SESSION_KEY);

        return redirect()->to('creator')->with('success', 'You have left the Creator Studio.');
    }

    // ----------------------------------------------------------- go live

    /**
     * Title / category / description of the next (or current) broadcast.
     * The VOD that is generated when the broadcast ends inherits them.
     */
    public function saveLive(): RedirectResponse
    {
        $channel = $this->currentChannel();
        if ($channel === null) {
            return $this->mustSignIn();
        }

        $rules = [
            'title'       => 'required|max_length[120]',
            'category'    => 'required|in_list[' . implode(',', array_keys(config('LevelUp')->categories)) . ']',
            'description' => 'permit_empty|max_length[500]',
        ];

        if (! $this->validate($rules)) {
            return $this->fail($this->validator->getErrors(), 'go-live');
        }

        (new ChannelModel())->update($channel['id'], [
            'title'       => trim((string) $this->request->getPost('title')),
            'category'    => (string) $this->request->getPost('category'),
            'description' => trim((string) $this->request->getPost('description')),
        ]);

        return redirect()->to('creator')->with('success', 'Stream settings saved.')->with('focus', 'go-live');
    }

    /**
     * Optional: forward the broadcast to YouTube, Twitch... The full RTMP URL
     * (server + key) is stored and copied to a small file that the streaming
     * container reads (docker-compose/streaming/scripts/restream.sh).
     */
    public function saveRestream(): RedirectResponse
    {
        $channel = $this->currentChannel();
        if ($channel === null) {
            return $this->mustSignIn();
        }

        $url = trim((string) $this->request->getPost('restream_url'));

        if ($url !== '' && ! preg_match('#^rtmps?://[^\s]{4,240}$#i', $url)) {
            return $this->fail(['restream_url' => 'Enter a full RTMP address, e.g. rtmp://a.rtmp.youtube.com/live2/your-key'], 'restream');
        }

        (new ChannelModel())->update($channel['id'], ['restream_url' => $url === '' ? null : $url]);

        $file = WRITEPATH . 'restream/' . $channel['slug'] . '.url';
        if ($url === '') {
            if (is_file($file)) {
                @unlink($file);
            }
            $message = 'Restreaming turned off.';
        } else {
            if (file_put_contents($file, $url . "\n") === false) {
                return $this->fail(['restream_url' => 'Could not save the restream target (writable/restream is not writable).'], 'restream');
            }
            $message = 'Restream saved. It starts the next time you go live.';
        }

        return redirect()->to('creator')->with('success', $message)->with('focus', 'restream');
    }

    public function regenerateKey(): RedirectResponse
    {
        $channel = $this->currentChannel();
        if ($channel === null) {
            return $this->mustSignIn();
        }

        (new ChannelModel())->update($channel['id'], ['stream_key' => ChannelModel::generateStreamKey()]);

        return redirect()->to('creator')
            ->with('success', 'New stream key generated. Update it in OBS: the old one no longer works.')
            ->with('focus', 'go-live');
    }

    // ------------------------------------------------------------ VOD upload

    public function upload(): RedirectResponse
    {
        $channel = $this->currentChannel();
        if ($channel === null) {
            return $this->mustSignIn();
        }

        $config = config('LevelUp');
        $rules  = [
            'title'       => 'required|max_length[120]',
            'category'    => 'required|in_list[' . implode(',', array_keys($config->categories)) . ']',
            'description' => 'permit_empty|max_length[500]',
            'video'       => [
                'label'  => 'Video file',
                'rules'  => sprintf(
                    'uploaded[video]|ext_in[video,%s]|max_size[video,%d]',
                    $config->uploadExtensions,
                    $config->maxUploadMb * 1024
                ),
                'errors' => [
                    'uploaded' => 'Choose a video file to upload.',
                    'ext_in'   => 'That file type is not supported. Use: ' . str_replace(',', ', ', $config->uploadExtensions) . '.',
                    'max_size' => 'The video is too big (maximum ' . $config->maxUploadMb . ' MB).',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return $this->fail($this->validator->getErrors(), 'upload');
        }

        $file   = $this->request->getFile('video');
        $folder = 'vod-' . bin2hex(random_bytes(6));
        $name   = $folder . '.' . strtolower($file->getClientExtension());

        $vods = new VodModel();
        $vods->insert([
            'channel_id'  => $channel['id'],
            'title'       => trim((string) $this->request->getPost('title')),
            'category'    => (string) $this->request->getPost('category'),
            'description' => trim((string) $this->request->getPost('description')),
            'source'      => 'upload',
            'folder'      => $folder,
            'status'      => 'processing',
        ]);
        $vodId = (int) $vods->getInsertID();

        try {
            $file->move(WRITEPATH . 'uploads', $name);
        } catch (\Throwable $e) {
            $vods->delete($vodId);

            return $this->fail(['video' => 'The file could not be stored: ' . $e->getMessage()], 'upload');
        }

        $vods->update($vodId, ['source_file' => 'uploads/' . $name]);

        VodProcessor::spawnBackground($vodId);

        return redirect()->to('creator')
            ->with('success', 'Upload received. The video is being converted and will appear on Video on Demand when it is ready.')
            ->with('focus', 'my-videos');
    }

    public function deleteVod($id): RedirectResponse
    {
        $channel = $this->currentChannel();
        if ($channel === null) {
            return $this->mustSignIn();
        }

        $vod = ctype_digit((string) $id) ? (new VodModel())->find((int) $id) : null;

        // creators can only delete their own videos
        if ($vod === null || (int) $vod['channel_id'] !== (int) $channel['id']) {
            return redirect()->to('creator')->with('error', 'Video not found.')->with('focus', 'my-videos');
        }

        (new VodProcessor())->deleteFiles($vod);
        (new VodModel())->delete($vod['id']);

        return redirect()->to('creator')->with('success', 'Video deleted.')->with('focus', 'my-videos');
    }

    // -------------------------------------------------------------- helpers

    private function currentChannel(): ?array
    {
        $id = session()->get(self::SESSION_KEY);

        return $id ? (new ChannelModel())->find((int) $id) : null;
    }

    private function signInAs(int $channelId, string $message): RedirectResponse
    {
        session()->regenerate();
        session()->set(self::SESSION_KEY, $channelId);

        return redirect()->to('creator')->with('success', $message);
    }

    private function mustSignIn(): RedirectResponse
    {
        return redirect()->to('creator')->with('error', 'Create a channel or sign in with your stream key first.');
    }

    /**
     * Back to the page with the validation errors and what the user typed.
     */
    private function fail(array $errors, string $focus): RedirectResponse
    {
        return redirect()->to('creator')->withInput()->with('errors', $errors)->with('focus', $focus);
    }
}
