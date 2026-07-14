<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\ProductImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpClient\HttpClient;

#[AsCommand(
    name: 'app:products:fetch-apple',
    description: 'Fetch real Apple product data from apple.com and create products'
)]
class FetchAppleProductsCommand extends Command
{
    private int $skuCounter;
    private array $seenNames = [];

    public function __construct(
        private EntityManagerInterface $em
    ) {
        parent::__construct();
        // Find highest existing APPLE-* SKU to avoid collisions
        $conn = $this->em->getConnection();
        $result = $conn->fetchOne("SELECT sku FROM product WHERE sku LIKE 'APPLE-%' ORDER BY CAST(SUBSTRING(sku, 7) AS UNSIGNED) DESC LIMIT 1");
        $this->skuCounter = $result ? ((int) str_replace('APPLE-', '', $result) + 1) : 1000;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $http = HttpClient::create([
            'max_redirects' => 5,
            'timeout' => 30,
            'headers' => [
                'Accept' => 'text/html,application/xhtml+xml,application/json',
                'Accept-Language' => 'en-US,en;q=0.9',
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ],
        ]);

        $categories = [];
        foreach ($this->em->getRepository(Category::class)->findAll() as $cat) {
            $categories[$cat->getName()] = $cat;
        }

        $totalProducts = 0;

        // ========== 1. MAC (JSON-LD from buy pages) ==========
        $output->writeln('<info>=== Fetching Mac products ===</info>');
        $macPages = [
            ['url' => 'https://www.apple.com/shop/buy-mac/macbook-air', 'cat' => 'Mac'],
            ['url' => 'https://www.apple.com/shop/buy-mac/macbook-pro', 'cat' => 'Mac'],
            ['url' => 'https://www.apple.com/shop/buy-mac/mac-mini', 'cat' => 'Mac'],
            ['url' => 'https://www.apple.com/shop/buy-mac/imac', 'cat' => 'Mac'],
            ['url' => 'https://www.apple.com/shop/buy-mac/mac-studio', 'cat' => 'Mac'],
        ];

        foreach ($macPages as $page) {
            $data = $this->fetchPage($http, $page['url']);
            if (!$data) continue;

            $products = $this->extractJsonLd($data);
            $totalProducts += $this->persistProducts($products, $page['cat'], $categories, $output);
        }

        // ========== 2. DIGITAL-MAT API (iPad, iPhone, Watch) ==========
        $digitalMatPages = [
            ['api' => 'https://www.apple.com/shop/api/digital-mat?path=library/step0_ipad/digitalmat&fae=true', 'cat' => 'iPad', 'pageUrl' => 'https://www.apple.com/shop/buy-ipad'],
            ['api' => 'https://www.apple.com/shop/api/digital-mat?path=library/step0_iphone/digitalmat&fae=true', 'cat' => 'iPhone', 'pageUrl' => 'https://www.apple.com/shop/buy-iphone'],
            ['api' => 'https://www.apple.com/shop/api/digital-mat?path=library/step0_watch/digitalmat&fae=true', 'cat' => 'Watch', 'pageUrl' => 'https://www.apple.com/shop/buy-watch'],
        ];

        foreach ($digitalMatPages as $dmp) {
            $output->writeln(sprintf('<info>=== Fetching %s products (digital-mat API) ===</info>', $dmp['cat']));

            try {
                $response = $http->request('GET', $dmp['api']);
                $apiData = json_decode($response->getContent(), true);
                $products = $this->extractDigitalMat($apiData);

                // Also fetch hero images from the buy page
                $heroImages = $this->fetchHeroImages($http, $dmp['pageUrl']);

                foreach ($products as &$product) {
                    $nameKey = strtolower($product['name']);
                    if (isset($heroImages[$nameKey])) {
                        $product['image'] = $heroImages[$nameKey];
                    }
                }
                unset($product);

                $totalProducts += $this->persistProducts($products, $dmp['cat'], $categories, $output);
            } catch (\Exception $e) {
                $output->writeln(sprintf('<error>  Error fetching %s: %s</error>', $dmp['cat'], $e->getMessage()));
            }
        }

        // ========== 3. AIRPODS (JSON-LD from individual buy pages) ==========
        $output->writeln('<info>=== Fetching AirPods products ===</info>');
        $airpodPages = [
            'https://www.apple.com/shop/buy-airpods/airpods-4',
            'https://www.apple.com/shop/buy-airpods/airpods-pro-2',
            'https://www.apple.com/shop/buy-airpods/airpods-max',
        ];

        foreach ($airpodPages as $url) {
            $data = $this->fetchPage($http, $url);
            if (!$data) continue;

            $products = $this->extractJsonLd($data);
            // AirPods pages might return multiple offers per product
            $expanded = [];
            foreach ($products as $p) {
                $jsonLd = $this->extractJsonLdFull($data, $p['name']);
                if ($jsonLd && isset($jsonLd['offers']) && is_array($jsonLd['offers'])) {
                    foreach ($jsonLd['offers'] as $offer) {
                        $price = $offer['price'] ?? 0;
                        $sku = $offer['sku'] ?? '';
                        $expanded[] = [
                            'name' => $p['name'] . ($sku ? ' (' . str_replace(['LL/A', 'LL/A'], '', $sku) . ')' : ''),
                            'price' => (float) $price,
                            'description' => $p['description'],
                            'image' => $p['image'],
                            'sku' => $sku,
                        ];
                    }
                } else {
                    $expanded[] = $p;
                }
            }

            $totalProducts += $this->persistProducts($expanded, 'AirPods', $categories, $output);
        }

        $output->writeln(sprintf('<info>Done! Total products created: %d</info>', $totalProducts));
        return Command::SUCCESS;
    }

