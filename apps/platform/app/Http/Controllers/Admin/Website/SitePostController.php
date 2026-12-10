<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Website;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SitePostRequest;
use App\Models\SiteMedia;
use App\Models\SitePost;
use App\Models\User;
use App\Site\SitePosts;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** The website's blog (S22, A22.3; super admin): posts in English and Spanish. */
final class SitePostController extends Controller
{
    public function index(SitePosts $posts): Response
    {
        $posts->installStarters();

        return Inertia::render('admin/website/posts', [
            'posts' => SitePost::query()->orderByRaw("CASE status WHEN 'draft' THEN 0 ELSE 1 END")->orderByDesc('published_at')->orderByDesc('updated_at')->get()
                ->map(static fn (SitePost $p): array => [
                    'id' => $p->id, 'slug' => $p->slug, 'title' => $p->title, 'status' => $p->status, 'live' => $p->isLive(),
                    'published_at' => $p->published_at?->toIso8601String(), 'updated_at' => $p->updated_at?->toIso8601String(),
                ])->values()->all(),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(SitePost $post): Response
    {
        return $this->form($post);
    }

    public function store(SitePostRequest $request, SitePosts $posts, #[CurrentUser] User $actor): RedirectResponse
    {
        $post = $posts->save(null, $request->postData(), $actor);

        return redirect()->route('website.posts.edit', $post);
    }

    public function update(SitePostRequest $request, SitePost $post, SitePosts $posts, #[CurrentUser] User $actor): RedirectResponse
    {
        $posts->save($post, $request->postData(), $actor);

        return back();
    }

    public function destroy(SitePost $post, SitePosts $posts, #[CurrentUser] User $actor): RedirectResponse
    {
        $posts->remove($post, $actor);

        return redirect()->route('website.posts.index');
    }

    public function restore(int $post, SitePosts $posts, #[CurrentUser] User $actor): RedirectResponse
    {
        $posts->restore(SitePost::withTrashed()->findOrFail($post), $actor);

        return back();
    }

    private function form(?SitePost $post): Response
    {
        $both = static fn (?array $v): array => ['en' => $v['en'] ?? '', 'es' => $v['es'] ?? ''];

        return Inertia::render('admin/website/post', [
            'post' => $post === null ? null : [
                'id' => $post->id, 'slug' => $post->slug, 'title' => $both($post->title), 'summary' => $both($post->summary), 'body' => $both($post->body),
                'cover_media_id' => $post->cover_media_id, 'status' => $post->status, 'published_at' => $post->published_at?->toIso8601String(), 'live' => $post->isLive(),
            ],
            'media' => SiteMedia::query()->latest()->limit(300)->get()->map(static fn (SiteMedia $m): array => $m->forPage())->values()->all(),
        ]);
    }
}
