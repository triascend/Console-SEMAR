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
            'nomor_rt' => $padded,
            'nomor_rw' => '08',
            'nama_lingkungan' => 'Lingkungan RT ' . $padded,
            'kelurahan' => fake()->city(),
            'kecamatan' => fake()->city(),
            'kabupaten_kota' => fake()->city(),
            'provinsi' => 'Jawa Barat',
            'slug' => 'rt' . $nomor . '-' . Str::random(5),
            'logo' => null,
            'status_aktif' => true,
            'keterangan' => 'Unit RT lingkungan binaan Triascend',
        ];
    }
}
