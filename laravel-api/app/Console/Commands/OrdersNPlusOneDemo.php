<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Démonstration du problème N+1 (LAB 9 – étape 16) : compte les requêtes SQL
 * du même parcours « commandes → lignes → produit » en lazy puis en eager loading.
 */
#[Signature('orders:n-plus-one')]
#[Description('Compare le nombre de requêtes SQL en lazy loading et en eager loading')]
class OrdersNPlusOneDemo extends Command
{
    /**
     * Exécute les deux variantes et affiche un tableau comparatif.
     */
    public function handle(): int
    {
        // Le garde-fou preventLazyLoading (AppServiceProvider) est coupé le temps de la démo lazy
        Model::preventLazyLoading(false);
        [$lazyQueries, $lazyMs, $lines] = $this->measure(fn () => Order::all());
        Model::preventLazyLoading(! app()->isProduction());

        [$eagerQueries, $eagerMs] = $this->measure(fn () => Order::with('items.product')->get());

        $this->info("{$lines} lignes de commande parcourues.");
        $this->table(
            ['Chargement', 'Code', 'Requêtes SQL', 'Durée (ms)'],
            [
                ['lazy (N+1)', 'Order::all()', $lazyQueries, $lazyMs],
                ['eager', "Order::with('items.product')->get()", $eagerQueries, $eagerMs],
            ],
        );

        return self::SUCCESS;
    }

    /**
     * Parcourt commandes → lignes → nom du produit et renvoie [requêtes, durée en ms, lignes lues].
     *
     * @param  callable(): iterable<Order>  $loadOrders
     * @return array{0: int, 1: float, 2: int}
     */
    private function measure(callable $loadOrders): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $start = microtime(true);

        // Même parcours que dans l'énoncé : on lit le nom du produit de chaque ligne
        $lines = 0;
        foreach ($loadOrders() as $order) {
            foreach ($order->items as $item) {
                $item->product->name;
                $lines++;
            }
        }

        $durationMs = round((microtime(true) - $start) * 1000, 1);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return [$queries, $durationMs, $lines];
    }
}
