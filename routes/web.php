<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\Admin\AlumniReviewController as AdminAlumniReviewController;
use App\Http\Controllers\Dashboard\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Dashboard\Admin\CertificateController as AdminCertificateController;
use App\Http\Controllers\Dashboard\Admin\CustomFormController as AdminCustomFormController;
use App\Http\Controllers\Dashboard\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Dashboard\Admin\DivisionController as AdminDivisionController;
use App\Http\Controllers\Dashboard\Admin\ElectionCandidateController as AdminElectionCandidateController;
use App\Http\Controllers\Dashboard\Admin\ElectionController as AdminElectionController;
use App\Http\Controllers\Dashboard\Admin\ElectionVoterController as AdminElectionVoterController;
use App\Http\Controllers\Dashboard\Admin\IthingsCategoryController as AdminIthingsCategoryController;
use App\Http\Controllers\Dashboard\Admin\IthingsProductController as AdminIthingsProductController;
use App\Http\Controllers\Dashboard\Admin\NimRecordController as AdminNimRecordController;
use App\Http\Controllers\Dashboard\Admin\PeriodController as AdminPeriodController;
use App\Http\Controllers\Dashboard\Admin\PostController as AdminPostController;
use App\Http\Controllers\Dashboard\Admin\ProkerController as AdminProkerController;
use App\Http\Controllers\Dashboard\Admin\ShortUrlController as AdminShortUrlController;
use App\Http\Controllers\Dashboard\Admin\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Dashboard\Admin\UserController as AdminUserController;
use App\Http\Controllers\Dashboard\Pengurus\DashboardController as PengurusDashboardController;
use App\Http\Controllers\Dashboard\Pengurus\ProkerController as PengurusProkerController;
use App\Http\Controllers\Frontpage\BeritaController;
use App\Http\Controllers\Frontpage\CertificateController as FrontpageCertificateController;
use App\Http\Controllers\Frontpage\HomeController;
use App\Http\Controllers\Frontpage\IthingsController;
use App\Http\Controllers\Frontpage\NimCheckerController;
use App\Http\Controllers\Frontpage\PemiluController;
use App\Http\Controllers\Frontpage\PengurusController;
use App\Http\Controllers\Frontpage\ProkerController;
use App\Http\Controllers\Frontpage\PublicFormController;
use App\Http\Controllers\Frontpage\ShortUrlRedirectController;
use Illuminate\Support\Facades\Route;

