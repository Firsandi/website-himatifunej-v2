<x-dashboard.layout title="Review Alumni" header="Testimoni & Review Alumni">
    <x-dashboard.page-header
        eyebrow="Organisasi"
        title="Review Alumni"
        help="review-alumni"
        description="Kelola testimoni dan kesan pesan alumni Teknologi Informasi Universitas Jember yang tampil di halaman Beranda.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.review-alumni.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Review Alumni
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse ($reviews as $review)
            <div class="dash-card rounded-[32px] p-7 flex flex-col justify-between gap-5">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-full bg-[#0B2538] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($review->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-display text-lg font-bold text-[#102332] truncate">{{ $review->name }}</h3>
                                <p class="text-xs text-[#5F6368] truncate">
                                    {{ $review->angkatan ? 'Angkatan ' . $review->angkatan : 'Alumni TI' }}
                                    @if ($review->tempat_kerja)
                                        | {{ $review->tempat_kerja }}
                                    @endif
                                </p>
                            </div>
                        </div>
                        <span class="dash-badge shrink-0 {{ $review->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                            {{ $review->is_active ? 'Ditampilkan' : 'Disembunyikan' }}
                        </span>
                    </div>

                    @if (! empty($review->content ?? $review->review ?? null))
                        <p class="text-sm text-[#102332]/85 leading-relaxed line-clamp-3">
                            &ldquo;{{ $review->content ?? $review->review }}&rdquo;
                        </p>
                    @endif
                </div>

                <div class="pt-4 border-t border-[#F2ECE0] flex items-center justify-between gap-2">
                    <a href="{{ route('dashboard.admin.review-alumni.edit', $review) }}" class="dash-btn-sm dash-btn-soft">Edit</a>
                    <form method="POST" action="{{ route('dashboard.admin.review-alumni.destroy', $review) }}" class="inline"
                        data-confirm="Hapus review alumni ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 dash-card p-10 text-center text-[#5F6368]">
                Belum ada data review alumni.
            </div>
        @endforelse
    </div>

    <x-dashboard.pagination :paginator="$reviews" />
</x-dashboard.layout>
