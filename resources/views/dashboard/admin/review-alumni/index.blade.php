<x-dashboard.layout title="Review Alumni" header="Testimoni & Review Alumni">
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-slate-500">Kelola testimoni alumni yang tampil di halaman Beranda.</p>
        <a href="{{ route('dashboard.admin.review-alumni.create') }}"
            class="px-4 py-2.5 rounded-xl bg-[#910E19] hover:bg-[#740a13] text-white text-sm font-semibold">
            + Tambah Review Alumni
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Alumni</th>
                        <th class="px-5 py-3.5">Angkatan</th>
                        <th class="px-5 py-3.5">Tempat Kerja</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reviews as $review)
                        <tr>
                            <td class="px-5 py-3.5 font-semibold text-[#002F49]">{{ $review->name }}</td>
                            <td class="px-5 py-3.5">{{ $review->angkatan ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $review->tempat_kerja ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                @if ($review->is_active)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Disembunyikan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('dashboard.admin.review-alumni.edit', $review) }}"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">Edit</a>
                                <form method="POST" action="{{ route('dashboard.admin.review-alumni.destroy', $review) }}" class="inline"
                                    onsubmit="return confirm('Hapus review alumni ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data review alumni.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        <x-dashboard.pagination :paginator="$reviews" />
    </div>
</x-dashboard.layout>
