<?php

namespace App\Http\Controllers;

use App\Services\SiteContentService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicSiteController extends Controller
{
    public function home(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.home', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function about(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.about', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function whyChoose(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.why-choose', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function services(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.services', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function serviceDetails(Request $request, SiteContentService $content, ?string $slug = null): Response
    {
        return $this->cachedView($request, $content, 'site.service-details', [
            'site' => $content->getHomeContent(),
            'service' => $content->getServiceBySlug($slug),
        ]);
    }

    public function projects(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.projects', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function projectDetails(Request $request, SiteContentService $content, ?string $slug = null): Response
    {
        return $this->cachedView($request, $content, 'site.project-details', [
            'site' => $content->getHomeContent(),
            'project' => $content->getProjectBySlug($slug),
        ]);
    }

    public function team(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.team', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function teamDetails(Request $request, SiteContentService $content, ?string $slug = null): Response
    {
        return $this->cachedView($request, $content, 'site.team-details', [
            'site' => $content->getHomeContent(),
            'member' => $content->getTeamMemberBySlug($slug),
        ]);
    }

    public function pricing(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.pricing', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function faq(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.faq', [
            'site' => $content->getHomeContent(),
        ]);
    }

    public function contact(Request $request, SiteContentService $content): Response
    {
        return $this->cachedView($request, $content, 'site.contact', [
            'site' => $content->getHomeContent(),
        ]);
    }

    private function cachedView(Request $request, SiteContentService $content, string $view, array $data): Response
    {
        $versionSeed = implode('|', [
            $view,
            $request->getPathInfo(),
            $content->getLastUpdatedAt() ?? 'defaults',
            (string) (@filemtime(public_path('site/site.css')) ?: 1),
            (string) (@filemtime(public_path('site/site.js')) ?: 1),
        ]);
        $etag = '"' . substr(sha1($versionSeed), 0, 20) . '"';

        $response = response('');
        $response->setEtag($etag);
        $response->header('Cache-Control', 'public, max-age=0, must-revalidate');

        if ($response->isNotModified($request)) {
            return $response;
        }

        $html = view($view, $data)->render();

        return response($html, 200)
            ->setEtag($etag)
            ->header('Cache-Control', 'public, max-age=0, must-revalidate');
    }
}
