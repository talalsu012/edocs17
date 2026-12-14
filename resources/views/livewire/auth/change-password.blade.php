<div class="flex min-h-screen items-center justify-center px-4">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center">
            @if ($logoUrl = \App\Models\Setting::logoUrl())
                <img src="{{ $logoUrl }}" alt="شعار {{ \App\Models\Setting::get('university_name_ar') }}" class="mx-auto mb-3 h-28">
            @endif
            <h1 class="text-xl font-bold text-slate-800">تغيير كلمة المرور</h1>
            <p class="text-sm text-slate-500">{{ auth()->user()->name }}</p>
        </div>

        <form wire:submit="save" class="card space-y-4 p-6">
            @if ($forced)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                    كلمة مرورك الحالية مبدئية. اختر كلمة مرور خاصة بك للمتابعة.
                </div>
            @endif
            <div>
                <label class="label" for="current">كلمة المرور الحالية</label>
                <input id="current" type="password" wire:model="current" class="input" dir="ltr" autofocus autocomplete="current-password">
                @error('current') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="password">كلمة المرور الجديدة</label>
                <input id="password" type="password" wire:model="password" class="input" dir="ltr" autocomplete="new-password">
                <p class="mt-1 text-xs text-slate-500">8 أحرف على الأقل، فيها حروف وأرقام.</p>
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" dir="ltr" autocomplete="new-password">
            </div>
            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove>حفظ كلمة المرور</span>
                <span wire:loading>جارٍ الحفظ…</span>
            </button>
        </form>

        <div class="mt-4 flex items-center justify-center gap-4 text-sm text-slate-500">
            @unless ($forced)
                <a href="{{ route('mail.box', 'inbox') }}" class="hover:text-slate-800">رجوع</a>
            @endunless
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="hover:text-slate-800">تسجيل الخروج</button>
            </form>
        </div>
    </div>
</div>
