<?php

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    #[Computed]
    public function ringkasan(): array
    {
        return [
            'Mahasiswa' => Mahasiswa::count(),
            'Dosen' => Dosen::count(),
            'Mata Kuliah' => MataKuliah::count(),
            'Rata-rata Nilai' => number_format((float) Nilai::avg('angka'), 2),
        ];
    }

    /** Jumlah nilai per huruf. */
    #[Computed]
    public function sebaran(): array
    {
        $hasil = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0];

        foreach (Nilai::pluck('angka') as $angka) {
            $hasil[Nilai::konversi((float) $angka)[0]]++;
        }

        return $hasil;
    }

    // Cukup untuk data praktikum. Untuk ribuan mahasiswa, hitung IPK lewat query SQL.
    #[Computed]
    public function peringkat()
    {
        return Mahasiswa::has('nilai')
            ->with('nilai.mataKuliah')
            ->get()
            ->sortByDesc(fn (Mahasiswa $m) => $m->ipk())
            ->take(5);
    }
}; ?>

<section class="w-full space-y-6">
    <flux:heading size="xl" level="1">Dashboard Akademik</flux:heading>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($this->ringkasan as $label => $jumlah)
            <flux:card>
                <flux:text>{{ $label }}</flux:text>
                <flux:heading size="xl">{{ $jumlah }}</flux:heading>
            </flux:card>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <flux:card class="space-y-4">
            <flux:heading size="lg">Sebaran Nilai</flux:heading>
            @php($total = max(array_sum($this->sebaran), 1))
            @foreach ($this->sebaran as $huruf => $jumlah)
                <div class="flex items-center gap-3">
                    <flux:text class="w-4">{{ $huruf }}</flux:text>
                    <flux:progress value="{{ round($jumlah / $total * 100) }}" />
                    <flux:text class="w-8 text-end">{{ $jumlah }}</flux:text>
                </div>
            @endforeach
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading size="lg">5 IPK Tertinggi</flux:heading>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Mahasiswa</flux:table.column>
                    <flux:table.column align="end">IPK</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->peringkat as $mhs)
                        <flux:table.row :key="$mhs->id">
                            <flux:table.cell>{{ $mhs->nama }}</flux:table.cell>
                            <flux:table.cell align="end">{{ number_format($mhs->ipk(), 2) }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="2">Belum ada nilai.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>
</section>
