<?php

namespace App\Http\Controllers;

use App\Support\HomepageContent;
use Illuminate\View\View;

class HomepageController extends Controller
{
    public function __invoke(HomepageContent $homepage): View
    {
        return $homepage->render($homepage->published());
    }
}
