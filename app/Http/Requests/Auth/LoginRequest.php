<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Cantidad máxima de intentos fallidos antes de bloquear el acceso.
     */
    private const MAX_INTENTOS = 5;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepara los datos ANTES de la validación.
     * Convierte el correo a minúsculas de forma transparente.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => strtolower(trim((string) $this->email)),
            ]);
        }
    }

    /**
     * Reglas de validación sin restricciones absurdas de mayúsculas.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Intenta autenticar las credenciales.
     *
     * Antes de comprobarlas verifica el límite de intentos por correo e IP;
     * cada fallo suma al contador y un acceso exitoso lo reinicia.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if ($user !== null && $user->estado !== 'ACTIVA') {
            Auth::logout();
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'Esta cuenta está deshabilitada.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Bloquea el intento cuando se superaron los intentos permitidos.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_INTENTOS)) {
            return;
        }

        event(new Lockout($this));

        $segundos = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $segundos,
                'minutes' => (int) ceil($segundos / 60),
            ]),
        ]);
    }

    /**
     * Obtiene la clave de limitación para la solicitud.
     */
    public function throttleKey(): string
    {
        return strtolower((string) $this->input('email', '')).'|'.$this->ip();
    }
}
