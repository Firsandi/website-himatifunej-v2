<x-frontpage.layout title="Pemilu Himatif" page-class="pemilu">
    @php
        $status = request()->query('status');
    @endphp

    <div class="pemilu-info-bg min-h-screen w-full flex items-center justify-center py-12 px-4">
        <div class="pemilu-info-card bg-white rounded-3xl shadow-2xl p-8 md:p-16 max-w-4xl w-full mx-auto opacity-0 translate-y-8 transition-all duration-1000 ease-out"
            data-animate>
            <div class="text-center flex flex-col items-center">
                @if ($status === 'campaign')
                    <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-10">Periode Voting Belum Dimulai</h2>
                    <img src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-10 rounded-2xl shadow-lg" />
                    <p class="text-lg md:text-xl text-[#013049]">
                        Silahkan klik
                        <a href="{{ route('frontpage.pemilu') }}"
                            class="bg-[#910E19] px-5 py-2 rounded-full text-white font-semibold hover:bg-[#013049] transition">
                            Link
                        </a>
                        berikut untuk melihat visi &amp; misi kandidat Pemilu HIMATIF {{ $tahun }}.
                    </p>
                @elseif ($status === 'ended')
                    <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-10">Periode Pemilu Telah Berakhir</h2>
                    <img src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-10 rounded-2xl shadow-lg" />
                    <p class="text-lg md:text-xl text-[#013049]">
                        Terima kasih sudah mengikuti kegiatan Pemilu HIMATIF {{ $tahun }}.
                    </p>
                @elseif ($status === 'notstarted')
                    <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-10">Periode Pemilu Belum Dimulai</h2>
                    <img src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-10 rounded-2xl shadow-lg" />
                    <p class="text-lg md:text-xl text-[#013049]">
                        Silahkan menunggu informasi lebih lanjut terkait PEMILU HIMATIF {{ $tahun }}.
                    </p>
                @elseif ($status === 'success')
                    <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-10">Suara Berhasil Disimpan ✔</h2>
                    <img src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-10 rounded-2xl shadow-lg" />
                    <p class="text-lg md:text-xl text-[#013049]">
                        Terima kasih sudah mengikuti kegiatan Pemilu HIMATIF {{ $tahun }}.
                    </p>
                @else
                    <h2 class="font-extrabold text-3xl md:text-5xl text-[#013049] mb-10">Pemilu HIMATIF {{ $tahun }}</h2>
                    <img src="{{ asset('img/illustration/vote-info.svg') }}" alt="Info Pemilu"
                        class="w-2/3 max-w-lg my-10 rounded-2xl shadow-lg" />
                    <p class="text-lg md:text-xl text-[#013049]">
                        Silahkan nantikan informasi lebih lanjut terkait Pemilu HIMATIF {{ $tahun }}.
                    </p>
                @endif
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .pemilu-info-bg { background: #FEF9F1 !important; }
            .pemilu-info-card { box-shadow: 0 12px 48px rgba(1, 48, 73, 0.16); }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('[data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });
                }, 200);
            });
        </script>
    @endpush
</x-frontpage.layout>
