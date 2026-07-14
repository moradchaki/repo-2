<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\ProductImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(name: 'app:import:products', description: 'Import/update products from iStyle.ma Shopify API.')]
class ImportProductsCommand extends Command
{
    private const API_BASE = 'https://istyle.ma';

    private const TYPE_TO_SLUG = [
        'Mac' => 'mac',
        'iPhone' => 'iphone',
        'iPad' => 'ipad',
        'Apple Watch' => 'watch',
        'AirPods' => 'airpods',
        'Accessories' => 'accessories',
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private HttpClientInterface $httpClient,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Max products to import', '0');
        $this->addOption('page-size', null, InputOption::VALUE_REQUIRED, 'Products per API page', '250');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limit = (int) $input->getOption('limit');
        $pageSize = (int) $input->getOption('page-size');

        $io->title('Importing Products from iStyle.ma');

        $categories = $this->ensureCategories($io);
        if ($io->isVerbose()) {
            $io->info(sprintf('%d categories ready.', count($categories)));
        }

        $io->section('Fetching from Shopify API...');
        $shopifyProducts = $this->fetchAll($io, $pageSize, $limit);

        if (empty($shopifyProducts)) {
            $io->warning('No products returned.');
            return Command::SUCCESS;
        }

        $io->success(sprintf('Fetched %d products.', count($shopifyProducts)));

        $io->section('Saving to database...');
        $repo = $this->entityManager->getRepository(Product::class);
        $imageRepo = $this->entityManager->getRepository(ProductImage::class);

        $progress = $io->createProgressBar(count($shopifyProducts));
        $progress->start();

        $created = 0;
        $updated = 0;

        foreach ($shopifyProducts as $sp) {
            $sku = $sp['variants'][0]['sku'] ?? null;
            if (!$sku) {
                $progress->advance();
                continue;
            }

            $variant = $sp['variants'][0];
            $product = $repo->findOneBy(['sku' => $sku]);
            $isNew = $product === null;

            if ($isNew) {
                $product = new Product();
            }

            $product->setName($sp['title']);
            $product->setSlug($sp['handle']);
            $product->setDescription($sp['body_html'] ? strip_tags($sp['body_html']) : null);
            $product->setPrice((string) $variant['price']);
            $product->setCompareAtPrice($variant['compare_at_price'] !== null ? (string) $variant['compare_at_price'] : null);
            $product->setSku($sku);
            $product->setStock($variant['available'] ? random_int(5, 50) : 0);
            $product->setIsActive(true);

            if (!empty($sp['images'])) {
                $product->setImageUrl($sp['images'][0]['src']);
            }

            $catSlug = self::TYPE_TO_SLUG[$sp['product_type']] ?? 'accessories';
            if (isset($categories[$catSlug]) && !$product->getCategories()->contains($categories[$catSlug])) {
                $product->addCategory($categories[$catSlug]);
            }

            foreach ($product->getImages()->toArray() as $old) {
                $product->removeImage($old);
                $this->entityManager->remove($old);
            }

            foreach ($sp['images'] as $i => $img) {
                $pi = new ProductImage();
                $pi->setUrl($img['src']);
                $pi->setAlt($sp['title']);
                $pi->setPosition($i);
                $product->addImage($pi);
            }

            if ($isNew) {
                $this->entityManager->persist($product);
                $created++;
            } else {
                $updated++;
            }

            $progress->advance();
        }

        $this->entityManager->flush();
        $progress->finish();

        $io->newLine(2);
        $io->success(sprintf('Done — %d created, %d updated, %d total processed.', $created, $updated, $created + $updated));

        return Command::SUCCESS;
    }

    private function ensureCategories(SymfonyStyle $io): array
    {
        $repo = $this->entityManager->getRepository(Category::class);
        $cats = [];

        foreach (self::TYPE_TO_SLUG as $name => $slug) {
            $cat = $repo->findOneBy(['slug' => $slug]);
            if (!$cat) {
                $cat = new Category();
                $cat->setName($name);
                $cat->setSlug($slug);
                $cat->setDescription("$name products");
                $cat->setPosition(array_search($slug, array_values(self::TYPE_TO_SLUG)) + 1);
                $this->entityManager->persist($cat);
                $io->note("Created category: $name");
            }
            $cats[$slug] = $cat;
        }

        $this->entityManager->flush();
        return $cats;
    }

    private function fetchAll(SymfonyStyle $io, int $pageSize, int $limit): array
    {
        $all = [];
        $page = 1;

        do {
            $url = sprintf('%s/collections/all/products.json?limit=%d&page=%d', self::API_BASE, $pageSize, $page);

            try {
                $response = $this->httpClient->request('GET', $url, [
                    'headers' => [
                        'Accept' => 'application/json',
                        'User-Agent' => 'MacStore/1.0',
                    ],
                    'timeout' => 30,
                ]);

                if ($response->getStatusCode() !== 200) {
                    $io->error("HTTP {$response->getStatusCode()} at page $page");
                    break;
                }

                $data = $response->toArray();
                $batch = $data['products'] ?? [];

                if (empty($batch)) {
                    break;
                }

                $all = array_merge($all, $batch);
                $io->text("Page $page: +" . count($batch) . ' (total ' . count($all) . ')');

                $page++;

                if ($limit > 0 && count($all) >= $limit) {
                    $all = array_slice($all, 0, $limit);
                    break;
                }

            } catch (\Exception $e) {
                $io->error("API error at page $page: " . $e->getMessage());
                break;
            }
        } while (true);

        return $all;
    }
}
