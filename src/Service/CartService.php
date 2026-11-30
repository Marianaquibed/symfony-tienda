<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    public const SESSION_KEY = 'cart';

    private RequestStack $requestStack;
    private ProductsService $productsService;

    public function __construct(RequestStack $requestStack, ProductsService $productsService)
    {
        $this->requestStack = $requestStack;
        $this->productsService = $productsService;
    }

    private function getSessionItems(): array
    {
        $session = $this->requestStack->getSession();
        return $session->get(self::SESSION_KEY, []);
    }

    private function saveSessionItems(array $items): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $items);
    }

    public function addProduct(int $id, int $quantity = 1): array
    {
        $items = $this->getSessionItems();

        if (!isset($items[$id])) {
            $items[$id] = 0;
        }
        $items[$id] += max(1, $quantity);

        $this->saveSessionItems($items);

        return $this->getCartData();
    }

    public function getCartData(): array
    {
        $sessionItems = $this->getSessionItems();
        $detailedItems = [];
        $totalItems = 0;
        $totalPrice = 0.0;

        foreach ($sessionItems as $id => $quantity) {
            $product = $this->productsService->getProduct((int) $id);
            if (!$product) {
                continue;
            }

            $price = (float) $product->getPrice();
            $subtotal = $price * $quantity;

            $detailedItems[] = [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'price' => $price,
                'photo' => $product->getPhoto(),
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ];

            $totalItems += $quantity;
            $totalPrice += $subtotal;
        }

        return [
            'items' => $detailedItems,
            'totalItems' => $totalItems,
            'totalPrice' => round($totalPrice, 2),
        ];
    }
}