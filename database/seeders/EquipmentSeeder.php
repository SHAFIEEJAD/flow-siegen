<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Seed starter equipment for the FLOW Siegen prototype inventory.
     */
    public function run(): void
    {
        collect([
            ['name' => '3D Printer 01', 'type' => '3D printer', 'model' => 'Prusa i3 MK3S+', 'location' => 'FabLab Bus'],
            ['name' => '3D Printer 02', 'type' => '3D printer', 'model' => 'Prusa i3 MK3S+', 'location' => 'FabLab Bus'],
            ['name' => '3D Printer 03', 'type' => '3D printer', 'model' => 'Prusa i3 MK3S+', 'location' => 'FabLab Bus'],
            ['name' => '3D Printer 04', 'type' => '3D printer', 'model' => 'Prusa i3 MK3S+', 'location' => 'FabLab Bus'],
            ['name' => '3D Printer 05', 'type' => '3D printer', 'model' => 'Ultimaker 2+', 'location' => 'FabLab Bus'],
            ['name' => '3D Printer 06', 'type' => '3D printer', 'model' => 'Ultimaker 2+', 'location' => 'FabLab Bus'],
            ['name' => 'Arduino Kit 01', 'type' => 'Arduino kit', 'model' => 'Arduino Starter Kit', 'location' => 'Electronics box'],
            ['name' => 'Arduino Kit 02', 'type' => 'Arduino kit', 'model' => 'Arduino Starter Kit', 'location' => 'Electronics box'],
            ['name' => 'Laser Engraver 01', 'type' => 'Laser engraver', 'model' => 'Portable diode laser', 'location' => 'FabLab Bus'],
        ])->each(fn (array $equipment) => Equipment::updateOrCreate([
            'name' => $equipment['name'],
        ], [
            ...$equipment,
            'status' => 'available',
        ]));
    }
}
