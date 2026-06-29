<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Table;
use App\Models\Category;
use App\Models\Product;
use App\Models\Attribute;
use App\Models\AttributeOption;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Default Users with explicit roles
        echo "Seeding Users...\n";
        $admin = User::create([
            'name' => 'Admin POS',
            'email' => 'admin@pos.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $cashier = User::create([
            'name' => 'Cashier POS',
            'email' => 'cashier@pos.com',
            'password' => Hash::make('password123'),
            'role' => 'cashier',
        ]);

        // 2. Create Tables
        echo "Seeding Tables...\n";
        $table1 = Table::create([
            'table_number' => '01',
            'qr_code_token' => 'table-01-token-secret-1234',
            'status' => 'empty'
        ]);

        $table2 = Table::create([
            'table_number' => '02',
            'qr_code_token' => 'table-02-token-secret-5678',
            'status' => 'empty'
        ]);

        $table3 = Table::create([
            'table_number' => '03',
            'qr_code_token' => 'table-03-token-secret-abcd',
            'status' => 'empty'
        ]);

        // 3. Create Categories
        echo "Seeding Categories...\n";
        $drinksCategory = Category::create([
            'name' => 'Drinks',
            'slug' => 'drinks'
        ]);

        $foodsCategory = Category::create([
            'name' => 'Foods',
            'slug' => 'foods'
        ]);

        // 4. Create Attributes
        echo "Seeding Attributes...\n";
        $sizeAttr = Attribute::create(['name' => 'Size']);
        $sugarAttr = Attribute::create(['name' => 'Sugar Level']);
        $iceAttr = Attribute::create(['name' => 'Ice Level']);
        $spicyAttr = Attribute::create(['name' => 'Spiciness']);

        // 5. Create Attribute Options
        echo "Seeding Attribute Options...\n";
        // Size Options
        $sizeRegular = AttributeOption::create([
            'attribute_id' => $sizeAttr->id,
            'option_value' => 'Regular',
            'additional_price' => 0.00
        ]);
        $sizeLarge = AttributeOption::create([
            'attribute_id' => $sizeAttr->id,
            'option_value' => 'Large',
            'additional_price' => 3000.00
        ]);

        // Sugar Options
        $sugarNormal = AttributeOption::create([
            'attribute_id' => $sugarAttr->id,
            'option_value' => 'Normal Sugar',
            'additional_price' => 0.00
        ]);
        $sugarLess = AttributeOption::create([
            'attribute_id' => $sugarAttr->id,
            'option_value' => 'Less Sugar',
            'additional_price' => 0.00
        ]);

        // Ice Options
        $iceNormal = AttributeOption::create([
            'attribute_id' => $iceAttr->id,
            'option_value' => 'Normal Ice',
            'additional_price' => 0.00
        ]);
        $iceLess = AttributeOption::create([
            'attribute_id' => $iceAttr->id,
            'option_value' => 'Less Ice',
            'additional_price' => 0.00
        ]);

        // Spiciness Options
        $spicyNot = AttributeOption::create([
            'attribute_id' => $spicyAttr->id,
            'option_value' => 'Not Spicy',
            'additional_price' => 0.00
        ]);
        $spicyMedium = AttributeOption::create([
            'attribute_id' => $spicyAttr->id,
            'option_value' => 'Medium Spicy',
            'additional_price' => 0.00
        ]);
        $spicyExtra = AttributeOption::create([
            'attribute_id' => $spicyAttr->id,
            'option_value' => 'Extra Spicy',
            'additional_price' => 1500.00
        ]);

        // 6. Create Products and attach options
        echo "Seeding Products...\n";
        // Coffee Latte
        $coffee = Product::create([
            'category_id' => $drinksCategory->id,
            'name' => 'Ice Coffee Latte',
            'description' => 'Premium espresso shot combined with chilled milk.',
            'base_price' => 18000.00,
            'image' => null,
            'is_available' => true
        ]);
        $coffee->attributeOptions()->sync([
            $sizeRegular->id,
            $sizeLarge->id,
            $sugarNormal->id,
            $sugarLess->id,
            $iceNormal->id,
            $iceLess->id
        ]);

        // Lemon Tea
        $tea = Product::create([
            'category_id' => $drinksCategory->id,
            'name' => 'Ice Lemon Tea',
            'description' => 'Refreshing black tea with fresh lemon squeeze.',
            'base_price' => 12000.00,
            'image' => null,
            'is_available' => true
        ]);
        $tea->attributeOptions()->sync([
            $sizeRegular->id,
            $sizeLarge->id,
            $sugarNormal->id,
            $sugarLess->id,
            $iceNormal->id,
            $iceLess->id
        ]);

        // Nasi Goreng
        $nasiGoreng = Product::create([
            'category_id' => $foodsCategory->id,
            'name' => 'Nasi Goreng Spesial',
            'description' => 'Indonesian fried rice served with chicken, egg, and crackers.',
            'base_price' => 22000.00,
            'image' => null,
            'is_available' => true
        ]);
        $nasiGoreng->attributeOptions()->sync([
            $spicyNot->id,
            $spicyMedium->id,
            $spicyExtra->id
        ]);

        // Mie Goreng
        $mieGoreng = Product::create([
            'category_id' => $foodsCategory->id,
            'name' => 'Mie Goreng Tek-Tek',
            'description' => 'Stir-fried noodles with fresh vegetables and egg.',
            'base_price' => 15000.00,
            'image' => null,
            'is_available' => true
        ]);
        $mieGoreng->attributeOptions()->sync([
            $spicyNot->id,
            $spicyMedium->id,
            $spicyExtra->id
        ]);

        echo "Database Seeding Completed Successfully!\n";
    }
}
