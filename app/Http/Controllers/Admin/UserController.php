<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** User management for admins (routes use the "manage-users" gate). */
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->withCount('pages')->orderBy('name')->paginate(25);

        return view('admin.users.index', ['users' => $users, 'roles' => Role::cases()]);
    }

    public function create(Request $request): View
    {
        return view('admin.users.create', [
            'roles' => Role::cases(),
            'name' => (string) $request->query('name', ''),
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Str::password(40), // unusable until the invite is accepted
        ]);
        $user->role = Role::from($data['role']);
        $user->save();

        $user->sendInvitation($request->user());

        return redirect()->route('admin.users.index')
            ->with('success', "Invite sent to {$user->email}.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
        ]);
        $role = Role::from($data['role']);

        if ($role !== Role::Admin && $user->isLastAdmin()) {
            return back()->with('error', "{$user->name} is the only admin. Make someone else an admin first.");
        }

        $user->role = $role;
        $user->save();

        return back()->with('success', "{$user->name} is now {$role->label()}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You can\'t delete your own account here. Use Settings to delete it.');
        }

        if ($user->isLastAdmin()) {
            return back()->with('error', "{$user->name} is the only admin and can't be deleted.");
        }

        // Keep their pages: hand them to the admin doing the deleting.
        $moved = DB::transaction(function () use ($request, $user) {
            $moved = Page::withTrashed()->where('user_id', $user->id)->update(['user_id' => $request->user()->id]);
            $user->delete();

            return $moved;
        });

        $note = $moved ? " Their {$moved} ".Str::plural('page', $moved).' are now yours.' : '';

        return redirect()->route('admin.users.index')->with('success', "Deleted {$user->name}.{$note}");
    }

    public function resendInvite(Request $request, User $user): RedirectResponse
    {
        if (! $user->hasPendingInvite()) {
            return back()->with('error', "{$user->name} has already accepted their invite.");
        }

        $user->sendInvitation($request->user());

        return back()->with('success', "Sent a new invite to {$user->email}.");
    }
}
