<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ContactRequest;
use App\Models\User;
use App\Site\SiteLeads;
use App\Site\SiteMeta;
use App\Site\SitePages;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public website on realpod.app (web journey screen 1, S22): every page
 * is built from sections the super admin edits in the website builder,
 * with the defaults until then.
 */
final class SitePageController extends Controller
{
    public function home(SitePages $pages, #[CurrentUser] ?User $viewer): Response
    {
        return $this->render('home', $pages, $viewer);
    }

    public function audience(string $audience, SitePages $pages, #[CurrentUser] ?User $viewer): Response
    {
        return $this->render("for/{$audience}", $pages, $viewer);
    }

    public function about(SitePages $pages, #[CurrentUser] ?User $viewer): Response
    {
        return $this->render('about', $pages, $viewer);
    }

    public function pricing(SitePages $pages, #[CurrentUser] ?User $viewer): Response
    {
        return $this->render('pricing', $pages, $viewer);
    }

    public function contact(SitePages $pages, #[CurrentUser] ?User $viewer): Response
    {
        return $this->render('contact', $pages, $viewer);
    }

    /** A contact or demo request (rate-limited; the hidden `website` field must stay empty). */
    public function send(ContactRequest $request, SiteLeads $leads): RedirectResponse
    {
        $leads->receive($request->lead(), app()->getLocale());

        return back()->with('contactSent', true);
    }

    private function render(string $slug, SitePages $pages, ?User $viewer): Response
    {
        $shown = $pages->show($slug, $viewer);
        abort_if($shown === null, 404);

        // Title, description, share image, JSON-LD and the page's words, written
        // by the server for link previews, search and answer engines (A22.6).
        return Inertia::render('site/page', $shown)
            ->withViewData(['meta' => SiteMeta::forPage($shown, $slug === 'home' ? '/' : '/'.$slug)]);
    }
}
