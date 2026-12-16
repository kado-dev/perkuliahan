<?php

use App\Models\Dosen;
use App\Models\MataKuliah;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Mata Kuliah')] class extends Component {
    use WithPagination;

    public string $cari = '';

    #[Locked]
    public ?int $editId = null;

    public string $kode = '';
    public string $nama = '';
    public string $sks = '';
    public string $semester = '';
    public string $dosen_id = '';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function daftar()
    {
        return MataKuliah::query()
            ->with('dosen')
            ->when($this->cari, fn ($q) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$this->cari}%")
                ->orWhere('kode', 'like', "%{$this->cari}%")))
            ->orderBy('kode')
            ->paginate(10);
    }

    #[Computed]
    public function pilihanDosen()
    {
        return Dosen::orderBy('nama')->get(['id', 'nama']);
    }

    public function tambah(): void
    {
        $this->reset('editId', 'kode', 'nama', 'sks', 'semester', 'dosen_id');
        $this->resetValidation();
        Flux::modal('form-matakuliah')->show();
    }

    public function edit(int $id): void
    {
        $mk = MataKuliah::findOrFail($id);

        $this->resetValidation();
        $this->editId = $mk->id;
        $this->kode = $mk->kode;
        $this->nama = $mk->nama;
        $this->sks = (string) $mk->sks;
        $this->semester = (string) $mk->semester;
        $this->dosen_id = (string) $mk->dosen_id;
        Flux::modal('form-matakuliah')->show();
    }

    public function simpan(): void
    {
        $data = $this->validate([
            'kode' => ['required', 'alpha_num', 'max:10', Rule::unique('mata_kuliah')->ignore($this->editId)],
            'nama' => ['required', 'string', 'max:255'],
            'sks' => ['required', 'integer', 'between:1,6'],
            'semester' => ['required', 'integer', 'between:1,8'],
            'dosen_id' => ['required', 'exists:dosen,id'],
        ], attributes: ['dosen_id' => 'dosen pengampu']);

        MataKuliah::updateOrCreate(['id' => $this->editId], $data);

        Flux::modal('form-matakuliah')->close();
        Flux::toast(variant: 'success', text: 'Mata kuliah disimpan.');
    }

    public function hapus(int $id): void
    {
        $mk = MataKuliah::findOrFail($id);

        if ($mk->nilai()->exists()) {
            Flux::toast(variant: 'danger', text: 'Mata kuliah sudah memiliki nilai.');

            return;
        }

        $mk->delete();
        Flux::toast(variant: 'success', text: 'Mata kuliah dihapus.');
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Mata Kuliah</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="tambah">Tambah Mata Kuliah</flux:button>
    </div>

    <flux:input wire:model.live.debounce.300ms="cari" icon="magnifying-glass" placeholder="Cari nama atau kode" />

    <flux:table :paginate="$this->daftar">
        <flux:table.columns>
            <flux:table.column>Kode</flux:table.column>
            <flux:table.column>Nama</flux:table.column>
            <flux:table.column>SKS</flux:table.column>
            <flux:table.column>Semester</flux:table.column>
            <flux:table.column>Dosen</flux:table.column>
            <flux:table.column align="end">Aksi</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->daftar as $mk)
                <flux:table.row :key="$mk->id">
                    <flux:table.cell>{{ $mk->kode }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $mk->nama }}</flux:table.cell>
                    <flux:table.cell>{{ $mk->sks }}</flux:table.cell>
                    <flux:table.cell>{{ $mk->semester }}</flux:table.cell>
                    <flux:table.cell>{{ $mk->dosen->nama }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="pencil-square" aria-label="Ubah" wire:click="edit({{ $mk->id }})" />
                        <flux:button size="sm" variant="ghost" icon="trash" aria-label="Hapus" wire:click="hapus({{ $mk->id }})" wire:confirm="Hapus mata kuliah ini?" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6">Belum ada data.</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="form-matakuliah" class="w-full max-w-md">
        <form wire:submit="simpan" class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah' }}</flux:heading>
            <flux:input wire:model="kode" label="Kode" />
            <flux:input wire:model="nama" label="Nama" />
            <flux:input wire:model="sks" type="number" min="1" max="6" label="SKS" />
            <flux:input wire:model="semester" type="number" min="1" max="8" label="Semester" />
            <flux:select wire:model="dosen_id" label="Dosen Pengampu" placeholder="Pilih dosen...">
                @foreach ($this->pilihanDosen as $dosen)
                    <flux:select.option value="{{ $dosen->id }}">{{ $dosen->nama }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
