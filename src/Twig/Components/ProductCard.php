<?php

namespace App\Twig\Components;

use App\Entity\Product;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent('product_card')]
class ProductCard
{
    public ?Product $product = null;

    public string $name = 'Product';
    public string $price = '—';
    public ?string $imageUrl = null;
    public string $alt = '';
    public int $viewCount = 0;
    public int $likeCount = 0;

    public function mount(?Product $product = null, ?string $name = null, ?string $price = null, ?string $imageUrl = null, ?string $alt = null): void
    {
        if ($product) {
            $this->product = $product;
        }

        $this->name = $name ?? $this->product?->getName() ?? $this->name;
        $this->price = $price ?? ($this->product?->getPrice() ? '$' . number_format((float) $this->product->getPrice(), 0) : '') ?: $this->price;
        $this->alt = $alt ?? $this->name;
        $this->imageUrl = $imageUrl ?? $this->product?->getImageUrl() ?? (($this->product && $this->product->getImages()->count() > 0) ? $this->product->getImages()->first()->getUrl() : null);
        $this->viewCount = $this->product?->getViewCount() ?? 0;
        $this->likeCount = $this->product?->getLikeCount() ?? 0;
    }
}
