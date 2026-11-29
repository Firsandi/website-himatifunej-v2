<x-frontpage.layout title="Pemilu Himatif" page-class="pemilu">
    <div class="pemilu-header">
        <img src="{{ asset('img/bagian/3.png') }}"
            class="header-decoration-left opacity-0 -translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-left alt="">
        <img src="{{ asset('img/bagian/4.png') }}"
            class="header-decoration-right opacity-0 translate-x-8 transition-all duration-1000 ease-out hidden md:block"
            data-animate-right alt="">

        <h1 class="pemilu-title opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
            PEMILIHAN KANDIDAT
        </h1>
        <p class="pemilu-subtitle opacity-0 translate-y-8 transition-all duration-1000 ease-out delay-200" data-animate>
            Ketua Umum HIMATIF {{ $tahun }}
        </p>
    </div>

    <div class="pemilu-wrapper">
        @if ($errors->any() || (session('type') && session('message')))
            <div class="alert-container opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="alert-message">
                    {{ session('message') ?? $errors->first() }}
                    <span class="alert-close" onclick="this.parentElement.parentElement.remove();">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 30">
                            <path d="M 7 4 C 6.744125 4 6.4879687 4.0974687 6.2929688 4.2929688 L 4.2929688 6.2929688 C 3.9019687 6.6839688 3.9019687 7.3170313 4.2929688 7.7070312 L 11.585938 15 L 4.2929688 22.292969 C 3.9019687 22.683969 3.9019687 23.317031 4.2929688 23.707031 L 6.2929688 25.707031 C 6.6839688 26.098031 7.3170313 26.098031 7.7070312 25.707031 L 15 18.414062 L 22.292969 25.707031 C 22.682969 26.098031 23.317031 26.098031 23.707031 25.707031 L 25.707031 23.707031 C 26.098031 23.316031 26.098031 22.682969 25.707031 22.292969 L 18.414062 15 L 25.707031 7.7070312 C 26.098031 7.3170312 26.098031 6.6829688 25.707031 6.2929688 L 23.707031 4.2929688 C 23.316031 3.9019687 22.682969 3.9019687 22.292969 4.2929688 L 15 11.585938 L 7.7070312 4.2929688 C 7.5115312 4.0974687 7.255875 4 7 4 z" />
                        </svg>
                    </span>
                </div>
            </div>
        @endif

        <form action="{{ route('frontpage.pemilu.submitVote') }}" method="POST" class="vote-form-container">
            @csrf

            <div class="form-inputs-section opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <div class="input-group">
                    <label for="nim" class="input-label">NIM</label>
                    <input type="text" id="nim" name="nim" class="form-input" placeholder="Masukkan NIM Anda"
                        value="{{ old('nim') }}" required>
                </div>

                <div class="input-group">
                    <label for="token" class="input-label">Token</label>
                    <input type="text" id="token" name="token" class="form-input" placeholder="Masukkan Token Anda"
                        required>
                </div>
            </div>

            <div class="candidates-vote-section opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                @foreach ($candidates as $candidate)
                    <div class="candidate-vote-card opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                        <input type="radio" name="candidate_id" value="{{ $candidate->id }}"
                            id="candidate-{{ $candidate->id }}" class="candidate-radio"
                            @checked(old('candidate_id') == $candidate->id) required />
                        <label for="candidate-{{ $candidate->id }}" class="candidate-vote-label">
                            <div class="paslon-badge-vote">Paslon {{ $candidate->nomor_urut }}</div>
                            <div class="photo-vote-card">
                                <div class="photo-vote-section">
                                    <div class="candidate-photo-vote-frame">
                                        <img src="{{ $candidate->photo ? asset('storage/' . $candidate->photo) : asset('img/placeholder/profile-placeholder.svg') }}"
                                            alt="{{ $candidate->nama }}" class="candidate-photo-vote">
                                    </div>
                                </div>
                                <div class="candidate-name-vote">{{ $candidate->nama }}</div>
                                <div class="social-section-vote">
                                    <div class="arrow-left-vote">→</div>
                                    <div class="social-icons-vote">
                                        <img src="{{ asset('img/bagian/icon.png') }}" alt="Social" class="social-icon-img-vote">
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="submit-section opacity-0 translate-y-8 transition-all duration-1000 ease-out" data-animate>
                <button type="submit" class="submit-button">Kirim Pilihan</button>
            </div>
        </form>
    </div>

    <div style="width:100%;text-align:center;margin:0;"
        class="opacity-0 translate-y-8 transition-all duration-1000 ease-out hidden md:block" data-animate>
        <div style="background:#FEF9F1;width:100vw;max-width:100%;margin:0 auto;padding:32px 0;display:flex;justify-content:center;align-items:center;position:relative;">
            <div style="width:100%;text-align:center;position:relative;">
                <img src="{{ asset('img/bagian/9.png') }}" alt="Bagian 9"
                    style="max-width:1600px;width:100%;height:auto;display:block;margin:0 auto;position:absolute;top:-40px;left:50%;transform:translateX(-50%);">
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            body.pemilu { background-color: #013049 !important; }
            .pemilu-header {
                background-color: #FEF9F1; padding: 100px 20px 160px 20px; text-align: center;
                border-radius: 0 0 120px 120px; margin-bottom: 40px; width: 100%; position: relative;
            }
            .pemilu-wrapper { background-color: #013049; min-height: 100vh; width: 100%; padding: 60px 20px; }
            .pemilu-title {
                font-size: 3rem; font-weight: 700; color: white; background: #910E19;
                padding: 20px 40px; border-radius: 50px; display: inline-block; margin: 0 0 30px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .pemilu-subtitle { font-size: 1.4rem; color: #013049; margin-bottom: 30px; font-weight: 600; }
            .alert-container { max-width: 1200px; margin: 0 auto 40px; padding: 0 20px; }
            .alert-message {
                position: relative; background: #910E19; color: #FEF9F1; padding: 20px 60px 20px 30px;
                border-radius: 15px; font-weight: 600; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
            }
            .alert-close { position: absolute; right: 20px; top: 50%; transform: translateY(-50%); cursor: pointer; width: 24px; height: 24px; }
            .alert-close svg { width: 100%; height: 100%; fill: #FEF9F1; }
            .vote-form-container { max-width: 1200px; margin: 0 auto; }
            .form-inputs-section { padding: 40px; margin-bottom: 60px; }
            .input-group { margin-bottom: 30px; }
            .input-label { display: block; color: #FEF9F1; font-size: 1.2rem; font-weight: 700; margin-bottom: 12px; }
            .form-input {
                width: 100%; padding: 15px 20px; border: 3px solid #FEF9F1; border-radius: 999px;
                background: #29546a; color: #FEF9F1; font-size: 1rem; text-align: center; box-sizing: border-box;
            }
            .form-input::placeholder { color: rgba(254, 249, 241, 0.7); text-align: center; }
            .form-input:focus { outline: none; }
            .candidates-vote-section { display: flex; flex-wrap: wrap; justify-content: center; gap: 40px; margin-bottom: 60px; }
            .candidate-vote-card { position: relative; max-width: 320px; width: 100%; margin: 0 auto; display: flex; flex-direction: column; align-items: center; }
            .candidate-radio { position: absolute; opacity: 0; pointer-events: none; }
            .candidate-vote-label { display: block; cursor: pointer; transition: all 0.3s ease; }
            .candidate-vote-label:hover { transform: translateY(-5px); }
            .paslon-badge-vote {
                background: #910E19; color: #FEF9F1; padding: 8px 18px; border-radius: 30px; font-weight: 700;
                font-size: 1.1rem; display: flex; align-items: center; justify-content: center;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3); margin: 0 auto 20px auto; max-width: 140px;
            }
            .photo-vote-card {
                background: #910E19; border-radius: 25px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
                text-align: center; clip-path: polygon(25% 0%, 100% 0%, 100% 100%, 0% 100%, 0% 25%);
                transition: all 0.3s ease;
            }
            .candidate-radio:checked + .candidate-vote-label .photo-vote-card {
                box-shadow: 0 12px 32px rgba(145, 14, 25, 0.5); transform: scale(1.02);
                outline: 4px solid #FEF9F1;
            }
            .candidate-radio:checked + .candidate-vote-label .paslon-badge-vote { background: #FEF9F1; color: #910E19; }
            .photo-vote-section { background: #910E19; padding: 40px 40px 30px 40px; display: flex; justify-content: center; align-items: center; }
            .candidate-photo-vote-frame { width: 220px; height: 220px; border-radius: 50%; overflow: hidden; margin: 0 auto; }
            .candidate-photo-vote { width: 100%; height: 100%; display: block; object-fit: cover; object-position: center top; transform: scale(1.04); }
            .candidate-name-vote { font-weight: 900; font-size: 1.3rem; text-align: center; margin-bottom: 20px; color: #FEF9F1; padding: 0 20px; }
            .social-section-vote { background: #FEF9F1; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; border-radius: 0 0 25px 25px; }
            .arrow-left-vote { font-size: 3.5rem; color: #910E19; font-weight: 900; line-height: 1; margin-top: -10px; }
            .social-icon-img-vote { height: 35px; width: auto; object-fit: contain; }
            .submit-section { text-align: center; padding: 20px 0 40px; }
            .submit-button {
                background: #910E19; color: #FEF9F1; padding: 18px 60px; border-radius: 50px; font-size: 1.3rem;
                font-weight: 700; cursor: pointer; transition: all 0.3s ease; border: none; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            }
            .submit-button:hover { background: #FEF9F1; color: #910E19; transform: translateY(-3px); }
            @media (max-width: 768px) {
                .pemilu-title { font-size: 2rem; padding: 15px 30px; }
                .candidate-photo-vote-frame { width: 180px; height: 180px; }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.pemilu-header [data-animate]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-y-8');
                        el.classList.add('opacity-100', 'translate-y-0');
                    });
                    document.querySelectorAll('.pemilu-header [data-animate-left]').forEach((el) => {
                        el.classList.remove('opacity-0', '-translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                    document.querySelectorAll('.pemilu-header [data-animate-right]').forEach((el) => {
                        el.classList.remove('opacity-0', 'translate-x-8');
                        el.classList.add('opacity-100', 'translate-x-0');
                    });
                }, 300);

                const voteForm = document.querySelector('.vote-form-container');
                if (voteForm) {
                    voteForm.addEventListener('submit', (e) => {
                        const selected = voteForm.querySelector('input[name="candidate_id"]:checked');
                        if (selected && !confirm('Apakah Anda yakin dengan pilihan ini? Suara yang sudah dikirim tidak dapat diubah.')) {
                            e.preventDefault();
                        }
                    });
                }
            });
        </script>
    @endpush
</x-frontpage.layout>
