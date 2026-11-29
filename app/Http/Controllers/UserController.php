<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        return view('users.index', ['users' => User::query()->where('corridor_id', $request->user()->corridor_id)->with('role')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        return view('users.create', ['roles' => Role::query()->whereIn('slug', ['viewer', 'operator'])->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', Rule::exists('roles', 'id')->where(fn ($query) => $query->whereIn('slug', ['viewer', 'operator']))],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $data['email'] = mb_strtolower($data['email']);
        $data['password'] = Hash::make($data['password']);
        $data['corridor_id'] = $request->user()->corridor_id;
        $data['is_active'] = true;
        User::create($data);
        return redirect()->route('users.index')->with('status', 'Se creó el usuario en tu corredor.');
    }

    public function toggle(Request $request, int $id): RedirectResponse
    {
        $user = User::query()->where('corridor_id', $request->user()->corridor_id)->findOrFail($id);
        abort_if($user->id === $request->user()->id, 422, 'No puedes desactivar tu propia cuenta.');
        $wasActive = $user->is_active;
        $user->update(['is_active' => ! $wasActive]);
        if ($wasActive && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        return back()->with('status', 'Se actualizó el estado de la cuenta.');
    }
}
