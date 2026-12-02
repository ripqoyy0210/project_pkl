<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LoketStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['employee_name' => 'Ayu Widiyarti', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Anisa Dyah Ayu Anggraini', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Devi Kumala Sari', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Evi Sulistyowati', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Ari Juniardi', 'status_loket' => 'O-Ranger Mobile'],
            ['employee_name' => 'Dya Ana Pamartha', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Zidan Nur Firdaus', 'status_loket' => 'O-Ranger Mobile'],
            ['employee_name' => 'Erlina', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Tri Agustin', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Rency Maulida Mesty Hanifa', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Toko Lily 585000143', 'status_loket' => 'O-Ranger Mobile'],
            ['employee_name' => 'Varikhna Safara', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Aini Natasya', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Anisa Dyah Ayu Anggraini', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Heru Cakra Santosa', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Firman Agualiawan', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Mohammad Jafar Shidiq', 'status_loket' => 'O-Ranger Mawar'],
            ['employee_name' => 'Imam Kusmianto', 'status_loket' => 'O-Ranger Mawar'],
        ];

        foreach ($data as $item) {
            \App\Models\LoketStatus::updateOrCreate(
                ['employee_name' => $item['employee_name']],
                ['status_loket' => $item['status_loket']]
            );
        }
    }
}
