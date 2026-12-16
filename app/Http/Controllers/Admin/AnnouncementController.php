<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Announcements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(Announcements $announcements): Response
    {
        return Inertia::render('Admin/Announcements', [
            'recipientCount' => $announcements->recipients()->count(),
        ]);
    }

    /**
     * Sending runs after the response, so a big member list doesn't keep the
     * admin waiting (or time the request out) while emails go out.
     */
    public function store(Request $request, Announcements $announcements): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
            'url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https://)#'],
        ], [
            'url.regex' => 'The link must be a page on this site (starting with /) or a full https:// address.',
        ]);

        $count = $announcements->recipients()->count();

        dispatch(fn () => $announcements->send($data['title'], $data['body'], $data['url'] ?? null))->afterResponse();

        return back()->with('success', "Announcement sent to {$count} ".($count === 1 ? 'member' : 'members').'.');
    }
}
