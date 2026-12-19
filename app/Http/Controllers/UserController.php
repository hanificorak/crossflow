<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * There is a single administrator (created on install); everyone added here is staff.
 * Everyone can list, add and (with the delete password) delete users; only the
 * administrator can edit them, password resets included.
 * A deleted user stays in the database, so logs and entries keep their name.
 */
class UserController extends Controller
{
    /** The administrator account is not listed; only staff are. */
    public function index()
    {
        return view('users.index', ['users' => User::where('role', Role::Staff)->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('users.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(fn () => User::create($data + ['role' => Role::Staff]));

        return redirect()->route('users.index')->with('success', __('User added.'));
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        if ($user->isAdmin() && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_active' => __('The administrator account cannot be deactivated.')]);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        DB::transaction(fn () => $user->update($data));

        return redirect()->route('users.index')->with('success', __('User updated.'));
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);

        if ($user->is($request->user())) {
            return back()->with('error', __('You cannot delete your own account.'));
        }

        DB::transaction(function () use ($user) {
            $user->delete();

            // Emails are unique; free the address so it can be used again (the log keeps the original).
            $user->email = Str::limit("deleted-{$user->id}:{$user->email}", 255, '');
            $user->saveQuietly();
        });

        return redirect()->route('users.index')->with('success', __('User deleted.'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => Str::lower($request->string('email')->trim()->value())]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'is_active' => ['required', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
    }
}
