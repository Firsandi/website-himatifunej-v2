<x-dashboard.layout title="Review Alumni" header="Testimoni & Review Alumni">
    <x-dashboard.page-header description="Kelola testimoni alumni yang tampil di halaman Beranda.">
        <x-slot:actions>
            <a href="{{ route('dashboard.admin.review-alumni.create') }}" class="dash-btn dash-btn-primary">
                + Tambah Review Alumni
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="dash-table-wrap">
        <div class="overflow-x-auto">
            <table class="dash-table">
                <thead class="dash-thead">
                    <tr>
                        <th class="dash-th">Alumni</th>
                        <th class="dash-th">Angkatan</th>
                        <th class="dash-th">Tempat Kerja</th>
                        <th class="dash-th">Status</th>
                        <th class="dash-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reviews as $review)
                        <tr class="dash-tr">
                            <td class="dash-td font-bold text-[#002F49]">{{ $review->name }}</td>
                            <td class="dash-td text-slate-600">{{ $review->angkatan ?? '-' }}</td>
                            <td class="dash-td text-slate-600">{{ $review->tempat_kerja ?? '-' }}</td>
                            <td class="dash-td">
                                <span class="dash-badge {{ $review->is_active ? 'dash-badge-success' : 'dash-badge-neutral' }}">
                                    {{ $review->is_active ? 'Aktif' : 'Disembunyikan' }}
                                </span>
                            </td>
                            <td class="dash-td text-right whitespace-nowrap space-x-1.5">
                                <a href="{{ route('dashboard.admin.review-alumni.edit', $review) }}" class="dash-btn-sm dash-btn-outline">Edit</a>
                                <form method="POST" action="{{ route('dashboard.admin.review-alumni.destroy', $review) }}" class="inline"
                                    onsubmit="return confirm('Hapus review alumni ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dash-btn-sm dash-btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada data review alumni.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dashboard.pagination :paginator="$reviews" />
</x-dashboard.layout>
