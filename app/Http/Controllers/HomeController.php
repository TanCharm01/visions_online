<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Services\StylistDirectory;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(StylistDirectory $directory): View
    {
        $stylists = $directory->all();

        $categories = collect(config('visions.catalogue.categories'))->map(fn (string $category) => [
            'name' => $category,
            'count' => $stylists->filter(fn ($s) => $s->activeServices->contains('category', $category))->count(),
        ]);

        // Real five-star reviews of listed stylists stand in for the prototype's sample testimonials.
        $testimonials = Review::with(['customer', 'stylist'])
            ->where('rating', 5)
            ->whereHas('stylist', fn ($q) => $q->listed())
            ->latest()
            ->latest('id')
            ->take(3)
            ->get();

        return view('pages.home', [
            'directory' => $directory,
            'stylists' => $stylists,
            'hero' => $stylists->first(),
            'top' => $directory->sort($stylists, 'rate')->take(4),
            'categories' => $categories,
            'testimonials' => $testimonials,
        ]);
    }
}
