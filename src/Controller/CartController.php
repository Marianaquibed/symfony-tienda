<?php

namespace App\Controller;

use App\Service\CartService;
use App\Service\ProductsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cart')]
class CartController extends AbstractController
{
    private ProductsService $productsService;
    private CartService $cart;

    public function __construct(ProductsService $productsService, CartService $cart)
    {
        $this->productsService = $productsService;
        $this->cart = $cart;
    }

    #[Route('/{id}', name: 'cart_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function cart_get(Request $request, int $id): JsonResponse
    {
        $product = $this->productsService->getProduct($id);

        if (!$product) {
            return new JsonResponse([], Response::HTTP_NOT_FOUND);
        }

        $data = $this->productsService->toCartItem($product);
        $data['totalItems'] = array_sum($this->cart->getCart());

        return new JsonResponse($data, Response::HTTP_OK);
    }

    #[Route('/add/{id}', name: 'cart_add', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function cart_add(int $id, Request $request): JsonResponse
    {
        $product = $this->productsService->getProduct($id);

        if (!$product) {
            return new JsonResponse([], Response::HTTP_NOT_FOUND);
        }

        $this->cart->add($id, 1);

        $data = $this->productsService->toCartItem($product);
        $data['totalItems'] = array_sum($this->cart->getCart());

        return $this->json($data, Response::HTTP_CREATED, [
            'Location' => $this->generateUrl('cart_get', ['id' => $id]),
        ]);
    }
}