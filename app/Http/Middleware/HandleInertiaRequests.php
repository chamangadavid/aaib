<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use App\Models\Contacts\Contact;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        

        return [
            ...parent::share($request),
            'auth' => [
                //'user' => $request->user(),
                'user' => $request->user() ? [
                ...$request->user()->toArray(),
                'roles' => $request->user()->getRoleNames() // Add this line
                ] : null,
                
                'permissions' => $request->user()
                ? $request->user()->getAllPermissions()->pluck('name')
                : [],
            ],

             // Unread contact messages count
            // Only users with manage contact us permission can see the count
            'unreadContacts' => fn () =>
                $request->user() && $request->user()->can('manage contact us')
                    ? Contact::where('is_read', false)->count()
                    : 0,
        ];
    }
}
