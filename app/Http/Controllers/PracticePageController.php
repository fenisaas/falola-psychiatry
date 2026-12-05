<?php

namespace App\Http\Controllers;

use App\Support\PracticePageContent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PracticePageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $page = new PracticePageContent($request->route()->getName());

        return $page->render($page->published());
    }
}
