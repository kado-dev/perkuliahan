<?php

use App\Models\Mahasiswa;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Mahasiswa')] class extends Component {
    use WithFileUploads, WithPagination;

    public string $cari = '';

    #[Locked]
    public ?int $editId = null;

    public string $nim = '';
    public string $nama = '';
    public string $jenis_kelamin = '';
    public string $tanggal_lahir = '';

    public $foto = null;

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function daftar()
    {
        return Mahasiswa::query()
            ->with('nilai.mataKuliah')
            ->when($this->cari, fn ($q) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$this->cari}%")
                ->orWhere('nim', 'like', "%{$this->cari}%")))
            ->orderBy('nim')
            ->paginate(10);
    }

    public function tambah(): void
    {
        $this->reset('editId', 'nim', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'foto');
        $this->resetValidation();
        Flux::modal('form-mahasiswa')->show();
    }

    public function edit(int $id): void
    {
        $mahasiswa = Mahasiswa::findOrFail($id);

        $this->reset('foto');
        $this->resetValidation();
        $this->editId = $mahasiswa->id;
        $this->nim = $mahasiswa->nim;
        $this->nama = $mahasiswa->nama;
        $this->jenis_kelamin = $mahasiswa->jenis_kelamin;
        $this->tanggal_lahir = $mahasiswa->tanggal_lahir?->format('Y-m-d') ?? '';
        Flux::modal('form-mahasiswa')->show();
    }

    public function simpan(): void
    {
        $data = $this->validate([
            'nim' => ['required', 'alpha_num', 'max:20', Rule::unique('mahasiswa')->ignore($this->editId)],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $mahasiswa = $this->editId ? Mahasiswa::findOrFail($this->editId) : new Mahasiswa;
        $fotoLama = $mahasiswa->foto;

        // Kolom foto hanya diubah jika ada file baru.
        unset($data['foto']);
        if ($this->foto) {
            $data['foto'] = $this->foto->store('mahasiswa', 'public');
        }

        $mahasiswa->fill($data)->save();

        if ($this->foto && $fotoLama) {
            Storage::disk('public')->delete($fotoLama);
        }

        $this->reset('foto');
        Flux::modal('form-mahasiswa')->close();
        Flux::toast(variant: 'success', text: 'Data mahasiswa disimpan.');
    }

    public function hapus(int $id): void
    {
        $mahasiswa = Mahasiswa::findOrFail($id);

        if ($mahasiswa->nilai()->exists()) {
            Flux::toast(variant: 'danger', text: 'Mahasiswa sudah memiliki nilai.');

            return;
        }

        $mahasiswa->delete();

        if ($mahasiswa->foto) {
            Storage::disk('public')->delete($mahasiswa->foto);
        }

        Flux::toast(variant: 'success', text: 'Data mahasiswa dihapus.');
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Mahasiswa</flux:heading>
        <flux:button variant="primary" icon="plus" wire:click="tambah">Tambah Mahasiswa</flux:button>
    </div>

    <flux:input wire:model.live.debounce.300ms="cari" icon="magnifying-glass" placeholder="Cari nama atau NIM" />

    <flux:table :paginate="$this->daftar">
        <flux:table.columns>
            <flux:table.column>Mahasiswa</flux:table.column>
            <flux:table.column>NIM</flux:table.column>
            <flux:table.column>L/P</flux:table.column>
            <flux:table.column>Tanggal Lahir</flux:table.column>
            <flux:table.column>IPK</flux:table.column>
            <flux:table.column align="end">Aksi</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->daftar as $mhs)
                <flux:table.row :key="$mhs->id">
                    <flux:table.cell variant="strong">
                        <div class="flex items-center gap-3">
                            <flux:avatar size="sm" :name="$mhs->nama" :src="$mhs->foto ? asset('storage/'.$mhs->foto) : null" />
                            {{ $mhs->nama }}
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>{{ $mhs->nim }}</flux:table.cell>
                    <flux:table.cell>{{ $mhs->jenis_kelamin }}</flux:table.cell>
                    <flux:table.cell>{{ $mhs->tanggal_lahir?->format('d/m/Y') ?? '-' }}</flux:table.cell>
                    <flux:table.cell>{{ $mhs->nilai->isEmpty() ? '-' : number_format($mhs->ipk(), 2) }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="pencil-square" aria-label="Ubah" wire:click="edit({{ $mhs->id }})" />
                        <flux:button size="sm" variant="ghost" icon="trash" aria-label="Hapus" wire:click="hapus({{ $mhs->id }})" wire:confirm="Hapus mahasiswa ini?" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6">Belum ada data.</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="form-mahasiswa" class="w-full max-w-md">
        <form wire:submit="simpan" class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa' }}</flux:heading>
            <flux:input wire:model="nim" label="NIM" />
            <flux:input wire:model="nama" label="Nama" />
            <flux:select wire:model="jenis_kelamin" label="Jenis Kelamin" placeholder="Pilih...">
                <flux:select.option value="L">Laki-laki</flux:select.option>
                <flux:select.option value="P">Perempuan</flux:select.option>
            </flux:select>
            <flux:input wire:model="tanggal_lahir" type="date" label="Tanggal Lahir" />
            <flux:input wire:model="foto" type="file" label="Foto (JPG/PNG, maks. 2 MB)" accept="image/png,image/jpeg" />
            <flux:text wire:loading wire:target="foto">Mengunggah...</flux:text>

            @if ($foto && $foto->isPreviewable())
                <img src="{{ $foto->temporaryUrl() }}" alt="Pratinjau foto" class="size-24 rounded-lg object-cover">
            @endif

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="foto">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