// Auth Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('login.attempt');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Admin Dashboard Routes
Route::middleware(['auth', 'role:admin'])
    ->prefix('dashboard/admin')
    ->name('dashboard.admin.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('index');

        Route::resource('periods', AdminPeriodController::class)->except(['show']);
        Route::post('periods/{period}/activate', [AdminPeriodController::class, 'activate'])->name('periods.activate');

        Route::resource('divisions', AdminDivisionController::class)->except(['show']);

        Route::get('users/export', [AdminUserController::class, 'exportCsv'])->name('users.export');
        Route::post('users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::resource('users', AdminUserController::class)->except(['show', 'destroy']);

        Route::post('prokers/{proker}/committee', [AdminProkerController::class, 'storeCommittee'])->name('prokers.committee.store');
        Route::delete('prokers/{proker}/committee/{prokerUser}', [AdminProkerController::class, 'destroyCommittee'])->name('prokers.committee.destroy');
        Route::resource('prokers', AdminProkerController::class)->except(['show']);

        Route::resource('categories', AdminCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::post('posts/import-gdocs', [AdminPostController::class, 'importGoogleDocs'])->name('posts.import-gdocs');
        Route::resource('posts', AdminPostController::class)->except(['show']);

        // Pemilu Management
        Route::post('elections/{election}/activate', [AdminElectionController::class, 'activate'])->name('elections.activate');
        Route::post('elections/{election}/toggle-results', [AdminElectionController::class, 'toggleResults'])->name('elections.toggle-results');
        Route::resource('elections', AdminElectionController::class);

        Route::post('elections/{election}/candidates', [AdminElectionCandidateController::class, 'store'])->name('elections.candidates.store');
        Route::put('elections/{election}/candidates/{candidate}', [AdminElectionCandidateController::class, 'update'])->name('elections.candidates.update');
        Route::delete('elections/{election}/candidates/{candidate}', [AdminElectionCandidateController::class, 'destroy'])->name('elections.candidates.destroy');

        Route::get('elections/{election}/voters', [AdminElectionVoterController::class, 'index'])->name('elections.voters.index');
        Route::post('elections/{election}/voters', [AdminElectionVoterController::class, 'store'])->name('elections.voters.store');
        Route::post('elections/{election}/voters/import', [AdminElectionVoterController::class, 'importCsv'])->name('elections.voters.import');
        Route::post('elections/{election}/voters/sync-nim', [AdminElectionVoterController::class, 'syncFromNimRecords'])->name('elections.voters.sync-nim');
        Route::get('elections/{election}/voters/export', [AdminElectionVoterController::class, 'exportCsv'])->name('elections.voters.export');
        Route::get('elections/{election}/voters/template', [AdminElectionVoterController::class, 'downloadTemplate'])->name('elections.voters.template');
        Route::post('elections/{election}/voters/send-all', [AdminElectionVoterController::class, 'sendAllPending'])->name('elections.voters.send-all');
        Route::post('elections/{election}/voters/send-failed', [AdminElectionVoterController::class, 'sendAllFailed'])->name('elections.voters.send-failed');
        Route::post('elections/{election}/voters/{voter}/send-token', [AdminElectionVoterController::class, 'sendToken'])->name('elections.voters.send-token');
        Route::post('elections/{election}/voters/{voter}/regenerate-token', [AdminElectionVoterController::class, 'regenerateToken'])->name('elections.voters.regenerate-token');
        Route::delete('elections/{election}/voters/{voter}', [AdminElectionVoterController::class, 'destroy'])->name('elections.voters.destroy');

        // iThings
        Route::resource('ithings-categories', AdminIthingsCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['ithings-categories' => 'ithingsCategory']);
        Route::resource('ithings-products', AdminIthingsProductController::class)
            ->except(['show'])
            ->parameters(['ithings-products' => 'ithingsProduct']);

        // NIM Checker
        Route::get('nim-records', [AdminNimRecordController::class, 'index'])->name('nim-records.index');
        Route::post('nim-records', [AdminNimRecordController::class, 'store'])->name('nim-records.store');
        Route::post('nim-records/import', [AdminNimRecordController::class, 'importCsv'])->name('nim-records.import');
        Route::delete('nim-records/{nimRecord}', [AdminNimRecordController::class, 'destroy'])->name('nim-records.destroy');

        // Review Alumni
        Route::resource('review-alumni', AdminAlumniReviewController::class)
            ->except(['show'])
            ->parameters(['review-alumni' => 'reviewAlumni']);

        // Site Settings
        Route::get('site-settings', [AdminSiteSettingController::class, 'index'])->name('site-settings.index');
        Route::put('site-settings/{siteSetting}', [AdminSiteSettingController::class, 'update'])->name('site-settings.update');

        // Short URL
        Route::post('short-urls/{shortUrl}/toggle-status', [AdminShortUrlController::class, 'toggleStatus'])->name('short-urls.toggle-status');
        Route::resource('short-urls', AdminShortUrlController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['short-urls' => 'shortUrl']);

        // Formulir (GForm)
        Route::get('forms/{customForm}/responses', [AdminCustomFormController::class, 'responses'])->name('forms.responses');
        Route::get('forms/{customForm}/export', [AdminCustomFormController::class, 'exportResponses'])->name('forms.export');
        Route::delete('forms/{customForm}/submissions/{submission}', [AdminCustomFormController::class, 'destroySubmission'])->name('forms.submissions.destroy');
        Route::resource('forms', AdminCustomFormController::class)
            ->except(['show'])
            ->parameters(['forms' => 'customForm']);

        // E-Sertifikat
        Route::resource('certificates', AdminCertificateController::class)
            ->only(['index', 'store', 'destroy']);
    });

// Pengurus Dashboard Routes
Route::middleware(['auth', 'role:pengurus'])
    ->prefix('dashboard/pengurus')
    ->name('dashboard.pengurus.')
    ->group(function (): void {
        Route::get('/', [PengurusDashboardController::class, 'index'])->name('index');
        Route::get('prokers', [PengurusProkerController::class, 'index'])->name('prokers.index');
        Route::get('prokers/{proker}/edit', [PengurusProkerController::class, 'edit'])->name('prokers.edit');
        Route::put('prokers/{proker}', [PengurusProkerController::class, 'update'])->name('prokers.update');
        Route::post('prokers/{proker}/committee', [PengurusProkerController::class, 'storeCommittee'])->name('prokers.committee.store');
        Route::delete('prokers/{proker}/committee/{prokerUser}', [PengurusProkerController::class, 'destroyCommittee'])->name('prokers.committee.destroy');
    });

// Frontpage Routes
Route::name('frontpage.')->group(function (): void {
    Route::get('/', [HomeController::class, 'homepage'])->name('homepage');
    Route::get('/tentang', [HomeController::class, 'about'])->name('about');

    Route::get('/pengurus', [PengurusController::class, 'index'])->name('pengurus');
    Route::get('/pengurus/filter', [PengurusController::class, 'filter'])->name('pengurus.filter');

    Route::get('/proker', [ProkerController::class, 'index'])->name('proker');
    Route::get('/proker/{proker}', [ProkerController::class, 'show'])->name('proker.show');

    Route::get('/berita', [BeritaController::class, 'index'])->name('berita');
    Route::get('/berita/{slug}', [BeritaController::class, 'show'])->name('berita.show');

    Route::get('/ithings', [IthingsController::class, 'index'])->name('ithings.index');
    Route::get('/ithings/{slug}', [IthingsController::class, 'show'])->name('ithings.show');

    Route::get('/nim-checker', [NimCheckerController::class, 'index'])->name('nim-checker');

    Route::get('/pemilu/info', [PemiluController::class, 'info'])->name('pemilu.info');

    Route::middleware('voting.period')->group(function (): void {
        Route::get('/pemilu', [PemiluController::class, 'index'])->name('pemilu');
        Route::get('/pemilu/vote', [PemiluController::class, 'voteForm'])->name('pemilu.vote');
        Route::post('/pemilu/vote/submit', [PemiluController::class, 'submitVote'])
            ->middleware('throttle:10,1')
            ->name('pemilu.submitVote');
    });

    Route::get('/s/{code}', ShortUrlRedirectController::class)
        ->where('code', '[A-Za-z0-9_-]+')
        ->name('short-url.redirect');

    Route::get('/f/{slug}', [PublicFormController::class, 'show'])->name('forms.show');
    Route::post('/f/{slug}', [PublicFormController::class, 'submit'])
        ->middleware('throttle:10,1')
        ->name('forms.submit');

    Route::get('/sertifikat', [FrontpageCertificateController::class, 'index'])->name('certificates.index');
    Route::post('/sertifikat/{certificate}/send-email', [FrontpageCertificateController::class, 'sendEmail'])
        ->middleware('throttle:5,1')
        ->name('certificates.send-email');
});
