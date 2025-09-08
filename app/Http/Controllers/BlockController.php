<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlockController extends Controller
{
    public function gallery($block)
    {
        $block = strtolower($block);
        abort_unless(in_array($block, ['a','b','c','d']), 404);

        // Titles per block (edit as needed)
        $titlesByBlock = [
            'a' => [
                'Galeri Tekstil',
                'Galeri Adat',
                'Galeri Menteri Besar',
                'Galeri Kraf',
                'Galeri Sejarah',
                'Galeri Diraja',
                'Foyer',
            ],
            'b' => [
                'Galeri Ilmu Kejadian',
                'Galeri Islam',
            ],
            'c' => [
                'Galeri Sementara',
                'Galeri Petroleum',
            ],
            'd' => [
                // Typo in prompt looked like "Gelari Generai Muda".
                // If you meant "Galeri Generasi Muda", change it here:
                'Galeri Generasi Muda',
            ],
        ];

        $titles = $titlesByBlock[$block] ?? [];

        // Build items; prefer slug-named image, else numeric, else placeholder
        $items = collect($titles)->map(function ($title, $index) use ($block) {
            $slug = Str::slug($title);

            $slugImageRel = "assets/img/blocks/{$block}/{$slug}.jpg";
            $numImageRel  = "assets/img/blocks/{$block}/" . ($index + 1) . ".jpg";
            $fallbackRel  = "assets/img/placeholder.jpg"; // create this if you want

            $imageRel = file_exists(public_path($slugImageRel))
                ? $slugImageRel
                : (file_exists(public_path($numImageRel)) ? $numImageRel : $fallbackRel);

            return [
                'title' => $title,
                'slug'  => $slug,
                'image' => asset($imageRel),
                'desc'  => 'Short description or label for this area/floor.',
            ];
        })->values();

        return view('block.gallery.index', [
            'blockName' => strtoupper($block),
            'items'     => $items,
        ]);
    }

    public function galleryShow($block, $slug)
    {
        $block = strtolower($block);
        abort_unless(in_array($block, ['a','b','c','d']), 404);

        // You can reuse the same titles list to derive a pretty title:
        $pretty = Str::of($slug)->headline(); // e.g., "Galeri Tekstil"

        // Resolve image by slug first, then fallback to 1.jpg, or a placeholder
        $slugImageRel = "assets/img/blocks/{$block}/{$slug}.jpg";
        $numImageRel  = "assets/img/blocks/{$block}/1.jpg";
        $fallbackRel  = "assets/img/placeholder.jpg";

        $imageRel = file_exists(public_path($slugImageRel))
            ? $slugImageRel
            : (file_exists(public_path($numImageRel)) ? $numImageRel : $fallbackRel);

        return view('block.gallery.show', [
            'blockName' => strtoupper($block),
            'title'     => (string) $pretty,
            'image'     => asset($imageRel),
            'slug'      => $slug,
            // Optional: add $prevSlug / $nextSlug if you want prev/next buttons
        ]);
    }
}
