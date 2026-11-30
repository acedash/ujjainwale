<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExternalHeadlineController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NeighborhoodController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SocialiteController;
use App\Livewire\AcceptInvite;
use App\Livewire\BusinessDirectory;
use App\Livewire\RegisterBusiness;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/blog', [ArticleController::class, 'index'])->name('blog');
Route::get('/news/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/news/external/{headline}', [ExternalHeadlineController::class, 'show'])->name('external.show');
Route::get('/trending', [ExternalHeadlineController::class, 'index'])->name('external.index');
Route::get('/feed.xml', [FeedController::class, 'rss'])->name('feed');

Route::get('/category/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/neighborhood/{neighborhood:slug}', [NeighborhoodController::class, 'show'])->name('neighborhoods.show');

Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])->name('socialite.redirect');
Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])->name('socialite.callback');

Route::get('/directory', BusinessDirectory::class)->name('directory');
Route::get('/directory/register', RegisterBusiness::class)->name('directory.register');

Route::get('/accept-invite/{user}', AcceptInvite::class)->name('accept-invite');

Route::redirect('/admin', '/portal');

use App\Http\Controllers\DashboardController;
use App\Http\Middleware\RedirectStaffToPortal;

Route::middleware(['auth', 'verified', RedirectStaffToPortal::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/reviews', [DashboardController::class, 'reviews'])->name('dashboard.reviews');
    Route::get('/dashboard/businesses', [DashboardController::class, 'businesses'])->name('dashboard.businesses');
    Route::get('/dashboard/businesses/{business}/edit', [DashboardController::class, 'editBusiness'])->name('dashboard.businesses.edit');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Placed below to prevent capturing /directory/register as a business slug
Route::get('/directory/{business:slug}', [BusinessController::class, 'show'])->name('directory.show');

// Shared hosting / local fallback storage route
Route::get('/storage/app/public/{path}', function (string $path) {
    $fullPath = storage_path('app/public/'.$path);
    if (! file_exists($fullPath)) {
        abort(404);
    }

    return response()->file($fullPath);
})->where('path', '.*');

require __DIR__.'/auth.php';
