@php
    use App\Support\Dates;
    use App\Support\LetterBody;
    use App\Enums\RecipientRole;
    $S = fn ($k) => \App\Models\Setting::get($k);
    $to = $letter->recipients->where('role', RecipientRole::To)->values();
    $cc = $letter->recipients->where('role', RecipientRole::Cc)->values();
    $name = fn ($r) => $r->unit?->name ?? $r->user?->name;
    // «السيد / عميد — كلية الهندسة»؛ رأس الجامعة تكفيه صفته
    $addressee = function ($r) use ($name) {
        $u = $r->unit;
        if (! $u) return $name($r);
        if (! $u->head_title || str_contains($u->name, $u->head_title)) return $u->name;
        return $u->parent_id ? $u->head_title.' — '.$u->name : $u->head_title;
    };
    $logoPath = $S('logo_path');
    $logo = $logoPath && file_exists(public_path($logoPath)) ? asset($logoPath) : null;
    $issuer = $letter->senderUnit ?? $letter->originUnit;
    $signer = $letter->sender_unit_id ? ($letter->approver ?? $letter->sender) : $letter->sender;
    $signerTitle = $letter->sender_unit_id
        ? ($letter->senderUnit->head_title ?: $letter->senderUnit->name)
        : ($signer?->displayJobTitle() ?: 'مقدم الطلب');
    $footer = array_filter([$S('letterhead_address'), $S('letterhead_phone') ? 'هاتف: '.$S('letterhead_phone') : null, $S('letterhead_email'), $S('letterhead_website')]);
    $body = (string) $letter->body;
    $hasGreeting = str_contains($body, 'السلام عليكم');
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $letter->outgoing_no }} — {{ $letter->subject }}</title>
    @vite(['resources/css/app.css', 'resources/js/print.js'])
    <style>
        @page { size: A4; margin: 12mm 16mm; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sheet { width: 210mm; min-height: 297mm; padding: 12mm 16mm; margin: 0 auto; background: #fff; position: relative; display: flex; flex-direction: column; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { width: auto; min-height: auto; padding: 0; margin: 0; box-shadow: none; } }
        .watermark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 120px; font-weight: 800; color: rgba(220, 38, 38, .12); transform: rotate(-25deg); pointer-events: none; }
        .letter-body p { margin: 0 0 .6em; text-align: justify; }
        .letter-table { width: 100%; border-collapse: collapse; margin: .5em 0 1em; font-size: 14px; }
        .letter-table th, .letter-table td { border: 1px solid #334155; padding: 3px 8px; text-align: right; }
        .letter-table th { background: #f1f5f9; font-weight: 700; }
    </style>
</head>
<body class="bg-slate-200 font-sans text-slate-900">
    <div class="no-print sticky top-0 z-10 flex items-center justify-between bg-slate-800 px-6 py-3 text-sm text-white">
        <span>معاينة الطباعة — اختر «حفظ كـ PDF» من نافذة الطباعة لحفظ الملف.</span>
        <button onclick="window.print()" class="rounded-md bg-white px-4 py-1.5 font-medium text-slate-800">🖨 طباعة</button>
    </div>

    <div class="sheet my-6 shadow-lg print:my-0">
        @if ($letter->status === \App\Enums\LetterStatus::Cancelled)
            <div class="watermark">ملغى</div>
        @endif

        {{-- الترويسة: عربي يمينًا، الشعار وسطًا، إنجليزي يسارًا --}}
        <header class="pb-2">
            @if ($S('show_basmala'))
                <div class="mb-1 text-center text-[13px]">بسم الله الرحمن الرحيم</div>
            @endif
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-4">
                <div class="text-right leading-7">
                    @if ($S('letterhead_country_ar')) <div class="text-[17px] font-bold">{{ $S('letterhead_country_ar') }}</div> @endif
                    <div class="text-[19px] font-bold text-brand-700">{{ $S('university_name_ar') }}</div>
                    <div class="text-[16px] font-bold">{{ $issuer?->name }}</div>
                </div>
                <div class="text-center">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="شعار {{ $S('university_name_ar') }}" class="mx-auto h-24">
                    @else
                        <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full border-2 border-brand-700 text-xs text-brand-700">شعار الجامعة</div>
                    @endif
                </div>
                <div class="text-left leading-7" dir="ltr">
                    @if ($S('letterhead_country_en')) <div class="text-[15px] font-bold">{{ $S('letterhead_country_en') }}</div> @endif
                    <div class="text-[17px] font-bold text-brand-700">{{ $S('university_name_en') }}</div>
                    @if ($issuer?->name_en) <div class="text-[14px] font-bold">{{ $issuer->name_en }}</div> @endif
                </div>
            </div>
        </header>

        {{-- التاريخ يمينًا والرقم يسارًا --}}
        <div class="mt-2 flex items-start justify-between border-t border-slate-400 pt-2 text-[14px]">
            <div>
                التاريخ: {{ Dates::gregorian($letter->sent_at) }}م
                @if ($S('show_hijri') && ($h = Dates::hijri($letter->sent_at))) <span class="text-slate-600">— الموافق {{ $h }}</span> @endif
            </div>
            <div>الرقم: <span dir="rtl" style="unicode-bidi:isolate">{{ $letter->outgoing_no }}</span></div>
        </div>

        <main class="flex-1 pt-5 text-[15px] leading-8">
            <div class="mb-2 flex gap-2">
                @if ($letter->is_confidential) <span class="rounded border border-red-600 px-2 text-sm font-bold text-red-700">سري</span> @endif
                @if ($letter->priority !== \App\Enums\Priority::Normal) <span class="rounded border border-amber-600 px-2 text-sm font-bold text-amber-700">{{ $letter->priority->label() }}</span> @endif
            </div>

            {{-- المخاطب --}}
            @if ($letter->isBroadcast())
                <div class="mb-3 text-center text-lg font-bold underline underline-offset-8">تعميم</div>
            @elseif ($to->count() === 1)
                <div class="font-bold">السيد / {{ $addressee($to->first()) }}</div>
                <div class="mb-3 pr-40 font-bold">المحترم</div>
            @elseif ($to->count() > 1)
                <div class="font-bold">السادة /</div>
                <ul class="list-inside list-disc pr-4 font-bold">
                    @foreach ($to as $r) <li>{{ $addressee($r) }}</li> @endforeach
                </ul>
                <div class="mb-3 pr-40 font-bold">المحترمون</div>
            @endif

            @unless ($letter->isBroadcast() || $hasGreeting || ! $S('letter_greeting'))
                <div class="mb-3 text-center">{{ $S('letter_greeting') }}</div>
            @endunless

            <div class="mb-3 text-center font-bold underline underline-offset-4">الموضوع: {{ $letter->subject }}</div>

            @if ($letter->parent)
                <p class="mb-2">بالإشارة إلى الخطاب رقم ( <span dir="rtl" style="unicode-bidi:isolate">{{ $letter->parent->outgoing_no }}</span> ) بتاريخ {{ Dates::gregorian($letter->parent->sent_at) }}م،</p>
            @endif

            <div class="letter-body">{{ LetterBody::render($body) }}</div>

            @if ($S('letter_closing') && ! str_contains($body, 'فائق'))
                <div class="mt-6 text-center font-bold">{{ $S('letter_closing') }}</div>
            @endif

            {{-- التوقيع والختم --}}
            <div class="mt-10 flex items-end justify-between gap-6">
                <div class="h-24 w-24 shrink-0"></div>
                <div class="w-72 text-center">
                    <div class="font-bold">{{ $signer?->displayName() }}</div>
                    <div class="font-bold">{{ $signerTitle }}</div>
                    @if ($letter->is_acting) <div class="text-sm font-semibold">(بالإنابة)</div> @endif
                    <div class="mt-10 grid grid-cols-2 gap-4 text-xs text-slate-500">
                        <div class="border-t border-dashed border-slate-400 pt-1">التوقيع</div>
                        <div class="border-t border-dashed border-slate-400 pt-1">الختم</div>
                    </div>
                </div>
            </div>

            @if ($cc->isNotEmpty())
                <div class="mt-8 text-[14px]">
                    <div class="font-bold">صورة إلى:</div>
                    <ul class="pr-4">
                        @foreach ($cc as $r) <li>- السيد / {{ $addressee($r) }}.</li> @endforeach
                    </ul>
                </div>
            @endif

            @if ($letter->attachments->isNotEmpty())
                <div class="mt-3 text-sm">المرفقات: {{ $letter->attachments->count() }} ({{ $letter->attachments->pluck('file_name')->join('، ') }})</div>
            @endif
        </main>

        {{-- التذييل: رمز التحقق --}}
        <footer class="mt-8 flex items-end justify-between border-t border-slate-300 pt-3 text-xs text-slate-500">
            <div class="leading-5">
                @if ($footer) <div class="font-medium text-slate-600">{{ implode(' · ', $footer) }}</div> @endif
                <div>صدر إلكترونيًا من {{ $S('system_name') }} — {{ $S('university_name_ar') }}</div>
                <div>للتحقق من صحة هذا الخطاب امسح الرمز، أو افتح الرابط:</div>
                <div class="font-mono" dir="ltr">{{ $letter->verificationUrl() }}</div>
            </div>
            <div class="h-24 w-24 shrink-0" data-qr="{{ $letter->verificationUrl() }}" @if ($autoprint) data-autoprint @endif></div>
        </footer>
    </div>
</body>
</html>
