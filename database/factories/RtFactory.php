<?php

namespace Database\Factories;

use App\Models\Rt;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Rt>
 */
class RtFactory extends Factory
{
    protected $model = Rt::class;

    public function definition(): array
    {
        $nomor = (string) fake()->numberBetween(1, 99);
        $padded = str_pad($nomor, 2, '0', STR_PAD_LEFT);

        return [
            'nama_rt' => 'RT ' . $padded,
            'nama_rw' => 'RW 03',
            'kelurahan' => fake()->city(),
            'kecamatan' => fake()->city(),
            'kota' => fake()->city(),
            'provinsi' => 'D.I. Yogyakarta',
            'kode_pos' => '55223',
            'nama_ketua_rt' => fake()->name(),
            'no_hp_ketua_rt' => fake()->phoneNumber(),
            'slug' => 'rt' . $nomor . '-' . Str::random(5),
            'logo' => null,
            'status_aktif' => true,
            'keterangan' => 'Unit RT lingkungan binaan Triascend',
        ];
    }
}
