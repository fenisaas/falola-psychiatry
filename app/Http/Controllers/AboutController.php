<?php

namespace App\Http\Controllers;

use App\Support\AboutContent;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(AboutContent $about): View
    {
        return $about->render($about->published());
    }
}
