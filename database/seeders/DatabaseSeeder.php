<?php

namespace Database\Seeders;

use App\Models\JenisTanaman;
use App\Models\LokasiLahan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->isiTanaman();
        $this->isiPengguna();
    }

    private function isiTanaman()
    {
        $sumber = 'Nilai contoh awal dari literatur umum budidaya (FAO EcoCrop dan panduan teknis balai penelitian). Mohon diverifikasi dan disesuaikan oleh admin sebelum dipakai untuk keputusan nyata.';

        $daftar = [
            [
                'nama' => 'Kopi Arabika',
                'slug' => 'kopi',
                'deskripsi' => 'Tumbuh baik di dataran tinggi yang sejuk dengan hujan yang cukup.',
                'suhu_min' => 15, 'suhu_max' => 24,
                'hujan_min' => 1200, 'hujan_max' => 2500,
                'elevasi_min' => 800, 'elevasi_max' => 2000,
                'ph_min' => 5.5, 'ph_max' => 6.5,
                'elevasi_mutlak_maks' => null,
                'hujan_harian_ideal' => 20, 'hujan_harian_maks' => 50,
            ],
            [
                'nama' => 'Teh',
                'slug' => 'teh',
                'deskripsi' => 'Cocok di dataran tinggi yang sejuk, lembap, dan sering berkabut.',
                'suhu_min' => 13, 'suhu_max' => 25,
                'hujan_min' => 1500, 'hujan_max' => 3500,
                'elevasi_min' => 600, 'elevasi_max' => 2000,
                'ph_min' => 4.5, 'ph_max' => 5.6,
                'elevasi_mutlak_maks' => null,
                'hujan_harian_ideal' => 25, 'hujan_harian_maks' => 60,
            ],
            [
                'nama' => 'Mangrove',
                'slug' => 'mangrove',
                'deskripsi' => 'Hidup di pesisir dan membantu melindungi garis pantai.',
                'suhu_min' => 20, 'suhu_max' => 34,
                'hujan_min' => 1000, 'hujan_max' => 3500,
                'elevasi_min' => 0, 'elevasi_max' => 5,
                'ph_min' => 6.0, 'ph_max' => 8.0,
                'elevasi_mutlak_maks' => 10,
                'hujan_harian_ideal' => 40, 'hujan_harian_maks' => 100,
            ],
        ];

        foreach ($daftar as $item) {
            $item['sumber'] = $sumber;
            JenisTanaman::firstOrCreate(['slug' => $item['slug']], $item);
        }
    }

    private function isiPengguna()
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@plantion.test'],
            ['name' => 'Admin PLANTion', 'password' => Hash::make('admin12345')]
        );
        $admin->role = 'admin';
        $admin->save();

        $petani = User::firstOrCreate(
            ['email' => 'petani@plantion.test'],
            ['name' => 'Petani Contoh', 'password' => Hash::make('password123')]
        );

        LokasiLahan::firstOrCreate(
            ['user_id' => $petani->id, 'nama_lahan' => 'Kebun Pangalengan'],
            [
                'lokasi' => 'Pangalengan, Kabupaten Bandung, Jawa Barat',
                'luas' => 2.5,
                'latitude' => -7.1853000,
                'longitude' => 107.5659000,
                'ph_tanah' => 5.8,
            ]
        );
    }
}
