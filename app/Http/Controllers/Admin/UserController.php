<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::withCount('orders')
            ->withSum(['orders as spent' => fn ($q) => $q->whereIn('status', ['paid', 'refund_requested'])], 'total_price')
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%");
            });
        }

        if (in_array($request->role, ['user', 'admin'], true)) {
            $query->where('role', $request->role);
        }

        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'blocked') {
            $query->where('is_active', false);
        }

        $users = $query->paginate(15)->withQueryString();

        $stats = [
            'total'   => User::count(),
            'admins'  => User::where('role', 'admin')->count(),
            'blocked' => User::where('is_active', false)->count(),
            'new'     => User::where('created_at', '>=', now()->subDays(30))->count(),
        ];

        return view('admin.users.index', compact('users', 'stats'));
    }

    public function show(User $user)
    {
        $orders = $user->orders()->with(['items.event', 'items.ticketType'])->latest()->paginate(10);

        $summary = [
            'orders'  => $user->orders()->count(),
            'tickets' => $user->tickets()->where('status', '!=', 'cancelled')->count(),
            'spent'   => $user->orders()->whereIn('status', ['paid', 'refund_requested'])->sum('total_price'),
        ];

        return view('admin.users.show', compact('user', 'orders', 'summary'));
    }

    /** Block or unblock an account. Blocked users cannot log in. */
    public function toggleActive(User $user)
    {
        if ($this->isSelf($user)) {
            return back()->with('error', 'You cannot block your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active
            ? "{$user->name} can log in again."
            : "{$user->name} has been blocked.");
    }

    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => 'required|in:user,admin']);

        if ($this->isSelf($user)) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $user->update(['role' => $data['role']]);

        return back()->with('success', "{$user->name} is now " . ($data['role'] === 'admin' ? 'an administrator.' : 'a customer.'));
    }

    public function destroy(User $user)
    {
        if ($this->isSelf($user)) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->orders()->exists()) {
            return back()->with('error', 'This user has bookings, so the account cannot be deleted. Block it instead.');
        }

        if ($user->role === 'admin' && \App\Models\Event::where('created_by', $user->id)->exists()) {
            return back()->with('error', 'This administrator created events, so the account cannot be deleted. Block it instead.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    private function isSelf(User $user): bool
    {
        return $user->id === auth('admin')->id();
    }
}
