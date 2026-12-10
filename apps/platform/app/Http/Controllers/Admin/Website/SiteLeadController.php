<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Website;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteLeadRequest;
use App\Models\SiteLead;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Website requests (S22, A22.3; super admin): contact and demo requests from
 * realpod.app/contact, worked from new to replied to closed, with notes.
 */
final class SiteLeadController extends Controller
{
    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), SiteLead::STATUSES, true) ? (string) $request->query('status') : 'new';

        return Inertia::render('admin/website/requests', [
            'status' => $status,
            'counts' => collect(SiteLead::STATUSES)->mapWithKeys(static fn (string $s): array => [$s => SiteLead::query()->where('status', $s)->count()])->all(),
            'requests' => SiteLead::query()->with('handler:id,name')->where('status', $status)->latest()->limit(200)->get()
                ->map(static fn (SiteLead $lead): array => [
                    'id' => $lead->id, 'topic' => $lead->topic, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone,
                    'organisation' => $lead->organisation, 'audience' => $lead->audience, 'message' => $lead->message, 'locale' => $lead->locale,
                    'status' => $lead->status, 'note' => $lead->note, 'handler' => $lead->handler?->name, 'created_at' => $lead->created_at->toIso8601String(),
                ])->values()->all(),
        ]);
    }

    public function update(SiteLeadRequest $request, SiteLead $lead, AuditLogger $audit, #[CurrentUser] User $actor): RedirectResponse
    {
        $before = $lead->status;
        $note = $request->input('note');
        $lead->update(['status' => $request->string('status')->toString(), 'note' => is_string($note) && trim($note) !== '' ? trim($note) : null, 'handled_by' => $actor->id]);
        $audit->record('site.lead_updated', 'site_lead', (string) $lead->id, ['before' => $before, 'after' => $lead->status], $actor);

        return back();
    }
}
