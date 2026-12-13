<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ServiceKind;
use App\Http\Requests\UpdateAvatarRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Support\Avatar;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        return view('account.dashboard', [
            'counts' => [
                'infrastructure' => $user->services()->whereIn('kind', ServiceKind::infrastructure())->active()->count(),
                'domains' => $user->services()->kind(ServiceKind::Domain)->count(),
                'systems' => $user->services()->kind(ServiceKind::System)->count(),
                'projects' => $user->webdevRequests()->count(),
                'pending_orders' => $user->orders()->status(OrderStatus::Pending)->count(),
            ],
            'recentOrders' => $user->orders()->withCount('items')->latest()->limit(5)->get(),
            'expiring' => $user->services()->expiringWithin(30)->orderBy('expires_at')->limit(5)->get(),
        ]);
    }

    public function services(Request $request)
    {
        return view('account.services', [
            'services' => $request->user()->services()
                ->whereIn('kind', ServiceKind::infrastructure())
                ->with(['product.hostingPlan', 'product.vpsPlan', 'product.dedicatedServer', 'order'])
                ->latest()
                ->get(),
        ]);
    }

    public function domains(Request $request)
    {
        return view('account.domains', [
            'services' => $request->user()->services()
                ->kind(ServiceKind::Domain)
                ->with('order')
                ->latest()
                ->get(),
        ]);
    }

    public function systems(Request $request)
    {
        return view('account.systems', [
            'services' => $request->user()->services()
                ->kind(ServiceKind::System)
                ->with(['delivery.version', 'product.softwareSystem', 'order'])
                ->latest()
                ->get(),
        ]);
    }

    public function projects(Request $request)
    {
        return view('account.projects', [
            'projects' => $request->user()->webdevRequests()->with(['product', 'order'])->latest()->get(),
        ]);
    }

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $request->user()->fill($request->validated())->save();

        return back()->with('success', 'Datos actualizados.');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return back()->with('success', 'Contraseña actualizada.');
    }

    public function updateAvatar(UpdateAvatarRequest $request)
    {
        $user = $request->user();

        $path = Avatar::store($request->file('avatar'), $user);
        Avatar::delete($user->avatar_path);
        $user->update(['avatar_path' => $path]);

        return back()->with('success', 'Foto de perfil actualizada.');
    }

    public function removeAvatar(Request $request)
    {
        $user = $request->user();

        Avatar::delete($user->avatar_path);
        $user->update(['avatar_path' => null]);

        return back()->with('success', 'Foto de perfil eliminada.');
    }
}
