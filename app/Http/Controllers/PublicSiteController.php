<?php

namespace App\Http\Controllers;

use App\Services\SiteContentService;
use Illuminate\Contracts\View\View;

class PublicSiteController extends Controller
{
    public function home(SiteContentService $content): View
    {
        return view('site.home', ['site' => $content->getHomeContent()]);
    }

    public function about(SiteContentService $content): View
    {
        return view('site.about', ['site' => $content->getHomeContent()]);
    }

    public function whyChoose(SiteContentService $content): View
    {
        return view('site.why-choose', ['site' => $content->getHomeContent()]);
    }

    public function services(SiteContentService $content): View
    {
        return view('site.services', ['site' => $content->getHomeContent()]);
    }

    public function serviceDetails(SiteContentService $content, ?string $slug = null): View
    {
        return view('site.service-details', [
            'site' => $content->getHomeContent(),
            'service' => $content->getServiceBySlug($slug),
        ]);
    }

    public function projects(SiteContentService $content): View
    {
        return view('site.projects', ['site' => $content->getHomeContent()]);
    }

    public function projectDetails(SiteContentService $content, ?string $slug = null): View
    {
        return view('site.project-details', [
            'site' => $content->getHomeContent(),
            'project' => $content->getProjectBySlug($slug),
        ]);
    }

    public function team(SiteContentService $content): View
    {
        return view('site.team', ['site' => $content->getHomeContent()]);
    }

    public function teamDetails(SiteContentService $content, ?string $slug = null): View
    {
        return view('site.team-details', [
            'site' => $content->getHomeContent(),
            'member' => $content->getTeamMemberBySlug($slug),
        ]);
    }

    public function pricing(SiteContentService $content): View
    {
        return view('site.pricing', ['site' => $content->getHomeContent()]);
    }

    public function faq(SiteContentService $content): View
    {
        return view('site.faq', ['site' => $content->getHomeContent()]);
    }

    public function contact(SiteContentService $content): View
    {
        return view('site.contact', ['site' => $content->getHomeContent()]);
    }
}