    private function fetchPage($http, string $url): ?string
    {
        try {
            $response = $http->request('GET', $url);
            if ($response->getStatusCode() === 200) {
                return $response->getContent();
            }
        } catch (\Exception $e) {
            // silently fail
        }
        return null;
    }

    private function extractJsonLd(string $html): array
    {
        $products = [];
        if (preg_match_all('/<script[^>]*type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches)) {
            foreach ($matches[1] as $match) {
                $data = json_decode(trim($match), true);
                if (is_array($data) && isset($data['name']) && ($data['name'] ?? '') !== 'Apple') {
                    $price = 0;
                    $sku = '';
                    if (isset($data['offers'])) {
                        $offers = $data['offers'];
                        if (is_array($offers) && isset($offers[0])) {
                            $price = (float) ($offers[0]['price'] ?? $offers[0]['lowPrice'] ?? 0);
                            $sku = $offers[0]['sku'] ?? '';
                        } else {
                            $price = (float) ($offers['price'] ?? $offers['lowPrice'] ?? 0);
                            $sku = $offers['sku'] ?? '';
                        }
                    }
                    $products[] = [
                        'name' => $data['name'],
                        'price' => $price,
                        'description' => $data['description'] ?? $data['name'],
                        'image' => $data['image'] ?? '',
                        'sku' => $sku,
                    ];
                }
            }
        }
        return $products;
    }

    private function extractJsonLdFull(string $html, string $name): ?array
    {
        if (preg_match_all('/<script[^>]*type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches)) {
            foreach ($matches[1] as $match) {
                $data = json_decode(trim($match), true);
                if (is_array($data) && isset($data['name']) && $data['name'] === $name) {
                    return $data;
                }
            }
        }
        return null;
    }

    private function extractDigitalMat(?array $apiData): array
    {
        $products = [];
        if (!$apiData || !isset($apiData['body']['digitalMat'])) {
            return $products;
        }

        foreach ($apiData['body']['digitalMat'] as $mat) {
            foreach ($mat['familyTypes'] ?? [] as $ft) {
                $name = '';
                if (isset($ft['productName'])) {
                    $name = $ft['productName'];
                } elseif (isset($ft['heroStoreCard']['headline'])) {
                    $name = preg_replace('/<[^>]+>/', ' ', $ft['heroStoreCard']['headline']);
                    $name = trim(preg_replace('/\s+/', ' ', $name));
                }

                if (empty($name)) continue;

                $price = 0;
                if (isset($ft['productPrice']['priceData']['fullPrice']['raw']['price'])) {
                    $price = (float) $ft['productPrice']['priceData']['fullPrice']['raw']['price'];
                }

                $image = '';
                // Try multiple image sources in order of preference
                $imagePaths = [
                    'heroStoreCard.cardImage.sources.0.srcSet',
                    'familyHeroImage.sources.0.srcSet',
                    'colorGallery.gallery.items.0.value.image.sources.0.srcSet',
                    'productImages.items.0.value.sources.0.srcSet',
                ];
                foreach ($imagePaths as $path) {
                    $parts = explode('.', $path);
                    $current = $ft;
                    foreach ($parts as $key) {
                        if (!is_array($current) || !isset($current[$key])) {
                            $current = null;
                            break;
                        }
                        $current = $current[$key];
                    }
                    if ($current && is_string($current)) {
                        $image = preg_replace('/\?.*$/', '', $current);
                        break;
                    }
                }

                $products[] = [
                    'name' => $name,
                    'price' => $price,
                    'description' => $name,
                    'image' => $image,
                    'sku' => $ft['basePart'] ?? '',
                ];
            }
        }

        return $products;
    }

    private function fetchHeroImages($http, string $pageUrl): array
    {
        $images = [];
        try {
            $response = $http->request('GET', $pageUrl);
            if ($response->getStatusCode() !== 200) return $images;

            $html = $response->getContent();

            // Extract from pageLevelData hero cards
            preg_match_all('/"headline":"(.*?)"/', $html, $headlines);
            preg_match_all('/"srcSet":"(https:\/\/store\.storeimages\.cdn-apple\.com[^"]+)"/', $html, $imgs);

            // Match headlines to images by position in heroCard sections
            foreach ($headlines[1] as $i => $hl) {
                $cleanName = preg_replace('/<[^>]+>/', ' ', $hl);
                $cleanName = trim(preg_replace('/\s+/', ' ', $cleanName));
                if (isset($imgs[1][$i])) {
                    $images[strtolower($cleanName)] = preg_replace('/\?.*$/', '', $imgs[1][$i]);
                }
            }
        } catch (\Exception $e) {
            // silently fail
        }
        return $images;
    }

    private function persistProducts(array $products, string $categoryName, array &$categories, OutputInterface $output): int
    {
        $count = 0;

        if (!isset($categories[$categoryName])) {
            $category = new Category();
            $category->setName($categoryName);
            $category->setSlug(strtolower($categoryName));
            $category->setDescription(sprintf('Apple %s products', $categoryName));
            $this->em->persist($category);
            $this->em->flush();
            $categories[$categoryName] = $category;
        }

        foreach ($products as $productData) {
            $name = $productData['name'];
            $nameKey = strtolower($name);

            // Skip duplicates within this run
            if (isset($this->seenNames[$nameKey])) {
                $output->writeln(sprintf('  <comment>Skip (dup): %s</comment>', $name));
                continue;
            }

            // Skip if already in DB
            $existing = $this->em->getRepository(Product::class)->findOneBy(['name' => $name]);
            if ($existing) {
                $output->writeln(sprintf('  <comment>Skip (exists): %s</comment>', $name));
                $this->seenNames[$nameKey] = true;
                continue;
            }

            $product = new Product();
            $product->setName($name);
            $product->setSlug($this->generateSlug($name));
            $product->setDescription($productData['description'] ?? $name);
            $product->setPrice((string) ($productData['price'] ?? 0));
            $sku = $productData['sku'] ?: 'APPLE-' . ($this->skuCounter++);
            // Ensure SKU uniqueness
            $existingSku = $this->em->getRepository(Product::class)->findOneBy(['sku' => $sku]);
            if ($existingSku) {
                $sku = 'APPLE-' . ($this->skuCounter++);
            }
            $product->setSku($sku);
            $product->setStock(50);
            $product->setIsActive(true);
            $product->setImageUrl($productData['image'] ?? null);
            $product->addCategory($categories[$categoryName]);

            try {
                $this->em->persist($product);
                $this->em->flush();
            } catch (\Exception $e) {
                $output->writeln(sprintf('  <error>  DB error for %s: %s</error>', $name, $e->getMessage()));
                $this->em->clear();
                continue;
            }

            $this->seenNames[$nameKey] = true;
            $count++;
            $output->writeln(sprintf('  <info>Added: %s - $%s</info>', $name, $productData['price'] ?? '0'));
        }

        return $count;
    }

    private function generateSlug(string $name): string
    {
        return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    }
}
