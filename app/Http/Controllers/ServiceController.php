<?php

namespace App\Http\Controllers;

use App\Support\IndividualServiceContent;
use App\Support\ServicesContent;
use Illuminate\Contracts\View\View;

class ServiceController extends Controller
{
    public function index(ServicesContent $services): View
    {
        return $services->render($services->published());
    }

    public function show(string $service): View
    {
        $content = new IndividualServiceContent($service);

        return $content->render($content->published());
    }
}
