<?php

namespace App\Livewire\Admin;

use App\Enums\UnitType;
use App\Models\Mang\ReadOnlyMangModel;
use App\Models\Unit;
use App\Services\MangDirectory;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * إدارة شجرة الجهات (مو2): الهيكل الرسمي يأتي من mang، وهنا تُرتَّب التبعية وتُضاف المستويات
 * غير الموجودة في mang (مكتب الوكيل مثلًا) وتُعطَّل الجهات دون فقدان أرشيفها.
 */
#[Title('شجرة الجهات')]
class Units extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'unit')]
    public ?int $unitId = null;

    public bool $creating = false;

    public string $name = '';

    public string $name_en = '';

    public string $code = '';

    public string $type = 'administration';

    public ?int $parent_id = null;

    public string $head_title = '';

    public bool $can_broadcast_all = false;

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('units.manage');
        if ($this->unitId) {
            $this->select($this->unitId);
        }
    }

    #[Computed]
    public function units()
    {
        return Unit::query()->with('activeAssignment.user')
            ->when(trim($this->search), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->orderBy('path')->get();
    }

    #[Computed]
    public function unit(): ?Unit
    {
        return $this->unitId ? Unit::withCount(['children', 'sentLetters', 'receivedLetters'])->find($this->unitId) : null;
    }

    /** الآباء المسموحون: كل الجهات عدا الجهة نفسها وفروعها (منعًا للحلقة). */
    #[Computed]
    public function parentOptions()
    {
        $self = $this->unit;

        return Unit::orderBy('path')->get(['id', 'name', 'depth', 'path'])
            ->reject(fn ($u) => $self && ! $this->creating && str_starts_with($u->path, $self->path));
    }

    public function select(int $id): void
    {
        $u = Unit::findOrFail($id);
        $this->unitId = $u->id;
        $this->creating = false;
        $this->fill([
            'name' => $u->name, 'name_en' => (string) $u->name_en, 'code' => $u->code, 'type' => $u->type->value,
            'parent_id' => $u->parent_id, 'head_title' => (string) $u->head_title,
            'can_broadcast_all' => $u->can_broadcast_all, 'is_active' => $u->is_active,
        ]);
        $this->resetErrorBag();
    }

    public function createChild(?int $parentId = null): void
    {
        $this->creating = true;
        $this->fill(['name' => '', 'name_en' => '', 'code' => '', 'type' => 'office', 'head_title' => '',
            'can_broadcast_all' => false, 'is_active' => true, 'parent_id' => $parentId ?? $this->unitId]);
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->authorize('units.manage');
        $editing = $this->creating ? null : $this->unit;

        $this->validate([
            'name' => 'required|string|max:200',
            'name_en' => 'nullable|string|max:200',
            'code' => ['required', 'string', 'max:30', Rule::unique('units', 'code')->ignore($editing?->id)],
            'type' => ['required', Rule::enum(UnitType::class)],
            'parent_id' => [$editing && $editing->parent_id === null ? 'nullable' : 'required', 'nullable', 'integer', 'exists:units,id'],
            'head_title' => 'nullable|string|max:100',
        ], [], ['name' => 'اسم الجهة', 'code' => 'الرمز', 'parent_id' => 'الجهة الأم', 'head_title' => 'صفة الرئيس']);

        $data = [
            'name_en' => $this->name_en ?: null, 'code' => trim($this->code), 'type' => $this->type,
            'head_title' => $this->head_title ?: Unit::defaultHeadTitle(UnitType::from($this->type)),
            'can_broadcast_all' => $this->can_broadcast_all, 'is_active' => $this->is_active,
        ];

        if ($editing) {
            // اسم الجهة المرتبطة بـ mang يأتي من mang
            if (! $editing->isLinkedToMang()) {
                $data['name'] = $this->name;
            }
            if ($this->parent_id !== $editing->parent_id && $editing->parent_id !== null) {
                $data['parent_id'] = $this->parent_id;
                $data['parent_locked'] = true; // لا يعيدها الاستيراد التالي
            }
            $editing->update($data);
            $msg = 'تم حفظ «'.$editing->name.'».';
        } else {
            $u = Unit::create($data + ['name' => $this->name, 'parent_id' => $this->parent_id, 'parent_locked' => true]);
            $this->unitId = $u->id;
            $this->creating = false;
            $msg = 'تمت إضافة «'.$u->name.'».';
        }

        unset($this->units, $this->unit, $this->parentOptions);
        session()->flash('status', $msg);
    }

    public function importFromMang(MangDirectory $mang): void
    {
        $this->authorize('units.manage');
        if (! ReadOnlyMangModel::available()) {
            $this->addError('import', 'تعذّر الاتصال بقاعدة الموظفين mang.');

            return;
        }
        $s = $mang->importUnits();
        unset($this->units);
        session()->flash('status', "الاستيراد من mang: {$s['created']} جديدة، {$s['updated']} محدّثة.");
    }

    public function render()
    {
        return view('livewire.admin.units');
    }
}
