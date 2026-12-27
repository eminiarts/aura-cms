<?php

namespace Aura\Base\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\LoginRateLimiter;

class LoginRequest extends FormRequest
{
    /**
     * Attempt to authenticate the request's credentials.
     *
     * @return void
     *
     * @throws ValidationException
     */
    public function authenticate()
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            app(LoginRateLimiter::class)->increment($this);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        app(LoginRateLimiter::class)->clear($this);
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @return void
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited()
    {
        $limiter = app(LoginRateLimiter::class);

        if (! $limiter->tooManyAttempts($this)) {
            return;
        }

        event(new Lockout($this));

        $seconds = $limiter->availableIn($this);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Normalize the username before Fortify validates the credentials.
     */
    public function normalizeEmail(): void
    {
        $this->merge([
            'email' => app(config('aura.resources.user'))::resolveAuthEmail($this->input('email')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
