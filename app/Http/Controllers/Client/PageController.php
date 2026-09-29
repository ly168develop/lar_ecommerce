<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/** Static legal pages (also the URLs that Facebook / Google ask for when an OAuth app is set up). */
class PageController extends Controller
{
    public function privacy(): View
    {
        return view('client.pages.privacy');
    }

    public function dataDeletion(): View
    {
        return view('client.pages.data-deletion');
    }
}
