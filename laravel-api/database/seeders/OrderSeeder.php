<?php

namespace Database\Seeders;

use App\Actions\ChangeOrderStatus;
use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Passe 10 commandes de démonstration avec la même logique que l'API (PlaceOrder) :
 * le stock des produits baisse et les totaux sont calculés comme en production.
 */
class OrderSeeder extends Seeder
{
    /**
     * [e-mail du client, [[nom du produit, quantité], …], statut final].
     *
     * @var list<array{0: string, 1: list<array{0: string, 1: int}>, 2: OrderStatus}>
     */
    private const ORDERS = [
        ['yasmine.elamrani@example.com', [['Ordinateur portable Lenovo', 1], ['Souris Logitech MX Master 3S', 1]], OrderStatus::Shipped],
        ['yasmine.elamrani@example.com', [['AirPods Pro 2', 1]], OrderStatus::Paid],
        ['karim.benali@example.com', [['Samsung Galaxy S24', 1], ['Chargeur Anker 65 W', 2]], OrderStatus::Paid],
        ['salma.ouazzani@example.com', [['MacBook Air M3', 1], ['Disque SSD Samsung 1 To', 1], ['Hub USB-C Ugreen', 0]], OrderStatus::Pending],
        ['omar.tazi@example.com', [['Casque Sony WH-1000XM5', 1]], OrderStatus::Cancelled],
        ['nadia.alaoui@example.com', [['iPhone 15', 1], ['Enceinte JBL Flip 6', 1]], OrderStatus::Shipped],
        ['youssef.chraibi@example.com', [['Clavier Logitech K380', 3], ['Webcam Logitech C920', 3]], OrderStatus::Pending],
        ['imane.berrada@example.com', [['Écran Samsung 27"', 2]], OrderStatus::Paid],
        ['mehdi.squalli@example.com', [['Xiaomi Redmi Note 13', 2], ['Écouteurs Jabra Elite 4', 2]], OrderStatus::Pending],
        ['karim.benali@example.com', [['Dell XPS 13', 1]], OrderStatus::Shipped],
    ];

    /**
     * Ne s'exécute que sur une table orders vide : relancer db:seed ne repasse pas les commandes
     * (et ne baisse donc pas le stock une seconde fois).
     */
    public function run(PlaceOrder $placeOrder, ChangeOrderStatus $changeStatus): void
    {
        if (Order::query()->exists()) {
            return;
        }

        // Correspondances nom → id et e-mail → id, chargées une seule fois
        $productIds = Product::query()->pluck('id', 'name');
        $clientIds = Client::query()->pluck('id', 'email');

        foreach (self::ORDERS as [$email, $lines, $status]) {
            // Les lignes à quantité 0 sont ignorées (le Hub USB-C est en rupture de stock)
            $items = collect($lines)
                ->filter(fn (array $line): bool => $line[1] > 0)
                ->map(fn (array $line): array => ['product_id' => $productIds[$line[0]], 'quantity' => $line[1]])
                ->values()
                ->all();

            $order = $placeOrder->handle($clientIds[$email], $items);

            // Suivre le cycle de vie réel : pending → paid → shipped
            if ($status === OrderStatus::Shipped) {
                $changeStatus->handle($order, OrderStatus::Paid);
            }

            if ($status !== OrderStatus::Pending) {
                $changeStatus->handle($order, $status);
            }
        }
    }
}
