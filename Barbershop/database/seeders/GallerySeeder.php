<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GalleryImage;

class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $gallery = [
            ['title' => 'Csucsa',    'image_url' => '/images/gallery/csucsa.jfif',   'source' => 'Csukodi Zoltan'],
            ['title' => 'Edzo',      'image_url' => '/images/gallery/edzoba.png',     'source' => 'Csukodi Zoltan'],
            ['title' => 'Kecske',    'image_url' => '/images/gallery/kecske.jfif',    'source' => 'Csukodi Csaba'],
            ['title' => 'Ladanyi',   'image_url' => '/images/gallery/ladanyi.jfif',   'source' => 'Csukodi Csaba'],
            ['title' => 'Madaras',   'image_url' => '/images/gallery/madaras.png',    'source' => 'Csukodi Csaba'],
            ['title' => 'Random 1',  'image_url' => '/images/gallery/random1.jfif',   'source' => 'Csukodi Zoltan'],
            ['title' => 'Zoli 1',    'image_url' => '/images/gallery/zoli1.jfif',     'source' => 'Csukodi Zoltan'],
            ['title' => 'Zoli 2',    'image_url' => '/images/gallery/zoli2.jfif',     'source' => 'Csukodi Zoltan'],
            ['title' => 'Zoli 3',    'image_url' => '/images/gallery/zoli3.png',      'source' => 'Csukodi Zoltan'],
            ['title' => 'Zoli 4',    'image_url' => '/images/gallery/zoli4.png',      'source' => 'Csukodi Zoltan'],
            ['title' => 'Zoli 5',    'image_url' => '/images/gallery/zoli5.jfif',     'source' => 'Csukodi Zoltan'],
        ];

        // Truncate and re-insert to ensure updated data
        GalleryImage::truncate();

        foreach ($gallery as $image) {
            GalleryImage::create($image);
        }
    }
}
