<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\SitePost;
use App\Site\SiteMeta;
use Inertia\Inertia;
use Inertia\Response;

/** The blog on realpod.app (S22, A22.3): published posts, newest first. */
final class BlogController extends Controller
{
    public function index(): Response
    {
        $posts = SitePost::query()->with('cover')->where('status', 'published')->where('published_at', '<=', now())
            ->orderByDesc('published_at')->paginate(12);

        $list = collect($posts->items())->map(static fn (SitePost $p): array => [
            'slug' => $p->slug, 'title' => $p->title, 'summary' => $p->summary,
            'published_at' => $p->published_at?->toIso8601String(), 'cover' => $p->cover?->forPage(),
        ])->values()->all();

        return Inertia::render('site/blog', [
            'posts' => $list,
            'pages' => ['current' => $posts->currentPage(), 'last' => $posts->lastPage()],
        ])->withViewData(['meta' => SiteMeta::forBlog($list)]);
    }

    public function show(string $slug): Response
    {
        $post = SitePost::query()->with('cover')->where('slug', $slug)->first();
        abort_unless($post !== null && $post->isLive(), 404);

        return Inertia::render('site/post', [
            'post' => [
                'slug' => $post->slug, 'title' => $post->title, 'summary' => $post->summary, 'body' => $post->body,
                'published_at' => $post->published_at?->toIso8601String(), 'cover' => $post->cover?->forPage(),
            ],
        ])->withViewData(['meta' => SiteMeta::forPost($post)]);
    }
}
