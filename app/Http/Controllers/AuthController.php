<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function form()
    {
        if (auth()->check()) {
            return redirect()->route('beranda');
        }

        return view('auth.login', ['demo' => self::demoAccounts()]);
    }

    /** Akun demo (@persona.test) untuk calon pengguna; kosong bila PERSONA_DEMO_LOGIN=false. */
    public static function demoAccounts()
    {
        if (! config('persona.demo_login')) {
            return collect();
        }
        $order = ['hr', 'owner', 'finance', 'hod', 'legal', 'admin', 'personel'];

        try {
            $users = User::with('employer:id,name,short_name,code')->where('is_active', true)->where('email', 'like', '%@'.config('persona.demo_domain'))
                ->get(['id', 'name', 'email', 'role', 'employer_id']);
        } catch (\Throwable $e) {
            return collect(); // basis data belum dimigrasi
        }

        // Akun tingkat grup dulu, lalu per PT; dalam kelompok diurutkan menurut peran.
        return $users->sortBy(fn ($u) => sprintf('%d-%06d-%02d', $u->employer_id ? 1 : 0, $u->employer_id ?? 0, array_search($u->role, $order)))->values();
    }

    /** Halaman depan untuk tamu; pengguna yang sudah masuk langsung ke beranda. */
    public function landing()
    {
        if (auth()->check()) {
            return app(DashboardController::class)->index();
        }

        return view('landing', ['demo' => self::demoAccounts()]);
    }

    public function login(Request $r)
    {
        $cred = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($cred + ['is_active' => true], $r->boolean('remember'))) {
            return back()->withInput()->with('err', 'Email atau kata sandi salah, atau akun nonaktif.');
        }
        $r->session()->regenerate();
        auth()->user()->update(['last_login_at' => now()]);
        Audit::log('masuk', auth()->user(), 'Masuk ke aplikasi');

        return redirect()->intended(auth()->user()->role === 'personel' ? route('saya') : route('beranda'));
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
