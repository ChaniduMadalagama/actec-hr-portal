<?php

namespace App\Http\Controllers;

use App\Services\SiteContentService;
use Illuminate\Contracts\View\View;

class PublicSiteController extends Controller
{
    public function home(SiteContentService $content): View
    {
        return view('site.home', [
            'site' => $content->getHomeContent(),
        ]);
    }
}
