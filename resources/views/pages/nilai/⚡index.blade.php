<?php

use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Nilai')] class extends Component {
    use WithPagination;

    public string $cari = '';

    #[Locked]
    public ?int $editId = null;

    public string $mahasiswa_id = '';
    public string $mata_kuliah_id = '';
    public string $tahun_akademik = '';
    public string $angka = '';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function daftar()
    {
        return Nilai::query()
            ->with(['mahasiswa', 'mataKuliah'])
            ->when($this->cari, fn ($q) => $q->whereHas('mahasiswa', fn ($q) => $q
                ->where('nama', 'like', "%{$this->cari}%")
                ->orWhere('nim', 'like', "%{$this->cari}%")))
            ->latest('id')
            ->paginate(10);
    }

    #[Computed]
    public function pilihanMahasiswa()
    {
        return Mahasiswa::orderBy('nim')->get(['id', 'nim', 'nama']);
    }

    #[Computed]
    public function pilihanMataKuliah()
    {
        return MataKuliah::orderBy('kode')->get(['id', 'kode', 'nama']);
    }

    public function tambah(): void
    {
        $this->reset('editId', 'mahasiswa_id', 'mata_kuliah_id', 'angka');
        $this->tahun_akademik = now()->month >= 8
            ? now()->year.'/'.(now()->year + 1)
            : (now()->year - 1).'/'.now()->year;
        $this->resetValidation();
        Flux::modal('form-nilai')->show();
    }

    public function edit(int $id): void
    {
        $nilai = Nilai::findOrFail($id);

        $this->resetValidation();
        $this->editId = $nilai->id;
        $this->mahasiswa_id = (string) $nilai->mahasiswa_id;
        $this->mata_kuliah_id = (string) $nilai->mata_kuliah_id;
        $this->tahun_akademik = $nilai->tahun_akademik;
        $this->angka = (string) $nilai->angka;
        Flux::modal('form-nilai')->show();
    }

    public function simpan(): void
    {
        $data = $this->validate([
            'mahasiswa_id' => ['required', 'exists:mahasiswa,id'],
            'mata_kuliah_id' => [
                'required',
                'exists:mata_kuliah,id',
                Rule::unique('nilai')
                    ->where('mahasiswa_id', $this->mahasiswa_id)
                    ->where('tahun_akademik', $this->tahun_akademik)
                    ->ignore($this->editId),
            ],
            'tahun_akademik' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'angka' => ['required', 'numeric', 'between:0,100'],
        ], messages: [
            'mata_kuliah_id.unique' => 'Nilai mata kuliah ini sudah ada pada tahun akademik tersebut.',
        ], attributes: [
            'mahasiswa_id' => 'mahasiswa',
            'mata_kuliah_id' => 'mata kuliah',
        ]);

        Nilai::updateOrCreate(['id' => $this->editId], $data);

        Flux::modal('form-nilai')->close();
        Flux::toast(variant: 'success', text: 'Nilai disimpan.');
    }

    public function hapus(int $id): void
    {
        Nilai::findOrFail($id)->delete();
        Flux::toast(variant: 'success', text: 'Nilai dihapus.');
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Nilai</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="tambah">Beri Nilai</flux:button>
    </div>

    <flux:input wire:model.live.debounce.300ms="cari" icon="magnifying-glass" placeholder="Cari nama atau NIM mahasiswa" />

    <flux:table :paginate="$this->daftar">
        <flux:table.columns>
            <flux:table.column>Mahasiswa</flux:table.column>
            <flux:table.column>Mata Kuliah</flux:table.column>
            <flux:table.column>Tahun</flux:table.column>
            <flux:table.column>Angka</flux:table.column>
            <flux:table.column>Huruf</flux:table.column>
            <flux:table.column align="end">Aksi</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->daftar as $nilai)
                <flux:table.row :key="$nilai->id">
                    <flux:table.cell variant="strong">{{ $nilai->mahasiswa->nim }} - {{ $nilai->mahasiswa->nama }}</flux:table.cell>
                    <flux:table.cell>{{ $nilai->mataKuliah->nama }}</flux:table.cell>
                    <flux:table.cell>{{ $nilai->tahun_akademik }}</flux:table.cell>
                    <flux:table.cell>{{ $nilai->angka }}</flux:table.cell>
                    <flux:table.cell><flux:badge>{{ $nilai->huruf }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="pencil-square" aria-label="Ubah" wire:click="edit({{ $nilai->id }})" />
                        <flux:button size="sm" variant="ghost" icon="trash" aria-label="Hapus" wire:click="hapus({{ $nilai->id }})" wire:confirm="Hapus nilai ini?" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6">Belum ada data.</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="form-nilai" class="w-full max-w-md">
        <form wire:submit="simpan" class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Ubah Nilai' : 'Beri Nilai' }}</flux:heading>
            <flux:select wire:model="mahasiswa_id" label="Mahasiswa" placeholder="Pilih mahasiswa...">
                @foreach ($this->pilihanMahasiswa as $mhs)
                    <flux:select.option value="{{ $mhs->id }}">{{ $mhs->nim }} - {{ $mhs->nama }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="mata_kuliah_id" label="Mata Kuliah" placeholder="Pilih mata kuliah...">
                @foreach ($this->pilihanMataKuliah as $mk)
                    <flux:select.option value="{{ $mk->id }}">{{ $mk->kode }} - {{ $mk->nama }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="tahun_akademik" label="Tahun Akademik" placeholder="2026/2027" />
            <flux:input wire:model="angka" type="number" min="0" max="100" step="0.01" label="Nilai Angka" />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
