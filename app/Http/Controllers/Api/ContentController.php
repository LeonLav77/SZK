<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\EditionResource;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Setting;

class ContentController extends Controller
{
    public function edition()
    {
        $edition = Edition::current();

        abort_unless($edition, 404, 'Trenutno nema aktivnog izdanja.');

        return new EditionResource($edition);
    }

    public function settings()
    {
        $settings = Setting::values();

        return ['data' => [
            'about_title' => $settings['about_title'] ?: 'O projektu',
            'about_html' => Setting::aboutHtml(),
            'contact_email' => $settings['contact_email'] ?: null,
            'contact_instagram' => $settings['contact_instagram'] ?: null,
            'contact_link' => $settings['contact_link'] ?: null,
            'countdown_seconds' => (int) $settings['countdown_seconds'],
        ]];
    }

    public function categories()
    {
        return CategoryResource::collection(Category::orderBy('sort_order')->orderBy('name')->get());
    }

    public function printIssues()
    {
        return EditionResource::collection(Edition::printIssues()->get());
    }
}
