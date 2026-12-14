<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('تغيير كلمة المرور')]
class ChangePassword extends Component
{
    public string $current = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function save()
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $this->validate([
            'current' => 'required|string',
            'password' => ['required', 'string', 'max:72', 'confirmed', 'different:current', Password::min(8)->letters()->numbers()],
        ], [
            'password.min' => 'كلمة المرور الجديدة يجب ألا تقل عن 8 أحرف.',
            'password.max' => 'كلمة المرور الجديدة طويلة جدًا.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password.different' => 'اختر كلمة مرور مختلفة عن الحالية.',
            'password.letters' => 'يجب أن تحتوي كلمة المرور على حرف واحد على الأقل.',
            'password.numbers' => 'يجب أن تحتوي كلمة المرور على رقم واحد على الأقل.',
        ], ['current' => 'كلمة المرور الحالية', 'password' => 'كلمة المرور الجديدة']);

        $key = 'change-password|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'current' => 'محاولات كثيرة. حاول بعد '.RateLimiter::availableIn($key).' ثانية.',
            ]);
        }
        if (! Hash::check($this->current, $user->password)) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['current' => 'كلمة المرور الحالية غير صحيحة.']);
        }
        if ($user->employee_no && str_contains(mb_strtolower($this->password), mb_strtolower($user->employee_no))) {
            throw ValidationException::withMessages(['password' => 'لا تضع الرقم الوظيفي داخل كلمة المرور.']);
        }
        RateLimiter::clear($key);

        $user->changePassword($this->password, mustChange: false, keepSession: session()->getId());
        session()->regenerate();
        session()->flash('status', 'تم تغيير كلمة المرور.');

        return $this->redirectRoute('mail.box', ['box' => 'inbox']);
    }

    public function render()
    {
        return view('livewire.auth.change-password', ['forced' => (bool) auth()->user()->must_change_password]);
    }
}
