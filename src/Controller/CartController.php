<?php

namespace App\Controller;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cart')]
class CartController extends AbstractController
{
    #[Route('', name: 'cart')]
    public function index(): Response
    {
        $cart = $this->getUser()?->getCart();

        return $this->render('pages/cart.html.twig', [
            'cart' => $cart,
        ]);
    }

    #[Route('/add/{id}', name: 'cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if (!$product->isActive() || $product->getStock() < 1) {
            $this->addFlash('error', 'This product is not available for purchase.');
            return $this->redirectToRoute('product_show', ['slug' => $product->getSlug()]);
        }

        $user = $this->getUser();
        $cart = $user->getCart();

        if (!$cart) {
            $cart = new Cart();
            $cart->setUser($user);
            $entityManager->persist($cart);
            $user->setCart($cart);
        }

        $existingItem = null;
        foreach ($cart->getItems() as $item) {
            if ($item->getProduct()->getId() === $product->getId()) {
                $existingItem = $item;
                break;
            }
        }

        $currentQty = $existingItem ? $existingItem->getQuantity() : 0;
        $requestedQty = $currentQty + 1;

        if ($requestedQty > $product->getStock()) {
            $this->addFlash('error', 'Only ' . $product->getStock() . ' item(s) available.');
            return $this->redirectToRoute('cart');
        }

        if ($existingItem) {
            $existingItem->setQuantity($requestedQty);
        } else {
            $cartItem = new CartItem();
            $cartItem->setProduct($product);
            $cartItem->setQuantity(1);
            $cartItem->setCart($cart);
            $cart->addItem($cartItem);
            $entityManager->persist($cartItem);
        }

        $entityManager->flush();

        $this->addFlash('success', '"' . $product->getName() . '" added to cart.');

        return $this->redirectToRoute('cart');
    }

    #[Route('/remove/{id}', name: 'cart_remove', methods: ['POST'])]
    public function remove(CartItem $item, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($item->getCart()->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('remove_item_' . $item->getId(), $request->request->get('_token'))) {
            $cart = $item->getCart();
            $cart->removeItem($item);
            $entityManager->remove($item);
            $entityManager->flush();

            $this->addFlash('success', 'Item removed from cart.');
        }

        return $this->redirectToRoute('cart');
    }

    #[Route('/update/{id}', name: 'cart_update', methods: ['POST'])]
    public function update(CartItem $item, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($item->getCart()->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('update_item_' . $item->getId(), $request->request->get('_token'))) {
            $quantity = (int) $request->request->get('quantity', 1);
            $product = $item->getProduct();

            if ($quantity < 1) {
                $quantity = 1;
            }

            if ($quantity > $product->getStock()) {
                $quantity = $product->getStock();
                $this->addFlash('error', 'Only ' . $product->getStock() . ' item(s) available.');
            }

            $item->setQuantity($quantity);
            $entityManager->flush();

            $this->addFlash('success', 'Cart updated.');
        }

        return $this->redirectToRoute('cart');
    }
}
