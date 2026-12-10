<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RoomType;
use App\Models\User;
use App\Services\Saas\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard.index');
        }

        return view('auth.login');
    }

    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard.index');
        }

        $freePlan = $this->subscriptionService->getFreePlan();
        $proPlan = $this->subscriptionService->getProPlan();

        return view('auth.register', compact('freePlan', 'proPlan'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'property_name' => ['required', 'string', 'max:150'],
            'property_city' => ['required', 'string', 'max:100'],
            'property_type' => ['required', 'in:kos,guesthouse,hybrid'],
            'property_address' => ['required', 'string', 'max:255'],
        ]);

        $owner = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['email'])),
                'phone' => trim($validated['phone']),
                'password' => Hash::make($validated['password']),
                'role' => Role::OWNER,
                'is_active' => true,
            ]);

            // Assign paket Free (maks. 5 kamar, 1 properti)
            $freePlan = $this->subscriptionService->getFreePlan();
            $this->subscriptionService->assignPlanToOwner(
                $user,
                $freePlan,
                null,
                'Registrasi mandiri akun Owner paket Free.'
            );

            // Buat properti pertama dengan status marketplace = draft (butuh izin Master Admin untuk tayang)
            $code = 'PROP-' . strtoupper(Str::random(6));
            $property = Property::create([
                'owner_id' => $user->id,
                'code' => $code,
                'name' => $validated['property_name'],
                'type' => $validated['property_type'],
                'address' => $validated['property_address'],
                'city' => $validated['property_city'],
                'phone' => $validated['phone'],
                'is_active' => true,
                'marketplace_status' => Property::MARKETPLACE_DRAFT,
            ]);

            $property->users()->attach($user->id, ['role' => 'owner']);

            // Buat tipe kamar default agar Owner langsung bisa menambah kamar
            RoomType::create([
                'property_id' => $property->id,
                'name' => 'Standard Room',
                'description' => 'Tipe kamar standar default. Anda dapat mengubah detail & harga kapan saja.',
                'base_price_monthly' => 1000000,
                'base_price_daily' => 120000,
                'base_price_yearly' => 11000000,
                'max_occupants' => 1,
                'size_m2' => 12,
                'facilities' => ['Kasur', 'Lemari', 'WiFi'],
                'photos' => [],
            ]);

            return $user;
        });

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()->route('dashboard.index')
            ->with('success', 'Pendaftaran berhasil! Anda memulai dengan Paket Free (maks. 5 kamar). Ajukan izin tayang Marketplace di menu Master Properti kapan saja.');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        // Dukungan login dengan email atau nomor HP
        $field = filter_var($credentials['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (Auth::attempt([$field => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $remember)) {
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user->isMasterAdmin()) {
                return redirect()->intended(route('dashboard.saas.index'))
                    ->with('success', 'Selamat datang di Panel Master Admin SaaS, ' . $user->name . '!');
            }

            if ($user->isTenant()) {
                return redirect()->intended(route('dashboard.index'))
                    ->with('info', 'Selamat datang! Anda masuk sebagai penyewa.');
            }

            return redirect()->intended(route('dashboard.index'))
                ->with('success', 'Selamat datang kembali, ' . $user->name . ' (' . $user->role->label() . ')');
        }

        return back()->withErrors([
            'email' => 'Email/No. HP atau kata sandi tidak cocok, atau akun dinonaktifkan.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
