<?php

namespace App\Controllers;

use App\Models\VodModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class VodController extends BaseController
{
    /**
     * Catalogue of VODs, with the same category filters as the live streams page.
     */
    public function index()
    {
        $config           = config('LevelUp');
        $selectedCategory = $this->request->getGet('category');

        $totalVods = (new VodModel())->where('status', 'ready')->countAllResults();
        $vods      = (new VodModel())->ready($selectedCategory)->findAll();

        return view('vod/index', [
            'pageTitle'        => 'Video on Demand | Level Up Live',
            'vods'             => $vods,
            'categories'       => array_keys($config->categories),
            'selectedCategory' => $selectedCategory,
            'totalVods'        => $totalVods,
        ]);
    }

    /**
     * Player page of one VOD.
     */
    public function watch($id)
    {
        $vod = ctype_digit((string) $id) ? (new VodModel())->ready()->where('vods.id', (int) $id)->first() : null;

        if ($vod === null || empty($vod['playlist'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        (new VodModel())->incrementViews((int) $vod['id']);
        $vod['views']++;

        $related = (new VodModel())->ready()
            ->where('vods.channel_id', $vod['channel_id'])
            ->where('vods.id !=', $vod['id'])
            ->findAll(8);

        return view('vod/player', [
            'pageTitle' => $vod['title'] . ' | Level Up Live',
            'vod'       => $vod,
            'related'   => $related,
        ]);
    }
}
