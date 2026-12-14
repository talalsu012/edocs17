<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">شجرة الجهات</h1>
            <p class="text-sm text-slate-500">الهيكل الرسمي من نظام الموارد البشرية (mang). رتّب التبعية وأضف المستويات غير الموجودة فيه؛ النقل اليدوي لا يلغيه الاستيراد التالي.</p>
        </div>
        <div class="flex gap-2">
            <button wire:click="importFromMang" wire:loading.attr="disabled" class="btn-secondary">⟳ تحديث من mang</button>
            <button wire:click="createChild(null)" class="btn-primary">+ جهة</button>
        </div>
    </div>
    @error('import') <p class="error mb-3">{{ $message }}</p> @enderror

    <div class="grid gap-5 lg:grid-cols-5">
        <div class="card overflow-hidden lg:col-span-3">
            <div class="border-b border-slate-100 p-3">
                <input type="search" wire:model.live.debounce.300ms="search" class="input" placeholder="ابحث بالاسم أو الرمز…">
            </div>
            <div class="max-h-[70vh] overflow-y-auto">
                @foreach ($this->units as $u)
                    <button wire:click="select({{ $u->id }})" wire:key="u-{{ $u->id }}"
                        @class(['flex w-full items-center justify-between gap-2 border-b border-slate-50 px-3 py-2 text-right text-sm hover:bg-slate-50',
                                'bg-brand-50' => $unitId === $u->id && ! $creating, 'opacity-50' => ! $u->is_active])>
                        <span class="min-w-0" style="padding-right: {{ trim($search) ? 0 : $u->depth * 16 }}px">
                            <span class="font-medium">{{ $u->name }}</span>
                            <span class="mr-1 text-xs text-slate-400">{{ $u->type->label() }}</span>
                            @if ($u->can_broadcast_all) <span class="badge bg-amber-100 text-amber-800">📢 تعميم عام</span> @endif
                            @if ($u->isLinkedToMang()) <span class="badge bg-sky-50 text-sky-700">mang</span> @endif
                            @unless ($u->is_active) <span class="badge bg-slate-200 text-slate-600">معطلة</span> @endunless
                        </span>
                        <span class="shrink-0 text-xs text-slate-400">{{ $u->activeAssignment?->user->name ?? '—' }} · {{ $u->code }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-2">
            @if ($creating || $this->unit)
                <form wire:submit="save" class="card sticky top-4 space-y-4 p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold">{{ $creating ? 'جهة جديدة' : 'تعديل الجهة' }}</h2>
                        @if (! $creating)
                            <button type="button" wire:click="createChild({{ $unitId }})" class="text-xs text-brand-700 hover:underline">+ جهة تابعة</button>
                        @endif
                    </div>

                    @php($linked = ! $creating && $this->unit?->isLinkedToMang())
                    <div>
                        <label class="label">اسم الجهة *</label>
                        <input type="text" wire:model="name" class="input" @disabled($linked)>
                        @if ($linked) <p class="mt-1 text-xs text-sky-700">الاسم من نظام الموارد البشرية (mang) ويُعدَّل هناك.</p> @endif
                        @error('name') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">الاسم بالإنجليزية (للترويسة)</label>
                        <input type="text" wire:model="name_en" class="input" dir="ltr">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">الرمز (في الترقيم) *</label>
                            <input type="text" wire:model="code" class="input">
                            @error('code') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label">النوع</label>
                            <select wire:model="type" class="input">
                                @foreach (\App\Enums\UnitType::cases() as $t)
                                    <option value="{{ $t->value }}">{{ $t->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @if ($creating || $this->unit?->parent_id)
                        <div>
                            <label class="label">تتبع لـ *</label>
                            <select wire:model="parent_id" class="input">
                                @foreach ($this->parentOptions as $p)
                                    <option value="{{ $p->id }}">{{ str_repeat('— ', $p->depth) }}{{ $p->name }}</option>
                                @endforeach
                            </select>
                            @error('parent_id') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label class="label">صفة رئيس الجهة</label>
                        <input type="text" wire:model="head_title" class="input" placeholder="العميد، المدير، رئيس القسم…">
                    </div>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" wire:model="can_broadcast_all" class="mt-1 rounded border-slate-300">
                        <span>مخوّلة بالتعميم على كل الجامعة <span class="block text-xs text-slate-500">كل جهة تعمّم على فرعها؛ هذا الخيار يوسّع النطاق للجامعة كلها.</span></span>
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300"> نشطة
                    </label>

                    @if (! $creating && $this->unit)
                        <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                            {{ $this->unit->children_count }} جهة تابعة · {{ $this->unit->sent_letters_count }} صادر · {{ $this->unit->received_letters_count }} وارد
                            @if ($this->unit->parent_locked) · <span class="text-amber-700">تبعية مثبّتة يدويًا</span> @endif
                            <div class="mt-1">التعطيل يخفيها من قوائم المستلمين ويحتفظ بأرشيفها كاملًا.</div>
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary flex-1">حفظ</button>
                        @if ($creating) <button type="button" wire:click="$set('creating', false)" class="btn-secondary">إلغاء</button> @endif
                    </div>
                </form>
            @else
                <div class="card px-6 py-16 text-center text-slate-500">اختر جهة لتعديلها أو نقلها، أو أضف جهة جديدة.</div>
            @endif
        </div>
    </div>
</div>
