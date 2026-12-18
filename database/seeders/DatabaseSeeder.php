<?php
namespace Database\Seeders;
use App\Data\Catalog;
use App\Models\Sensor;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Catalog::sensors() as [$name,$category,$sku,$note]) {
            Sensor::updateOrCreate(['name'=>$name],['category'=>$category,'sku'=>$sku ?: null,'note'=>$note]);
        }
    }
}
