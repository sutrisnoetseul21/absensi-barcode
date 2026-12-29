<?php

namespace App\Livewire\PortalWeb;

use App\Filament\Components\IconPickerField;
use App\Models\WebAplikasi;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

class MenuAplikasi extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public ?int $editingId = null;
    public ?int $deletingId = null;

    public string $name = '';
    public string $url = '';
    public string $icon = 'fas fa-th-large';
    public string $icon_color = 'text-blue-500';
    public bool $is_active = true;
    public int $order = 0;

    protected function rules(): array
    {
        return [
            'name'       => 'required|string|max:255',
            'url'        => 'required|url|max:500',
            'icon'       => 'nullable|string|max:100',
            'icon_color' => 'required|string|max:100',
            'is_active'  => 'boolean',
            'order'      => 'integer|min:0',
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->order = (WebAplikasi::max('order') ?? 0) + 1;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $item = WebAplikasi::findOrFail($id);
        $this->editingId = $item->id;
        $this->name      = $item->name;
        $this->url       = $item->url;
        $this->icon      = $item->icon ?: 'fas fa-th-large';
        if (!str_starts_with($this->icon, 'fa')) {
            $this->icon = 'fas fa-' . $this->icon;
        }
        $this->icon_color = $item->icon_color ?: 'text-blue-500';
        $this->is_active  = (bool) $item->is_active;
        $this->order      = (int) ($item->order ?? 0);
        $this->showModal  = true;
    }

    public function toggleActive(int $id): void
    {
        $item = WebAplikasi::findOrFail($id);
        $item->update(['is_active' => !$item->is_active]);
        session()->flash('success', 'Status ' . $item->name . ' berhasil diperbarui.');
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'name'       => $this->name,
            'url'        => $this->url,
            'icon'       => $this->icon ?: 'fas fa-th-large',
            'icon_color' => $this->icon_color,
            'is_active'  => $this->is_active,
            'order'      => $this->order,
        ];

        if ($this->editingId) {
            WebAplikasi::findOrFail($this->editingId)->update($data);
        } else {
            WebAplikasi::create($data);
        }

        $this->showModal = false;
        $this->resetForm();
        session()->flash('success', 'Menu Aplikasi berhasil disimpan.');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            WebAplikasi::findOrFail($this->deletingId)->delete();
            session()->flash('success', 'Menu Aplikasi berhasil dihapus.');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId  = null;
        $this->name       = '';
        $this->url        = '';
        $this->icon       = 'fas fa-th-large';
        $this->icon_color = 'text-blue-500';
        $this->is_active  = true;
        $this->order      = 0;
    }

    #[Layout('components.layouts.portal')]
    public function render()
    {
        $aplikasis = WebAplikasi::when($this->search, function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('url', 'like', '%' . $this->search . '%');
            })
            ->orderBy('order')
            ->orderBy('name')
            ->paginate(25);

        $availableIcons = IconPickerField::icons();

        $colorOptions = [
            'text-blue-500'   => '🔵 Biru',
            'text-green-500'  => '🟢 Hijau',
            'text-red-500'    => '🔴 Merah',
            'text-amber-500'  => '🟡 Kuning / Amber',
            'text-purple-500' => '🟣 Ungu',
            'text-pink-500'   => '🩷 Pink',
            'text-teal-500'   => '🩵 Teal',
            'text-orange-500' => '🟠 Oranye',
            'text-indigo-500' => '🌀 Indigo',
            'text-slate-600'  => '⬛ Abu-abu',
        ];

        return view('livewire.portal-web.menu-aplikasi', compact('aplikasis', 'availableIcons', 'colorOptions'))
            ->title('Menu Aplikasi — Portal Web');
    }
}
