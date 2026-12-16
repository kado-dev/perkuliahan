<?php

use App\Models\Dosen;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Dosen')] class extends Component {
    use WithPagination;

    public string $cari = '';

    #[Locked]
    public ?int $editId = null;

    public string $nidn = '';
    public string $nama = '';
    public string $email = '';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function daftar()
    {
        return Dosen::query()
            ->withCount('mataKuliah')
            ->when($this->cari, fn ($q) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$this->cari}%")
                ->orWhere('nidn', 'like', "%{$this->cari}%")))
            ->orderBy('nama')
            ->paginate(10);
    }

    public function tambah(): void
    {
        $this->reset('editId', 'nidn', 'nama', 'email');
        $this->resetValidation();
        Flux::modal('form-dosen')->show();
    }

    public function edit(int $id): void
    {
        $dosen = Dosen::findOrFail($id);

        $this->resetValidation();
        $this->editId = $dosen->id;
        $this->nidn = $dosen->nidn;
        $this->nama = $dosen->nama;
        $this->email = $dosen->email ?? '';
        Flux::modal('form-dosen')->show();
    }

    public function simpan(): void
    {
        $data = $this->validate([
            'nidn' => ['required', 'digits_between:8,20', Rule::unique('dosen')->ignore($this->editId)],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('dosen')->ignore($this->editId)],
        ]);

        // Simpan string kosong sebagai NULL agar aturan unique tidak bentrok.
        $data['email'] = $data['email'] ?: null;

        Dosen::updateOrCreate(['id' => $this->editId], $data);

        Flux::modal('form-dosen')->close();
        Flux::toast(variant: 'success', text: 'Data dosen disimpan.');
    }

    public function hapus(int $id): void
    {
        $dosen = Dosen::findOrFail($id);

        if ($dosen->mataKuliah()->exists()) {
            Flux::toast(variant: 'danger', text: 'Dosen masih mengampu mata kuliah.');

            return;
        }

        $dosen->delete();
        Flux::toast(variant: 'success', text: 'Data dosen dihapus.');
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Dosen</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="tambah">Tambah Dosen</flux:button>
    </div>

    <flux:input wire:model.live.debounce.300ms="cari" icon="magnifying-glass" placeholder="Cari nama atau NIDN" />

    <flux:table :paginate="$this->daftar">
        <flux:table.columns>
            <flux:table.column>NIDN</flux:table.column>
            <flux:table.column>Nama</flux:table.column>
            <flux:table.column>Email</flux:table.column>
            <flux:table.column>Mata Kuliah</flux:table.column>
            <flux:table.column align="end">Aksi</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->daftar as $dosen)
                <flux:table.row :key="$dosen->id">
                    <flux:table.cell>{{ $dosen->nidn }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $dosen->nama }}</flux:table.cell>
                    <flux:table.cell>{{ $dosen->email ?? '-' }}</flux:table.cell>
                    <flux:table.cell>{{ $dosen->mata_kuliah_count }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="pencil-square" aria-label="Ubah" wire:click="edit({{ $dosen->id }})" />
                        <flux:button size="sm" variant="ghost" icon="trash" aria-label="Hapus" wire:click="hapus({{ $dosen->id }})" wire:confirm="Hapus dosen ini?" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5">Belum ada data.</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="form-dosen" class="w-full max-w-md">
        <form wire:submit="simpan" class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Ubah Dosen' : 'Tambah Dosen' }}</flux:heading>
            <flux:input wire:model="nidn" label="NIDN" inputmode="numeric" />
            <flux:input wire:model="nama" label="Nama" />
            <flux:input wire:model="email" type="email" label="Email (opsional)" />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
