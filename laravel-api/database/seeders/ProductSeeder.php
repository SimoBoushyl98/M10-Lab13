<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Insère 24 produits répartis en catégories, soit 3 pages de résultats
 * pour tester la pagination, les filtres (nom, prix) et le tri.
 */
class ProductSeeder extends Seeder
{
    /**
     * Catalogue de démonstration : [nom, description, prix en MAD, quantité, catégorie].
     *
     * @var list<array{0: string, 1: string, 2: float, 3: int, 4: string}>
     */
    private const PRODUCTS = [
        ['Ordinateur portable Lenovo', 'Intel Core i7, 16 Go RAM, SSD 512 Go', 8500.00, 10, 'Informatique'],
        ['Lenovo ThinkPad X1 Carbon', 'Intel Core Ultra 7, 32 Go RAM, écran 14"', 16900.00, 4, 'Informatique'],
        ['Lenovo IdeaPad Slim 3', 'AMD Ryzen 5, 8 Go RAM, SSD 256 Go', 5200.00, 18, 'Informatique'],
        ['Lenovo Tab M10', 'Tablette 10,1", 4 Go RAM, 64 Go', 1890.00, 25, 'Informatique'],
        ['MacBook Air M3', 'Puce Apple M3, 16 Go, SSD 512 Go', 14500.00, 6, 'Informatique'],
        ['Dell XPS 13', 'Intel Core i7, 16 Go RAM, écran OLED', 13200.00, 5, 'Informatique'],
        ['HP Pavilion 15', 'Intel Core i5, 8 Go RAM, SSD 512 Go', 6400.00, 12, 'Informatique'],
        ['Écran Samsung 27"', 'Moniteur QHD 165 Hz', 2700.00, 14, 'Informatique'],
        ['Samsung Galaxy S24', '256 Go, 8 Go RAM, 5G', 9800.00, 20, 'Téléphonie'],
        ['iPhone 15', '128 Go, puce A16 Bionic', 10500.00, 15, 'Téléphonie'],
        ['Xiaomi Redmi Note 13', '256 Go, 8 Go RAM', 2600.00, 40, 'Téléphonie'],
        ['Google Pixel 8', '128 Go, appareil photo 50 Mpx', 7900.00, 9, 'Téléphonie'],
        ['Oppo Reno 11', '256 Go, charge rapide 67 W', 4300.00, 22, 'Téléphonie'],
        ['Casque Sony WH-1000XM5', 'Casque Bluetooth à réduction de bruit', 3290.00, 30, 'Audio'],
        ['AirPods Pro 2', 'Écouteurs sans fil avec boîtier MagSafe', 2790.00, 35, 'Audio'],
        ['Enceinte JBL Flip 6', 'Enceinte Bluetooth étanche IP67', 1290.00, 50, 'Audio'],
        ['Barre de son Samsung', 'Barre de son 2.1 avec caisson', 2490.00, 8, 'Audio'],
        ['Écouteurs Jabra Elite 4', 'Écouteurs sans fil ANC', 990.00, 45, 'Audio'],
        ['Souris Logitech MX Master 3S', 'Souris sans fil ergonomique', 1090.00, 60, 'Accessoires'],
        ['Clavier Logitech K380', 'Clavier Bluetooth multi-appareils', 450.00, 80, 'Accessoires'],
        ['Disque SSD Samsung 1 To', 'SSD externe USB-C', 1350.00, 33, 'Accessoires'],
        ['Chargeur Anker 65 W', 'Chargeur USB-C GaN', 390.00, 100, 'Accessoires'],
        ['Webcam Logitech C920', 'Webcam Full HD 1080p', 790.00, 27, 'Accessoires'],
        // Même prix que le clavier K380 : illustre le départage par quantité (?sort=price,quantity)
        ['Hub USB-C Ugreen', 'Hub 7 ports HDMI, USB-A, lecteur SD', 450.00, 0, 'Accessoires'],
    ];

    /**
     * updateOrCreate sur le nom rend le seeder ré-exécutable sans doublons.
     */
    public function run(): void
    {
        // Correspondance nom de catégorie → id, en une seule requête
        $categoryIds = Category::query()->pluck('id', 'name');

        foreach (self::PRODUCTS as [$name, $description, $price, $quantity, $category]) {
            Product::updateOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'price' => $price,
                    'quantity' => $quantity,
                    'category_id' => $categoryIds[$category] ?? null,
                ],
            );
        }
    }
}
