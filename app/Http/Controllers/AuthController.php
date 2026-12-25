<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\TwoFactorTrustedDevice;
use App\Models\User;
use App\Support\TwoFactorAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController
{
    public const GENDERS = [
        'Homem',
        'Mulher',
        'Homem trans',
        'Mulher trans',
        'Não binário',
    ];

    public const SEXUAL_ORIENTATIONS = [
        'Hétero',
        'Gay',
        'Lésbica',
        'Bissexual (homem)',
        'Bissexual (mulher)',
        'Assexual',
        'Outros',
        'Prefiro não responder',
    ];

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials =$request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'Informe sua senha.',
        ]);

        $remember =$request->boolean('remember');

        if (! Auth::validate($credentials)) {
            return back()
                ->withErrors(['email' => 'E-mail ou senha incorretos.'])
                ->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::getProvider()->retrieveByCredentials($credentials);

        if ($user && $user->hasTwoFactorEnabled() && ! TwoFactorTrustedDevice::hasValidTrust($request, $user)) {$request->session()->put('2fa:user_id', $user->id);$request->session()->put('2fa:remember', $remember);$request->session()->put('2fa:intended', redirect()->intended(route('home'))->getTargetUrl());

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $remember);$request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('2fa:user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verifyTwoFactorChallenge(Request $request): RedirectResponse
    {
        $userId =$request->session()->get('2fa:user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        $twoFaKey = '2fa:' . $userId . '|' . $request->ip();
        $twoFaUserKey = '2fa_user:' . $userId;
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($twoFaKey, 5) || \Illuminate\Support\Facades\RateLimiter::tooManyAttempts($twoFaUserKey, 10)) {
            $minutes = (int) ceil(\Illuminate\Support\Facades\RateLimiter::availableIn($twoFaKey) / 60);
            return back()->withErrors(['code' => "Muitas tentativas inválidas. Aguarde {$minutes} minuto(s) e tente novamente."]);
        }

        $request->validate([
            'code' => ['required', 'string', 'max:25'],
        ], [
            'code.required' => 'Informe o código de verificação.',
        ]);

        /** @var User|null $user */
        $user = User::find($userId);
        if (! $user || ! $user->hasTwoFactorEnabled()) {\Illuminate\Support\Facades\RateLimiter::clear($twoFaKey);
        \Illuminate\Support\Facades\RateLimiter::clear($twoFaUserKey);
        $request->session()->forget(['2fa:user_id', '2fa:remember', '2fa:intended']);
            return redirect()->route('login');
        }

        $inputCode = trim((string) $request->input('code'));$secret = $user->getDecryptedTwoFactorSecret();$valid = false;

        if ($secret && TwoFactorAuth::verifyCode($secret, $inputCode)) {
            $totpReplayKey = "2fa_totp_used:" . $user->id . ":" . hash("sha256", $secret . "|" . preg_replace("/\s+/", "", $inputCode));
            if (! \Illuminate\Support\Facades\Cache::add($totpReplayKey, true, now()->addSeconds(90))) {
                \Illuminate\Support\Facades\RateLimiter::hit($twoFaKey, 900);
                \Illuminate\Support\Facades\RateLimiter::hit($twoFaUserKey, 900);
                return back()->withErrors(["code" => "Este código 2FA já foi utilizado. Aguarde o próximo código."]);
            }
            $valid = true;
        } else {
            $normalizedRecovery = strtoupper(preg_replace('/\s+/', '', $inputCode));
            $recoveryCodes = $user->getDecryptedRecoveryCodes();
            $matchedIndex = null;

            foreach ($recoveryCodes as $idx => $storedCode) {
                $isHashed = is_string($storedCode) && password_get_info($storedCode)['algo'] !== null;
                if ($isHashed ? \Illuminate\Support\Facades\Hash::check($normalizedRecovery, $storedCode) : hash_equals((string) $storedCode, $normalizedRecovery)) {
                    $matchedIndex = $idx;
                    break;
                }
            }

            if ($matchedIndex !== null) {
                unset($recoveryCodes[$matchedIndex]);
                $remaining = array_values($recoveryCodes);
                $user->forceFill([
                    'two_factor_recovery_codes' => Crypt::encryptString(json_encode($remaining)),
                ])->save();
                $valid = true;

                ActivityLog::record(
                    'system',
                    'Utilizou um código de recuperação 2FA',
                    $user,
                    [],
                    $user->id
                );
            }
        }

        if (! $valid) {
            \Illuminate\Support\Facades\RateLimiter::hit($twoFaKey, 900);
            \Illuminate\Support\Facades\RateLimiter::hit($twoFaUserKey, 900);

            return back()->withErrors([
                'code' => 'Código inválido ou expirado. Tente novamente.',
            ]);
        }

        $remember = (bool) $request->session()->pull('2fa:remember', false);$intended = $request->session()->pull('2fa:intended', route('home'));$request->session()->forget('2fa:user_id');

        \Illuminate\Support\Facades\RateLimiter::clear($twoFaKey);
        \Illuminate\Support\Facades\RateLimiter::clear($twoFaUserKey);

        if ($request->boolean('trust_device')) {
            TwoFactorTrustedDevice::rememberDevice($request, $user);
        }

        Auth::login($user, $remember);$request->session()->regenerate();

        return redirect()->to($intended);
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'genders' => self::GENDERS,
            'orientations' => self::SEXUAL_ORIENTATIONS,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'cpf'   => (preg_replace('/\D/', '', (string) $request->input('cpf')) ?: null),
            'phone' => (trim((string) $request->input('phone')) ?: null),
        ]);

        $isBrazil = $request->input('country') === 'Brasil';

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'min:8', 'max:30'],
            'cpf' => [
                'nullable',
                'digits:11',
                'unique:users,cpf',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value && ! self::isValidCpf((string) $value)) {
                        $fail('O CPF informado não é válido.');
                    }
                },
            ],
            'country' => ['nullable', 'string', 'max:100'],
            'state' => [$isBrazil ? 'required' : 'nullable', 'string', 'max:100'],
            'city' => [$isBrazil ? 'required' : 'nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(self::GENDERS)],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()->uncompromised()],
            'accept_terms' => ['accepted'],
        ], [
            'first_name.required' => 'Informe seu nome.',
            'last_name.required' => 'Informe seu sobrenome.',
            'birth_date.required' => 'Informe sua data de nascimento.',
            'birth_date.before' => 'A data de nascimento deve ser anterior a hoje.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'cpf.digits' => 'O CPF deve conter 11 números.',
            'cpf.unique' => 'Este CPF já está cadastrado.',
            'state.required' => 'Selecione o seu estado.',
            'city.required' => 'Selecione a sua cidade.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'password.min' => 'A senha deve ter no mínimo 10 caracteres, com letras e números.',
            'accept_terms.accepted' => 'Você precisa aceitar a Política de Privacidade para concluir o cadastro.',
        ]);

        if (! $isBrazil) {
            $data['state'] = null;
            $data['city'] = null;
        }

        $user = new User([
            'name' => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'birth_date' => $data['birth_date'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'cpf' => $data['cpf'] ?? null,
            'country' => $data['country'] ?? null,
            'state' => $data['state'] ?? null,
            'city' => $data['city'] ?? null,
            'address' => $data['address'] ?? null,
            'gender' => $data['gender'] ?? null,
            'sexual_orientation' => null,
        ]);
        $user->is_admin = false;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        try { event(new \Illuminate\Auth\Events\Registered($user)); } catch (\Throwable) {}

        return redirect()->route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();$request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public static function isValidCpf(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/',$cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {$sum = 0;
            for ($c = 0; $c <$t; $c++) {$sum += (int) $cpf[$c] * (($t + 1) -$c);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !==$digit) {
                return false;
            }
        }

        return true;
    }
}