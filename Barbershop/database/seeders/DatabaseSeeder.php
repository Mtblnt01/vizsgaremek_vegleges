<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\BarberBreak;
use App\Models\GalleryImage;
use App\Models\Hairstyle;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
       
        User::create([
            'name' => 'Admin',
            'email' => 'admin@barbershop.hu',
            'password' => Hash::make('Admin1234!'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Látogató',
            'email' => 'user@barbershop.hu',
            'password' => Hash::make('User1234!'),
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        // Barber user accounts
        $barberUser1 = User::create([
            'name' => 'Kiss Bence',
            'email' => 'kiss.bence@barbershop.hu',
            'password' => Hash::make('Barber1234!'),
            'role' => 'barber',
            'email_verified_at' => now(),
        ]);

        $barberUser2 = User::create([
            'name' => 'Nagy Ádám',
            'email' => 'nagy.adam@barbershop.hu',
            'password' => Hash::make('Barber1234!'),
            'role' => 'barber',
            'email_verified_at' => now(),
        ]);

        $barberUser3 = User::create([
            'name' => 'Tóth Péter',
            'email' => 'toth.peter@barbershop.hu',
            'password' => Hash::make('Barber1234!'),
            'role' => 'barber',
            'email_verified_at' => now(),
        ]);

        $barbers = [
            [
                'name' => 'Kiss Bence',
                'specialization' => 'Fade',
                'bio' => '8 éves tapasztalattal rendelkező borbély, aki a modern fade vágásokra specializálódott. Versenydíjas fodrász.',
                'photo_url' => '/images/barbers/kissbence.jfif',
                'user_id' => $barberUser1->id,
            ],
            [
                'name' => 'Nagy Ádám',
                'specialization' => 'Szakáll formázás',
                'bio' => 'Szakáll és bajusz formázás mestere. 5+ éves szakmai tapasztalat, prémium szolgáltatások.',
                'photo_url' => '/images/barbers/nagyadam.jfif',
                'user_id' => $barberUser2->id,
            ],
            [
                'name' => 'Tóth Péter',
                'specialization' => 'Klasszikus vágás',
                'bio' => 'Hagyományos borbély módszerek és modern technikák ötvözése. Specialitás: barrel és pompadour.',
                'photo_url' => '/images/barbers/tothpeter.jfif',
                'user_id' => $barberUser3->id,
            ],
        ];

        foreach ($barbers as $barberData) {
            $barber = Barber::create($barberData);

            // Default lunch break for every barber (recurring daily 12:00–12:30)
            BarberBreak::create([
                'barber_id' => $barber->id,
                'title' => 'Ebédszünet',
                'start_at' => '2026-01-01 12:00:00',
                'end_at' => '2026-01-01 12:30:00',
                'recurring' => true,
            ]);
        }

     
        $hairstyles = [
            ['name' => 'Hajvágás', 'description' => 'Klasszikus hajvágás mosással és szárítással.', 'price' => 5500, 'duration_min' => 40],
            ['name' => 'Egyhossz vágás', 'description' => 'Egységes hosszra történő gépi vágás.', 'price' => 4000, 'duration_min' => 30],
            ['name' => 'Szakáll vágás', 'description' => 'Szakáll formázás és kontúrozás.', 'price' => 4000, 'duration_min' => 30],
            ['name' => 'Haj + szakáll vágás', 'description' => 'Teljes hajvágás és szakáll formázás egy csomagban.', 'price' => 8000, 'duration_min' => 60],
        ];

        foreach ($hairstyles as $hairstyleData) {
            Hairstyle::create($hairstyleData);
        }

       
        $gallery = [
            // existing remote examples
            ['title' => 'Skin Fade', 'image_url' => 'https://images.pexels.com/photos/12464841/pexels-photo-12464841.jpeg?_gl=1*394q1*_ga*MTI2MDM0MzM0MS4xNzcxOTIzNDU1*_ga_8JE65Q40S6*czE3NzE5MjM0NTQkbzEkZzEkdDE3NzE5MjM0NTckajU3JGwwJGgw', 'source' => 'Kiss Bence'],
            ['title' => 'Haj és Szakáll', 'image_url' => 'https://images.pexels.com/photos/7781848/pexels-photo-7781848.jpeg?_gl=1*yr8yo5*_ga*MTI2MDM0MzM0MS4xNzcxOTIzNDU1*_ga_8JE65Q40S6*czE3NzE5MjM0NTQkbzEkZzEkdDE3NzE5MjUwNzIkajU1JGwwJGgw', 'source' => 'Nagy Ádám'],
            ['title' => 'Undercut', 'image_url' => 'https://images.pexels.com/photos/4085475/pexels-photo-4085475.jpeg?_gl=1*gm21k2*_ga*MTI2MDM0MzM0MS4xNzcxOTIzNDU1*_ga_8JE65Q40S6*czE3NzE5MjM0NTQkbzEkZzEkdDE3NzE5MjUxMjgkajU5JGwwJGgw', 'source' => 'Csukodi Zoltán'],

            // local project images (placed under public/images/gallery)
            ['title' => 'Csucsa', 'image_url' => '/images/gallery/csucsa.jfif', 'source' => 'Csukodi Zoltán'],
            ['title' => 'Edző', 'image_url' => '/images/gallery/edzoba.png', 'source' => 'Csukodi Zoltán'],
            ['title' => 'Kecske', 'image_url' => '/images/gallery/kecske.jfif', 'source' => 'Csukodi Csaba'],
            ['title' => 'Ladányi', 'image_url' => '/images/gallery/ladanyi.jfif', 'source' => 'Csukodi Csaba'],
            ['title' => 'Madaras', 'image_url' => '/images/gallery/madaras.png', 'source' => 'Csukodi Csaba'],
            ['title' => 'Random 1', 'image_url' => '/images/gallery/random1.jfif', 'source' => 'Csukodi Zoltán'],
            ['title' => 'Zoli 1', 'image_url' => '/images/gallery/zoli1.jfif', 'source' => 'Csukodi Zoltán'],
            ['title' => 'Zoli 2', 'image_url' => '/images/gallery/zoli2.jfif', 'source' => 'Csukodi Zoltán'],
            ['title' => 'Zoli 3', 'image_url' => '/images/gallery/zoli3.png', 'source' => 'Csukodi Zoltán'],
            ['title' => 'Zoli 4', 'image_url' => '/images/gallery/zoli4.png', 'source' => 'Csukodi Zoltán'],
            ['title' => 'Zoli 5', 'image_url' => '/images/gallery/zoli5.jfif', 'source' => 'Csukodi Zoltán'],
        ];

        foreach ($gallery as $imageData) {
            GalleryImage::create($imageData);
        }
    }
}
