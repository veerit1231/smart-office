<?php

namespace App\Http\Middleware;

use App\Constants\DocumentStatus;
use App\Models\Document;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'user' => fn () => $request->user(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
            'pendingCount' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return 0;
                }

                return match ($user->role) {
                    'user' => Document::where('created_by', $user->id)
                        ->whereIn('status', [DocumentStatus::DRAFT, DocumentStatus::REJECTED])
                        ->count(),
                    'clerk' => Document::whereIn('status', [
                        DocumentStatus::RECEIVED,
                        DocumentStatus::APPROVED,
                    ])->count(),
                    'director' => Document::where('status', DocumentStatus::WAITING_DIRECTOR)->count(),
                    'admin' => Document::whereIn('status', [
                        DocumentStatus::RECEIVED,
                        DocumentStatus::WAITING_DIRECTOR,
                    ])->count(),
                    default => 0,
                };
            },
            'notifications' => fn () => $request->user()
                ? $request->user()
                    ->notifications()
                    ->latest()
                    ->take(10)
                    ->get()
                    ->map(fn ($n) => [
                        'id'         => $n->id,
                        'title'      => $n->data['title'] ?? 'แจ้งเตือน',
                        'message'    => $n->data['message'] ?? '',
                        'data'       => $n->data,
                        'read_at'    => $n->read_at,
                        'created_at' => $n->created_at?->diffForHumans(),
                    ])
                : [],
        ]);
    }
}
