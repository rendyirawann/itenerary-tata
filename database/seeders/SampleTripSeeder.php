<?php

namespace Database\Seeders;

use App\Models\Trip;
use App\Models\User;
use App\Services\Itinerary\ActivityService;
use App\Services\Itinerary\TripService;
use Illuminate\Database\Seeder;

/**
 * Contoh trip dari catatan wishlist Tata (Jogja, Labuan Bajo, Bandung, Bali,
 * Lombok, Jawa Timur, Malang) supaya aplikasi langsung terisi.
 *
 * Opsional & aman dijalankan ulang (trip dengan judul sama dilewati):
 *   php artisan db:seed --class=SampleTripSeeder --force
 */
class SampleTripSeeder extends Seeder
{
    public function run(TripService $trips, ActivityService $activities): void
    {
        $email = mb_strtolower((string) config('itinerary.seed_admin.email'));
        $owner = User::query()->where('email', $email)->first();

        if ($owner === null) {
            $this->command?->warn("User {$email} belum ada. Jalankan DatabaseSeeder dulu.");

            return;
        }

        foreach ($this->trips() as $tripData) {
            if ($owner->trips()->where('title', $tripData['title'])->exists()) {
                $this->command?->line("Lewati: {$tripData['title']} (sudah ada)");

                continue;
            }

            $days = $tripData['days'];
            unset($tripData['days']);

            $trip = $trips->create($owner, $tripData);

            foreach (array_values($days) as $index => $day) {
                $tripDay = $trip->days()->where('position', $index + 1)->first()
                    ?? $trips->addDay($trip);

                $tripDay->update(['title' => $day['title'] ?? null, 'notes' => $day['notes'] ?? null]);

                foreach ($day['activities'] as $activity) {
                    $activities->create($trip, $activity + [
                        'trip_day_id' => $tripDay->id,
                        'category' => 'sightseeing',
                        'estimated_cost' => 0,
                    ]);
                }
            }

            $this->command?->info("Trip dibuat: {$trip->title}");
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function trips(): array
    {
        return [
            [
                'title' => 'Jogja 3 Hari',
                'destination' => 'Yogyakarta',
                'cover_emoji' => '🏯',
                'timezone' => 'Asia/Jakarta',
                'budget' => 0,
                'notes' => 'Menginap di sekitar Prawirotaman / Malioboro.',
                'days' => [
                    [
                        'title' => 'Keliling Kota',
                        'notes' => 'Malam sebelumnya tiba di Prawirotaman / Malioboro pukul 21.00.',
                        'activities' => [
                            ['title' => 'Sarapan di Pasar Ngasem', 'category' => 'food', 'start_time' => '07:00', 'from_name' => 'Prawirotaman', 'to_name' => 'Pasar Ngasem', 'notes' => '450 m (4 menit)'],
                            ['title' => 'Taman Sari', 'start_time' => '09:00', 'to_name' => 'Taman Sari Yogyakarta', 'estimated_cost' => 15000, 'notes' => '1,2 km (4 menit)', 'reminder_minutes' => 15],
                            ['title' => 'Keraton Jogja', 'start_time' => '10:00', 'to_name' => 'Keraton Ngayogyakarta Hadiningrat', 'estimated_cost' => 15000, 'notes' => '350 m (2 menit). Patokan maps: Masjid Rotowijayan.'],
                            ['title' => 'Museum Sonobudoyo', 'start_time' => '12:30', 'to_name' => 'Museum Sonobudoyo', 'estimated_cost' => 10000, 'notes' => '170 m (1 menit)'],
                            ['title' => 'Makan siang Tengkleng Bhenjoyo', 'category' => 'food', 'start_time' => '13:30', 'to_name' => 'Tengkleng Bhenjoyo', 'notes' => '1,6 km (6 menit)'],
                            ['title' => 'Benteng Vredeburg', 'start_time' => '15:00', 'to_name' => 'Museum Benteng Vredeburg', 'estimated_cost' => 10000, 'notes' => '3,6 km (10 menit)'],
                            ['title' => 'Nyore di Kebon Ndalem Coffee', 'category' => 'food', 'to_name' => 'Kebon Ndalem Coffee'],
                            ['title' => 'Balik hotel', 'category' => 'stay'],
                            ['title' => 'Malam di Prawirotaman', 'category' => 'activity', 'to_name' => 'Prawirotaman'],
                        ],
                    ],
                    [
                        'title' => 'Prambanan & Heha Sky',
                        'activities' => [
                            ['title' => 'Florist Kota Baru', 'category' => 'shopping', 'to_name' => 'Kotabaru, Yogyakarta'],
                            ['title' => 'Candi Prambanan', 'start_time' => '14:00', 'to_name' => 'Candi Prambanan', 'estimated_cost' => 50000, 'notes' => '3,7 km (13 menit)', 'reminder_minutes' => 30],
                            ['title' => 'Lunch di Candhari Heaven', 'category' => 'food', 'start_time' => '16:00', 'to_name' => 'Candhari Heaven', 'estimated_cost' => 150000, 'notes' => '15 km (29 menit)'],
                            ['title' => 'Pictniq', 'to_name' => 'Pictniq', 'notes' => '1,6 km (6 menit)'],
                            ['title' => 'Heha Sky — citylight + dinner', 'category' => 'food', 'to_name' => 'HeHa Sky View'],
                        ],
                    ],
                    [
                        'title' => 'Pantai & Pulang',
                        'activities' => [
                            ['title' => 'Sarapan Soto Keceh Sungai Oyo', 'category' => 'food', 'to_name' => 'Soto Keceh Sungai Oyo'],
                            ['title' => 'Obelix Sea View', 'start_time' => '17:00', 'to_name' => 'Obelix Sea View', 'estimated_cost' => 30000, 'notes' => '30 km (1 jam)', 'reminder_minutes' => 60],
                            ['title' => 'Roka Ramen', 'category' => 'food', 'to_name' => 'Roka Ramen'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Labuan Bajo',
                'destination' => 'Labuan Bajo, NTT',
                'cover_emoji' => '🐉',
                'timezone' => 'Asia/Makassar',
                'budget' => 0,
                'notes' => 'Dua pilihan open trip — pilih salah satu.',
                'days' => [
                    [
                        'title' => 'Opsi 1: Open Trip Bimajinasi (1 hari)',
                        'activities' => [
                            ['title' => 'Open trip Bimajinasi 1 day', 'category' => 'activity', 'estimated_cost' => 1750000, 'notes' => 'Rp 1.750.000 / orang'],
                            ['title' => 'Pulau Padar', 'to_name' => 'Pulau Padar'],
                            ['title' => 'Pink Beach', 'to_name' => 'Pink Beach Komodo'],
                            ['title' => 'Pulau Komodo', 'to_name' => 'Pulau Komodo'],
                            ['title' => 'Pulau Kalong', 'to_name' => 'Pulau Kalong'],
                        ],
                    ],
                    [
                        'title' => 'Opsi 2: Sailing Komodo with Kusukatrip (2H)',
                        'activities' => [
                            ['title' => 'Pulau Kelor', 'to_name' => 'Pulau Kelor'],
                            ['title' => 'Pulau Manjarite', 'to_name' => 'Pulau Manjarite'],
                            ['title' => 'Taka Makassar', 'to_name' => 'Taka Makassar'],
                            ['title' => 'Pulau Sebayur', 'to_name' => 'Pulau Sebayur'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Bandung',
                'destination' => 'Bandung, Jawa Barat',
                'cover_emoji' => '⛰️',
                'timezone' => 'Asia/Jakarta',
                'budget' => 0,
                'days' => [
                    [
                        'title' => 'Lembang & Cikole',
                        'activities' => [
                            ['title' => "Gia's Grange", 'to_name' => "Gia's Grange Lembang"],
                            ['title' => 'Orchid Forest Cikole', 'to_name' => 'Orchid Forest Cikole'],
                            ['title' => 'Dusun Bambu', 'to_name' => 'Dusun Bambu'],
                            ['title' => 'Noah Park', 'to_name' => 'Noah Park Lembang'],
                            ['title' => 'Kilogram Space', 'to_name' => 'Kilogram Space Cikole'],
                            ['title' => 'Tangkal Pinus', 'to_name' => 'Tangkal Pinus Cikole'],
                            ['title' => 'Brurikam', 'notes' => 'Area Cikole'],
                            ['title' => 'Tangkuban Perahu', 'to_name' => 'Tangkuban Perahu'],
                        ],
                    ],
                    [
                        'title' => 'Ciwidey',
                        'activities' => [
                            ['title' => 'Kawah Putih', 'to_name' => 'Kawah Putih Ciwidey'],
                            ['title' => 'Sunan Ibu', 'to_name' => 'Sunan Ibu Ciwidey'],
                            ['title' => 'Situ Patenggang', 'to_name' => 'Situ Patenggang'],
                            ['title' => 'Ranca Upas', 'to_name' => 'Ranca Upas'],
                        ],
                    ],
                    [
                        'title' => 'Kota & Sekitarnya',
                        'activities' => [
                            ['title' => 'Golden Pine', 'to_name' => 'Golden Pine'],
                            ['title' => 'Lembah Dewata', 'to_name' => 'Lembah Dewata'],
                            ['title' => 'Mercusuar Cafe & Resto', 'category' => 'food', 'to_name' => 'Mercusuar Cafe & Resto'],
                            ['title' => 'NuArt Sculpture Park', 'to_name' => 'NuArt Sculpture Park'],
                            ['title' => 'Jalan Asia Afrika', 'to_name' => 'Jalan Asia Afrika Bandung'],
                            ['title' => 'Stone Garden', 'to_name' => 'Stone Garden Citatah'],
                            ['title' => 'Goa Pawon', 'to_name' => 'Goa Pawon'],
                            ['title' => 'Sanghyang Kenit', 'to_name' => 'Sanghyang Kenit'],
                            ['title' => 'Sanghyang Heuleut', 'to_name' => 'Sanghyang Heuleut'],
                            ['title' => 'Indiana Camp', 'to_name' => 'Indiana Camp'],
                            ['title' => 'Berg Puntang', 'to_name' => 'Gunung Puntang'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Bali',
                'destination' => 'Bali',
                'cover_emoji' => '🌺',
                'timezone' => 'Asia/Makassar',
                'budget' => 0,
                'days' => [
                    [
                        'title' => 'Nusa Penida (Open Trip Bimajinasi)',
                        'activities' => [
                            ['title' => 'Nusa Penida', 'category' => 'activity', 'to_name' => 'Nusa Penida'],
                        ],
                    ],
                    [
                        'title' => 'Snorkeling Menjangan',
                        'activities' => [
                            ['title' => 'Spot Cave Point', 'category' => 'activity', 'estimated_cost' => 975000, 'notes' => 'Paket Menjangan Rp 975.000'],
                            ['title' => 'Spot Coral Garden', 'category' => 'activity'],
                            ['title' => 'Pura Ganesha', 'to_name' => 'Pura Ganesha Menjangan'],
                        ],
                    ],
                    [
                        'title' => 'Wishlist Bali',
                        'activities' => [
                            ['title' => 'Nuanu Creative City', 'to_name' => 'Nuanu Creative City'],
                            ['title' => 'Nusa Dua', 'to_name' => 'Nusa Dua'],
                            ['title' => 'Kecak Uluwatu', 'to_name' => 'Pura Luhur Uluwatu'],
                            ['title' => 'Desa Penglipuran', 'to_name' => 'Desa Penglipuran'],
                            ['title' => 'Tanah Lot', 'to_name' => 'Tanah Lot'],
                            ['title' => 'Kuta', 'to_name' => 'Pantai Kuta'],
                            ['title' => 'Ubud', 'to_name' => 'Ubud'],
                            ['title' => 'GWK', 'to_name' => 'Garuda Wisnu Kencana'],
                            ['title' => 'Pantai Suluban', 'to_name' => 'Pantai Suluban'],
                            ['title' => 'Finns Beach Club', 'category' => 'activity', 'to_name' => 'Finns Beach Club'],
                            ['title' => 'Pantai Pandawa', 'to_name' => 'Pantai Pandawa'],
                            ['title' => 'Benoa', 'to_name' => 'Tanjung Benoa'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Lombok',
                'destination' => 'Lombok, NTB',
                'cover_emoji' => '🏝️',
                'timezone' => 'Asia/Makassar',
                'budget' => 0,
                'notes' => 'Guide: Reza Lombok Guide (solo) — Rp 1.500.000.',
                'days' => [
                    [
                        'title' => 'Tiga Gili',
                        'activities' => [
                            ['title' => 'Paket Reza Lombok Guide', 'category' => 'activity', 'estimated_cost' => 1500000, 'notes' => 'Solo trip'],
                            ['title' => 'Gili Trawangan', 'to_name' => 'Gili Trawangan'],
                            ['title' => 'Gili Meno', 'to_name' => 'Gili Meno'],
                            ['title' => 'Gili Air', 'to_name' => 'Gili Air'],
                        ],
                    ],
                    [
                        'title' => 'Tiu Kelep & Sembalun',
                        'activities' => [
                            ['title' => 'Air Terjun Tiu Kelep', 'to_name' => 'Air Terjun Tiu Kelep'],
                            ['title' => 'Sembalun Village', 'to_name' => 'Desa Sembalun'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Jawa Timur',
                'destination' => 'Surabaya, Jawa Timur',
                'cover_emoji' => '🌋',
                'timezone' => 'Asia/Jakarta',
                'budget' => 0,
                'notes' => 'Penginapan: Lively Hotel City Center. Dieng: belum ada open trip.',
                'days' => [
                    [
                        'title' => 'Tumpak Sewu (tgl 11–12)',
                        'activities' => [
                            ['title' => 'Open trip Tumpak Sewu — Exotic', 'category' => 'activity', 'to_name' => 'Air Terjun Tumpak Sewu', 'estimated_cost' => 415000, 'notes' => 'Every day'],
                        ],
                    ],
                    [
                        'title' => 'Bromo (tgl 13–14)',
                        'activities' => [
                            ['title' => 'Open trip Bromo — Exotic', 'category' => 'activity', 'start_time' => '21:00', 'to_name' => 'Gunung Bromo', 'estimated_cost' => 450000, 'notes' => 'Every day, 21.00–23.00 s/d 10.30–14.00', 'reminder_minutes' => 120],
                        ],
                    ],
                    [
                        'title' => 'Banyuwangi (tgl 15–16)',
                        'activities' => [
                            ['title' => 'Banyuwangi — Sahabat_Ratu.tour', 'category' => 'activity', 'to_name' => 'Banyuwangi', 'estimated_cost' => 375000],
                        ],
                    ],
                    [
                        'title' => 'Kawah Ijen & Baluran (tgl 16–17)',
                        'activities' => [
                            ['title' => 'Kawah Ijen & Baluran — Exotic', 'category' => 'activity', 'to_name' => 'Kawah Ijen', 'estimated_cost' => 415000],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Malang',
                'destination' => 'Malang, Jawa Timur',
                'cover_emoji' => '🍎',
                'timezone' => 'Asia/Jakarta',
                'budget' => 0,
                'notes' => 'Ke Tanjung Penyu naik Damri.',
                'days' => [
                    [
                        'title' => 'Wishlist Malang',
                        'activities' => [
                            ['title' => 'Lembah Tumpang Garden', 'to_name' => 'Lembah Tumpang Resort'],
                            ['title' => 'Araya Arcade Garden', 'to_name' => 'Araya Arcade'],
                            ['title' => 'Kebun Bunga Coban Talun', 'to_name' => 'Coban Talun'],
                            ['title' => 'Wisata Dusun Kuliner', 'category' => 'food', 'to_name' => 'Dusun Kuliner Malang'],
                            ['title' => 'Thana Nature Eatery', 'category' => 'food', 'to_name' => 'Thana Nature Eatery'],
                            ['title' => 'Kayutangan', 'to_name' => 'Kayutangan Heritage'],
                            ['title' => 'Calathea Garden', 'to_name' => 'Calathea Garden'],
                            ['title' => 'Tanjung Penyu', 'to_name' => 'Tanjung Penyu', 'notes' => 'Naik Damri'],
                            ['title' => 'Pantai Ngliyep', 'to_name' => 'Pantai Ngliyep Malang'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
