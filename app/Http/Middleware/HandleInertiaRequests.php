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
            'auth' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return null;
                }

                return [
                    'user'    => $user->only(['id', 'name', 'email', 'role', 'department_id', 'status']),
                    'role'    => $user->role,
                    'isAdmin' => $user->role === 'admin',
                ];
            },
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
                    'user' => Document::where(function ($q) use ($user) {
                        $q->where(fn ($sub) => $sub->where('created_by', $user->id)
                            ->whereIn('status', [DocumentStatus::DRAFT, DocumentStatus::REJECTED]))
                          ->orWhereHas('distributions', fn ($d) => $d->where('user_id', $user->id)->where('is_read', false));
                    })->count(),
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
            'unreadNotificationsCount' => fn () => $request->user()
                ? $request->user()->unreadNotifications()->count()
                : 0,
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
