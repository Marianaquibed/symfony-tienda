<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    private const KEY = '_cart';
    private RequestStack $requestStack;

    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    public function getSession()
    {
        return $this->requestStack->getSession();
    }

    public function getCart(): array
    {
        return $this->getSession()->get(self::KEY, []);
    }

    public function totalItems(): int
    {
        return (int) array_sum($this->getCart());
    }

    public function add(int $id, int $quantity = 1): void
    {
        $cart = $this->getCart();
        if (!array_key_exists($id, $cart)) {
            $cart[$id] = $quantity;
        }
        $this->getSession()->set(self::KEY, $cart);
    }

    public function update(int $id, int $quantity): void
    {
        $cart = $this->getCart();

        if ($quantity <= 0) {
            unset($cart[$id]);
        } else {
            $cart[$id] = $quantity;
        }

        $this->getSession()->set(self::KEY, $cart);
    }

    public function delete(int $id): void
    {
        $cart = $this->getCart();

        if (array_key_exists($id, $cart)) {
            unset($cart[$id]);
        }

        $this->getSession()->set(self::KEY, $cart);
    }
}