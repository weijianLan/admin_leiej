<?php

namespace app\common\repositories\store;

use app\common\model\store\PromotionAlbum;
use app\common\model\store\PromotionAlbumProduct;
use app\common\model\store\product\Product;
use think\exception\ValidateException;
use think\facade\Db;

class PromotionAlbumRepository
{
    public function getList(int $page, int $limit): array
    {
        $query = PromotionAlbum::order('sort DESC,album_id DESC');
        $count = $query->count();
        $list = $query->page($page, $limit)->select()->toArray();
        $albumIds = array_column($list, 'album_id');
        $productCounts = [];
        if ($albumIds) {
            $counts = PromotionAlbumProduct::whereIn('album_id', $albumIds)
                ->field('album_id,COUNT(*) AS product_count')
                ->group('album_id')
                ->select()
                ->toArray();
            foreach ($counts as $row) {
                $productCounts[$row['album_id']] = (int)$row['product_count'];
            }
        }
        foreach ($list as &$album) {
            $album['product_count'] = $productCounts[$album['album_id']] ?? 0;
        }
        unset($album);
        return compact('count', 'list');
    }

    public function create(array $data)
    {
        return PromotionAlbum::create($this->validateAlbumData($data));
    }

    public function update(int $albumId, array $data): int
    {
        $this->getAlbumOrFail($albumId);
        return PromotionAlbum::where('album_id', $albumId)->update($this->validateAlbumData($data));
    }

    public function delete(int $albumId): void
    {
        $this->getAlbumOrFail($albumId);
        Db::transaction(function () use ($albumId) {
            PromotionAlbumProduct::where('album_id', $albumId)->delete();
            PromotionAlbum::where('album_id', $albumId)->delete();
        });
    }

    public function getProducts(int $albumId): array
    {
        $this->getAlbumOrFail($albumId);
        $relations = PromotionAlbumProduct::where('album_id', $albumId)
            ->order('sort ASC,album_product_id ASC')
            ->select()
            ->toArray();
        $productIds = array_column($relations, 'product_id');
        $productMap = [];
        if ($productIds) {
            $products = Product::withTrashed()->whereIn('product_id', $productIds)
                ->field('product_id,store_name,store_name_english,store_name_spanish,image,price,stock')
                ->select()
                ->toArray();
            foreach ($products as $product) {
                $productMap[$product['product_id']] = $product;
            }
        }

        $list = [];
        foreach ($relations as $relation) {
            $productId = (int)$relation['product_id'];
            if (!isset($productMap[$productId])) continue;
            $list[] = array_merge($productMap[$productId], [
                'album_product_id' => (int)$relation['album_product_id'],
                'sort' => (int)$relation['sort'],
            ]);
        }
        return ['list' => $list];
    }

    public function searchProducts(string $keyword, int $page, int $limit): array
    {
        $query = Product::where('is_del', 0);
        if ($keyword !== '') {
            $query->where(function ($query) use ($keyword) {
                $query->whereLike('store_name|store_name_english|store_name_spanish', '%' . $keyword . '%');
                if (ctype_digit($keyword)) {
                    $query->whereOr('product_id', (int)$keyword);
                }
            });
        }
        $count = $query->count();
        $list = $query->field('product_id,store_name,store_name_english,store_name_spanish,image,price,stock')
            ->order('product_id DESC')
            ->page($page, $limit)
            ->select();
        return compact('count', 'list');
    }

    public function saveProducts(int $albumId, array $products): void
    {
        $this->getAlbumOrFail($albumId);
        $normalized = [];
        $seen = [];
        foreach ($products as $product) {
            $productId = (int)($product['product_id'] ?? 0);
            if ($productId <= 0) {
                throw new ValidateException('商品参数无效');
            }
            if (isset($seen[$productId])) continue;
            $seen[$productId] = true;
            $normalized[] = [
                'album_id' => $albumId,
                'product_id' => $productId,
                'sort' => (int)($product['sort'] ?? 0),
            ];
        }

        if ($normalized) {
            $validIds = Product::whereIn('product_id', array_column($normalized, 'product_id'))
                ->where('is_del', 0)
                ->column('product_id');
            if (count($validIds) !== count($normalized)) {
                throw new ValidateException('部分商品不存在或已删除，请刷新后重试');
            }
        }

        Db::transaction(function () use ($albumId, $normalized) {
            PromotionAlbumProduct::where('album_id', $albumId)->delete();
            if ($normalized) {
                PromotionAlbumProduct::insertAll($normalized);
            }
        });
    }

    public function getVisibleAlbums(string $lang): array
    {
        $albums = PromotionAlbum::where('status', 1)
            ->field('album_id,title,title_english,title_spanish,sort')
            ->order('sort DESC,album_id DESC')
            ->select()
            ->toArray();
        $albumIds = array_column($albums, 'album_id');
        $productsByAlbum = [];
        if ($albumIds) {
            $relations = PromotionAlbumProduct::whereIn('album_id', $albumIds)
                ->order('album_id ASC,sort ASC,album_product_id ASC')
                ->select()
                ->toArray();
            $productIds = array_values(array_unique(array_column($relations, 'product_id')));
            $productMap = [];
            if ($productIds) {
                $products = Product::whereIn('product_id', $productIds)
                    ->where('is_show', 1)
                    ->where('status', 1)
                    ->where('is_used', 1)
                    ->where('mer_status', 1)
                    ->field('product_id,store_name,store_name_english,store_name_spanish,image,price,ot_price,sales,stock,unit_name,unit_name_english,unit_name_spanish,product_type')
                    ->select()
                    ->toArray();
                foreach ($products as $product) {
                    $productMap[$product['product_id']] = $product;
                }
            }

            foreach ($relations as $relation) {
                $albumId = (int)$relation['album_id'];
                $productId = (int)$relation['product_id'];
                if (!isset($productMap[$productId])) continue;
                $product = $productMap[$productId];
                $nameField = $lang === 'english' ? 'store_name_english' : ($lang === 'spanish' ? 'store_name_spanish' : 'store_name');
                $unitField = $lang === 'english' ? 'unit_name_english' : ($lang === 'spanish' ? 'unit_name_spanish' : 'unit_name');
                $product['store_name'] = $product[$nameField] ?: $product['store_name'];
                $product['unit_name'] = $product[$unitField] ?: $product['unit_name'];
                $product['album_sort'] = (int)$relation['sort'];
                $productsByAlbum[$albumId][] = $product;
            }
        }

        foreach ($albums as &$album) {
            $localizedTitle = $lang === 'english'
                ? ($album['title_english'] ?: $album['title'])
                : ($lang === 'spanish' ? ($album['title_spanish'] ?: $album['title']) : $album['title']);
            $album['localized_title'] = $localizedTitle;
            $album['products'] = $productsByAlbum[(int)$album['album_id']] ?? [];
        }
        unset($album);
        return $albums;
    }

    private function getAlbumOrFail(int $albumId): PromotionAlbum
    {
        $album = PromotionAlbum::where('album_id', $albumId)->find();
        if (!$album) {
            throw new ValidateException('推广专辑不存在');
        }
        return $album;
    }

    private function validateAlbumData(array $data): array
    {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new ValidateException('请填写专辑中文标题');
        }
        return [
            'title' => $title,
            'title_english' => trim((string)($data['title_english'] ?? '')),
            'title_spanish' => trim((string)($data['title_spanish'] ?? '')),
            'sort' => (int)($data['sort'] ?? 0),
            'status' => (int)($data['status'] ?? 1) === 1 ? 1 : 0,
        ];
    }
}
