<?php

namespace App\Controller;

use App\Repository\ProductRepository;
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
    private ProductRepository $repository;

    public function __construct(
        ProductsService $productsService,
        CartService $cart,
        ProductRepository $repository
    ) {
        $this->productsService = $productsService;
        $this->cart = $cart;
        $this->repository = $repository;
    }

    #[Route('/', name: 'app_cart', methods: ['GET'])]
    public function index(): Response
    {
        $products = $this->repository->getFromCart($this->cart);
        $cartItems = $this->cart->getCart();

        // Hay que añadir la cantidad de cada producto
        $items = [];
        $totalCart = 0;

        foreach ($products as $product) {
            $id = $product->getId();
            $quantity = $cartItems[$id] ?? 0;

            $item = [
                'id' => $id,
                'name' => $product->getName(),
                'price' => $product->getPrice(),
                'photo' => $product->getPhoto(),
                'quantity' => $quantity,
            ];

            // Actualizar el total
            $totalCart += $item['quantity'] * $item['price'];

            // Añadir
            $items[] = $item;
        }

        return $this->render('cart/index.html.twig', [
            'items' => $items,
            'totalCart' => $totalCart,
        ]);
    }

    #[Route('/products/update', name: 'cart_update', methods: ['PATCH'])]
    public function cart_update(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $id = (int) ($payload['id'] ?? $request->request->get('id') ?? $request->query->get('id') ?? 0);
        $quantity = (int) ($payload['quantity'] ?? $request->request->get('quantity') ?? $request->query->get('quantity') ?? 1);

        $product = $this->productsService->getProduct($id);

        if (!$product) {
            return new JsonResponse(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        $this->cart->update($id, $quantity);

        $data = $this->productsService->toCartItem($product);
        $data['quantity'] = $quantity;
        $data['totalItems'] = array_sum($this->cart->getCart());

        return new JsonResponse($data, Response::HTTP_OK);
    }

    #[Route('/delete', name: 'cart_delete', methods: ['DELETE'])]
    #[Route('/delete/{id}', name: 'cart_delete_id', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function cart_delete(Request $request, ?int $id = null): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $productId = (int) ($id ?? $payload['id'] ?? $request->request->get('id') ?? $request->query->get('id') ?? 0);

        $product = $this->productsService->getProduct($productId);

        if (!$product) {
            return new JsonResponse(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        $this->cart->delete($productId);

        $products = $this->repository->getFromCart($this->cart);
        $cartItems = $this->cart->getCart();
        $totalCart = 0;

        foreach ($products as $p) {
            $pId = $p->getId();
            $totalCart += ($cartItems[$pId] ?? 0) * $p->getPrice();
        }

        return new JsonResponse([
            'id' => $productId,
            'totalCart' => $totalCart,
            'totalItems' => array_sum($cartItems),
        ], Response::HTTP_OK);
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