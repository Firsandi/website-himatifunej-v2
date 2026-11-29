<?php

namespace App\Http\Controllers\Frontpage;

use App\Http\Controllers\Controller;
use App\Models\ShortUrl;
use Illuminate\Http\RedirectResponse;

class ShortUrlRedirectController extends Controller
{
    public function __invoke(string $code): RedirectResponse
    {
        $shortUrl = ShortUrl::query()->where('code', $code)->first();

        if (! $shortUrl || ! $shortUrl->isAccessible()) {
            abort(404);
        }

        $shortUrl->increment('clicks');

        return redirect()->away($shortUrl->original_url);
    }
}
