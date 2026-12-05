<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsMedia;
use App\Support\AboutContent;
use App\Support\CmsImages;
use App\Support\HomepageContent;
use App\Support\InsuranceCollection;
use App\Support\ServicesContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CmsMediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(['search' => ['nullable', 'string', 'max:80']]);
        $search = $input['search'] ?? '';
        $media = CmsMedia::query()
            ->whereIn('mime_type', array_keys(CmsMedia::IMAGE_TYPES))
            ->where(fn ($query) => $query->where('disk', 'bundled')->orWhere('path', 'like', 'cms/images/%'))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('original_name', '%'.$search.'%')->orWhereLike('alt_text', '%'.$search.'%')))
            ->latest('id')->paginate(24)->withQueryString();

        return response()->json($media->through(function (CmsMedia $image): array {
            $details = $image->pickerDetails();
            if (! $image->hasStoredFile()) {
                $details['url'] = null;
            }

            return $details;
        }));
    }

    public function store(Request $request, CmsImages $images): JsonResponse
    {
        $data = $request->validate([
            'image' => [
                'bail', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:8192',
                Rule::dimensions()->minWidth(320)->minHeight(180)->maxWidth(6000)->maxHeight(6000),
            ],
            'alt' => ['nullable', 'string', 'max:250'],
            'replacement_for' => $request->routeIs('admin.media.store') ? ['nullable', 'integer', 'exists:cms_media,id'] : ['prohibited'],
        ]);

        $pageTitle = match (true) {
            $request->routeIs('admin.about.media.store') => AboutContent::TITLE,
            $request->routeIs('admin.services.media.store') => ServicesContent::TITLE,
            $request->routeIs('admin.insurance.media.store') => InsuranceCollection::TITLE,
            $request->routeIs('admin.media.store') => 'Media Library',
            $request->routeIs('admin.website-settings.media.store') => 'Website Settings',
            default => HomepageContent::TITLE,
        };
        $image = $images->upload($data['image'], $data['alt'] ?? null, $request->user('admin'), $pageTitle, isset($data['replacement_for']) ? (int) $data['replacement_for'] : null);

        return response()->json(['image' => $image->pickerDetails()], 201);
    }
}
