<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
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
                'email' => strtolower(trim($this->email)),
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
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Intenta autenticar las credenciales.
     *
     * Throttling deshabilitado en desarrollo (Fase 2): sin
     * ensureIsNotRateLimited() ni RateLimiter::hit/clear para
     * eliminar el error 429. La lógica de Auth::attempt() intacta.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if ($user !== null && $user->status !== 'ACTIVA') {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Esta cuenta está deshabilitada.',
            ]);
        }
    }

    /**
     * Sin efecto: conservado como no-op por compatibilidad.
     */
    public function ensureIsNotRateLimited(): void
    {
        return;
    }

    /**
     * Obtiene la clave de limitación para la solicitud.
     */
    public function throttleKey(): string
    {
        return strtolower((string) $this->input('email', '')).'|'.$this->ip();
    }
}
