<?php

namespace app\controller\api;

use app\common\repositories\article\ArticleRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\store\StoreCategoryRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use crmeb\basic\BaseController;
use Exception;
use Symfony\Component\HttpFoundation\Request;

class Sitemap extends BaseController
{
    // 网站基础URL
    protected $baseUrl = 'https://www.leiej.com';
    protected $adminUrl = 'https://admin.leiej.com';

    // Vue前端静态页面路由
    protected $staticPages = [
        ['path' => '/', 'changefreq' => 'daily', 'priority' => 1.0, 'name' => 'Inicio'],
        ['path' => '/goods_list?type=best', 'changefreq' => 'daily', 'priority' => 0.9, 'name' => 'Featured'],
        ['path' => '/goods_list?type=hot', 'changefreq' => 'daily', 'priority' => 0.9, 'name' => 'Hot Deals'],
        ['path' => '/goods_cate', 'changefreq' => 'daily', 'priority' => 0.8, 'name' => 'All Products'],
        ['path' => '/shop_street', 'changefreq' => 'daily', 'priority' => 0.8, 'name' => 'Stores'],
        ['path' => '/news_detail', 'changefreq' => 'daily', 'priority' => 0.7, 'name' => 'Help Center'],
    ];

    public function __construct()
    {
        // 自动获取网站域名
        $this->baseUrl = "https://www.leiej.com";
    }

    public function generate()
    {
        try {
            $xmlContent = $this->generateFullSitemap();
            $filePath = public_path() . '/sitemap.xml';
            file_put_contents($filePath, $xmlContent);

            // 生成商品 Feed
            $feedContent = $this->generateFullMerchantFeed();
            $feedPath = public_path() . '/merchant-feed.xml';
            file_put_contents($feedPath, $feedContent);


            $data = [
                'file_path' => $filePath,
                'file_size' => filesize($filePath),
                'url_count' => $this->countUrlsInXml($xmlContent),
                'product_url_count' => $this->countItemsInFeed($feedContent),
                'access_url' => $this->adminUrl . '/sitemap.xml'
            ];

            return app('json')->success('站点地图文件已生成', $data);
        } catch (\Exception $e) {
            return app('json')->fail('生成失败: ' . $e->getMessage());
        }
    }

    public function index()
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo $this->generateFullSitemap();
    }

    protected function generateFullSitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;
        $static = $this->generateStaticPages();
        $xml .= $static;
        $category = $this->generateGoodsCategoryUrls();
        $xml .= $category;
        $stores = $this->generateStoreUrls();
        $xml .= $stores;
        $goods = $this->generateGoodsDetailUrls();
        $xml .= $goods;
        $articles = $this->generateArticleUrls();
        $xml .= $articles;
        $storeCats = $this->generateStoreCategoryUrls();
        $xml .= $storeCats;
        $counts['static'] = substr_count($static, '<url>');
        $counts['categories'] = substr_count($category, '<url>');
        $counts['stores'] = substr_count($stores, '<url>');
        $counts['goods'] = substr_count($goods, '<url>');
        $counts['articles'] = substr_count($articles, '<url>');
        $counts['store_categories'] = substr_count($storeCats, '<url>');
        $dat = json_encode($counts);
        $fi = fopen("siteMapLog.txt",'a+');
        fwrite($fi,date("Y-m-d H:i:s").' : '.$dat. "\r\n");
        fclose($fi);
        $xml .= '</urlset>';
        return $xml;
    }

    protected function countUrlsInXml($xmlContent)
    {
        return substr_count($xmlContent, '<url>');
    }
/*
    protected function generateFullSitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        // 1. 添加Vue静态页面
        $xml .= $this->generateStaticPages();

        // 2. 添加产品分类页面
        $xml .= $this->generateGoodsCategoryUrls();

        // 3. 添加店铺页面
        $xml .= $this->generateStoreUrls();

        // 4. 添加产品详情页面
        $xml .= $this->generateGoodsDetailUrls();

        // 5. 添加文章详情页面
        $xml .= $this->generateArticleUrls();

        // 6. 添加店铺分类页面
        $xml .= $this->generateStoreCategoryUrls();

        $xml .= '</urlset>';

        return $xml;
    }
    */

    /**
     * 生成主站点地图
     */
/*    public function index()
    {
        // 设置XML响应头
        header('Content-Type: application/xml; charset=utf-8');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        // 1. 添加Vue静态页面
        $xml .= $this->generateStaticPages();

        // 2. 添加产品分类页面
        $xml .= $this->generateGoodsCategoryUrls();

        // 3. 添加店铺页面
        $xml .= $this->generateStoreUrls();

        // 4. 添加产品详情页面
        $xml .= $this->generateGoodsDetailUrls();

        // 5. 添加文章详情页面
        $xml .= $this->generateArticleUrls();

        // 6. 添加店铺分类页面（店铺内分类）
        $xml .= $this->generateStoreCategoryUrls();

        $xml .= '</urlset>';
        return $xml;
        //return Response::create($xml, 'xml', 200);
    }*/

    /**
     * 生成并保存商品 Feed 静态文件
     * 访问路径：/admin/sitemap/generate-merchant-feed
     */
    public function generateMerchantFeed()
    {
        try {
            $xmlContent = $this->generateFullMerchantFeed();
            $filePath = public_path() . '/merchant-feed.xml';
            $result = file_put_contents($filePath, $xmlContent);

            if ($result === false) {
                return app('json')->fail('商品 Feed 保存失败，请检查目录权限');
            }

            $data = [
                'file_path' => $filePath,
                'file_size' => filesize($filePath),
                'item_count' => $this->countItemsInFeed($xmlContent),
                'access_url' => $this->adminUrl . '/merchant-feed.xml'
            ];

            return app('json')->success('商品 Feed 文件已生成', $data);
        } catch (\Exception $e) {
            return app('json')->fail('生成失败: ' . $e->getMessage());
        }
    }

    /**
     * 动态输出商品 Feed XML（供 Google Merchant Center 抓取）
     * 访问路径：/merchant-feed.xml
     */
    public function merchantFeed()
    {
        header('Content-Type: application/xml; charset=utf-8');
        return $this->generateFullMerchantFeed();
    }

    /**
     * 生成完整的商品 Feed XML（RSS 2.0 + Google 扩展）
     */
    protected function generateFullMerchantFeed()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<rss xmlns:g="http://base.google.com/ns/1.0" version="2.0">' . PHP_EOL;
        $xml .= '  <channel>' . PHP_EOL;
        $xml .= '    <title>' . htmlspecialchars('LEIEJ TECHNOLOGY') . '</title>' . PHP_EOL;
        $xml .= '    <link>' . htmlspecialchars($this->baseUrl) . '</link>' . PHP_EOL;
        $xml .= '    <description>Product feed for Google Merchant Center</description>' . PHP_EOL;

        try {
            $goodsList = app()->make(ProductRepository::class)->getProductAllList();

            $cate = app()->make(StoreCategoryRepository::class);
            foreach ($goodsList as $goods) {
                // 商品链接
                $titleForUrl = $this->formatTitleForUrl($goods['store_name']);
                $productUrl = $this->baseUrl . '/goods_detail/' . $goods['product_id'] . '/' . $titleForUrl;

                // 价格
                $price = isset($goods['price']) ? floatval($goods['price']) : 0.00;
                $priceWithCurrency = number_format($price, 2) . ' MXN';

                // 库存状态
                $stock = isset($goods['stock']) ? intval($goods['stock']) : 0;
                $availability = $stock > 0 ? 'in stock' : 'out of stock';

                // 图片
                $imageLink = isset($goods['image']) ? $goods['image'] : '';

                // 描述
                $description = isset($goods['description']) ? strip_tags($goods['description']) : '';
                $description = mb_substr($description, 0, 500, 'utf-8');

                // 语言
                $language = 'es';

                // 分类（请替换为正确的 Google 类别 ID 或自定义类型）
                // 这里以自定义类型为例，从数据库获取分类名称
                $productType = $cate->getIdPathCateName($goods['cate_id']) ?? ''; // 假设有 category_name 字段
                // 或者映射到 Google 类别 ID
                $googleCategory = ''; // 需要实现映射函数

                $xml .= '    <item>' . PHP_EOL;
                $xml .= '      <g:id>' . htmlspecialchars($goods['product_id']) . '</g:id>' . PHP_EOL;
                $xml .= '      <title>' . htmlspecialchars($goods['store_name']) . '</title>' . PHP_EOL;
                $xml .= '      <link>' . htmlspecialchars($productUrl) . '</link>' . PHP_EOL;
                $xml .= '      <description>' . htmlspecialchars($description) . '</description>' . PHP_EOL;
                $xml .= '      <g:price>' . htmlspecialchars($priceWithCurrency) . '</g:price>' . PHP_EOL;
                //$xml .= '      <g:link>' . htmlspecialchars($this->baseUrl.'/goods_detail/'. $goods['product_id']) . '</g:link>' . PHP_EOL;
                $xml .= '      <g:availability>' . htmlspecialchars($availability) . '</g:availability>' . PHP_EOL;
                if (!empty($imageLink)) {
                    $xml .= '      <g:image_link>' . htmlspecialchars($imageLink) . '</g:image_link>' . PHP_EOL;
                }
                $xml .= '      <g:store_code>' . htmlspecialchars('LEIEJ TECHNOLOGY') . '</g:store_code>' . PHP_EOL;
                $xml .= '      <g:condition>new</g:condition>' . PHP_EOL;
                //$xml .= '      <g:language>' . htmlspecialchars($language) . '</g:language>' . PHP_EOL;
                $xml .= '      <g:shipping>'. PHP_EOL;
                $xml .= '      <g:country>MX</g:country>'. PHP_EOL;
                $xml .= '      <g:service>estándar</g:service>'. PHP_EOL;
                $xml .= '      <g:price>' . htmlspecialchars($priceWithCurrency) . '</g:price>' . PHP_EOL;
                $xml .= '      </g:shipping>'. PHP_EOL;

                if (!empty($productType)) {
                    $xml .= '      <g:product_type>' . htmlspecialchars($productType) . '</g:product_type>' . PHP_EOL;
                }
                if (!empty($googleCategory)) {
                    $xml .= '      <g:google_product_category>' . htmlspecialchars($googleCategory) . '</g:google_product_category>' . PHP_EOL;
                }

                $xml .= '    </item>' . PHP_EOL;
            }
        } catch (\Exception $e) {
            // 记录日志，不要直接输出错误字符串
            \think\facade\Log::error('Feed 生成失败：' . $e->getMessage());
            $xml .= '    <item><error>Feed generation failed</error></item>' . PHP_EOL;
        }

        $xml .= '  </channel>' . PHP_EOL;
        $xml .= '</rss>' . PHP_EOL;

        return $xml;
    }

    /**
     * 统计 Feed 中的商品数量
     */
    protected function countItemsInFeed($xmlContent)
    {
        return substr_count($xmlContent, '<item>');
    }

    /**
     * 清理标题，用于URL（保持不变）
     */
    protected function formatTitleForUrl($title)
    {
        $title = preg_replace('/[^\x{4e00}-\x{9fa5}a-zA-Z0-9\-]/u', '-', $title);
        $title = preg_replace('/-+/', '-', $title);
        $title = trim($title, '-');
        if (mb_strlen($title) > 100) {
            $title = mb_substr($title, 0, 100);
        }
        return urlencode($title);
    }

    /**
     * 生成站点地图索引（如果URL过多需要分页）
     */
    public function sitemapIndex()
    {
        header('Content-Type: application/xml; charset=utf-8');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        $lastmod = date('Y-m-d');
        $sitemaps = [
            ['loc' => $this->adminUrl . '/sitemap.xml', 'lastmod' => $lastmod],
            ['loc' => $this->adminUrl . '/sitemap/goods.xml', 'lastmod' => $lastmod],
            ['loc' => $this->adminUrl . '/sitemap/stores.xml', 'lastmod' => $lastmod],
            ['loc' => $this->adminUrl . '/sitemap/articles.xml', 'lastmod' => $lastmod],
        ];

        foreach ($sitemaps as $sitemap) {
            $xml .= '  <sitemap>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($sitemap['loc']) . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $sitemap['lastmod'] . '</lastmod>' . PHP_EOL;
            $xml .= '  </sitemap>' . PHP_EOL;
        }

        $xml .= '</sitemapindex>';
        return $xml;
        //return Response::create($xml, 'xml', 200);
    }

    /**
     * 生成静态页面URL
     */
    protected function generateStaticPages()
    {
        $xml = '';
        $today = date('Y-m-d');

        foreach ($this->staticPages as $page) {
            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($this->baseUrl . $page['path']) . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $today . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>' . $page['changefreq'] . '</changefreq>' . PHP_EOL;
            $xml .= '    <priority>' . $page['priority'] . '</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        return $xml;
    }

    /**
     * 生成产品分类页面URL (/goods_cate?sid=分类ID)
     */
    protected function generateGoodsCategoryUrls()
    {
        try {
            $categories = app()->make(StoreCategoryRepository::class)->getAllList();
        } catch (\Exception $e) {
            // 表不存在或其他错误
            return '分类表错误';
        }

        $xml = '';
        $today = date('Y-m-d');

        foreach ($categories as $category) {
            $lastmod = !empty($category['update_time']) ?
                date('Y-m-d', strtotime($category['update_time'])) : $today;

            // 构建URL: /goods_cate?sid=分类ID
            $url = $this->baseUrl . '/goods_cate?sid=' . $category['store_category_id'];

            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $lastmod . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>daily</changefreq>' . PHP_EOL;
            $xml .= '    <priority>0.8</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        return $xml;
    }

    /**
     * 生成店铺页面URL (/store?id=店铺ID)
     */
    protected function generateStoreUrls()
    {
        try {
            $stores = app()->make(MerchantRepository::class)->getAllList();

        } catch (\Exception $e) {
            return '店铺表错误';
        }

        $xml = '';

        foreach ($stores as $store) {
            $lastmod = !empty($store['update_time']) ?
                date('Y-m-d', strtotime($store['update_time'])) :
                date('Y-m-d', strtotime($store['create_time']));

            // 构建URL: /store?id=店铺ID
            $url = $this->baseUrl . '/store?id=' . $store['mer_id'];

            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $lastmod . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>daily</changefreq>' . PHP_EOL;
            $xml .= '    <priority>0.7</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        return $xml;
    }

    /**
     * 生成产品详情页面URL (/goods_detail/产品ID/产品标题)
     */
    protected function generateGoodsDetailUrls()
    {
        try {
            $goodsList = app()->make(ProductRepository::class)->getProductAllList();
        } catch (\Exception $e) {
            return '产品表错误';
        }

        $xml = '';

        foreach ($goodsList as $goods) {
            $lastmod = !empty($goods['update_time']) ?
                date('Y-m-d', strtotime($goods['update_time'])) :
                date('Y-m-d', strtotime($goods['create_time']));

            // 清理商品名称，用于URL
            $titleForUrl = $this->formatTitleForUrl($goods['store_name']);

            // 构建URL: /goods_detail/产品ID/产品标题
            $url = $this->baseUrl . '/goods_detail/' . $goods['product_id'] . '/' . $titleForUrl;

            // 根据销量设置优先级
            $priority = $goods['sales'] > 1000 ? 0.9 :
                ($goods['sales'] > 100 ? 0.8 : 0.7);

            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $lastmod . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>weekly</changefreq>' . PHP_EOL;
            $xml .= '    <priority>' . $priority . '</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        return $xml;
    }

    /**
     * 生成文章详情页面URL (/news_detail/文章ID)
     */
    protected function generateArticleUrls()
    {
        try {
            $articles = app()->make(ArticleRepository::class)->getFormatList();
        } catch (\Exception $e) {
            return '文章表错误';
        }

        $xml = '';

        foreach ($articles as $article) {
            $lastmod = !empty($article['update_time']) ?
                date('Y-m-d', strtotime($article['update_time'])) :
                date('Y-m-d');

            // 构建URL: /news_detail/文章ID
            $url = $this->baseUrl . '/news_detail/' . $article['article_id'];

            // 根据浏览量设置优先级
            $priority = $article['visit'] > 10000 ? 0.8 :
                ($article['visit'] > 1000 ? 0.7 : 0.6);

            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $lastmod . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>monthly</changefreq>' . PHP_EOL;
            $xml .= '    <priority>' . $priority . '</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        return $xml;
    }

    /**
     * 生成店铺分类页面URL (/store/category?id=店铺ID&cateId=店铺分类ID)
     */
    protected function generateStoreCategoryUrls()
    {
        try {
            // 获取店铺分类，并关联店铺信息
            $storeCategories = app()->make(StoreCategoryRepository::class)->getMerCategoryList();
        } catch (\Exception $e) {
            return '店铺分类表错误';
        }

        $xml = '';

        foreach ($storeCategories as $category) {
            $lastmod = !empty($category['update_time']) ?
                date('Y-m-d', strtotime($category['update_time'])) : date('Y-m-d');

            // 构建URL: /store/category?id=店铺ID&cateId=店铺分类ID
            $url = $this->baseUrl . '/store/category?id=' . $category['mer_id'] .
                '&cateId=' . $category['store_category_id'];

            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $lastmod . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>weekly</changefreq>' . PHP_EOL;
            $xml .= '    <priority>0.5</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        return $xml;
    }

    /**
     * 清理标题，用于URL
     */
/*    protected function formatTitleForUrl($title)
    {
        // 移除特殊字符
        $title = preg_replace('/[^\x{4e00}-\x{9fa5}a-zA-Z0-9\-]/u', '-', $title);

        // 移除多余连字符
        $title = preg_replace('/-+/', '-', $title);

        // 移除首尾连字符
        $title = trim($title, '-');

        // 限制长度
        if (mb_strlen($title) > 100) {
            $title = mb_substr($title, 0, 100);
        }

        return urlencode($title);
    }*/

    /**
     * 获取最近更新时间（用于缓存控制）
     */
    public function getLastModified()
    {
        $lastModified = date('Y-m-d');

        try {
            // 获取各种数据的最新更新时间
            $times = [];

            // 产品最后更新时间
            $goodsTime = app()->make(ProductRepository::class)->getUpdateTime();
            if ($goodsTime) $times[] = $goodsTime;

            // 文章最后更新时间
            $articleTime = app()->make(ArticleRepository::class)->getUpdateTime();
            if ($articleTime) $times[] = $articleTime;

            // 店铺最后更新时间
            $storeTime = app()->make(MerchantRepository::class)->getUpdateTime();
            if ($storeTime) $times[] = $storeTime;

            if (!empty($times)) {
                rsort($times);
                $lastModified = date('Y-m-d', strtotime($times[0]));
            }
        } catch (\Exception $e) {
            // 忽略错误
        }

        return $lastModified;
    }

    /**
     * 通知搜索引擎更新
     */
    public function ping()
    {
        $sitemapUrl = urlencode($this->baseUrl . '/sitemap.xml');
        $engines = [
            'Google' => "https://www.google.com/ping?sitemap=" . $sitemapUrl,
            'Bing' => "https://www.bing.com/ping?sitemap=" . $sitemapUrl,
            'Baidu' => "https://ziyuan.baidu.com/ping?sitemap=" . $sitemapUrl, // 百度可能需要其他方式
        ];

        $results = [];
        foreach ($engines as $engine => $url) {
            try {
                $context = stream_context_create([
                    'http' => [
                        'timeout' => 10,
                        'header' => "User-Agent: Mozilla/5.0 (compatible; Googlebot/2.1)\r\n"
                    ]
                ]);

                $response = @file_get_contents($url, false, $context);
                $results[$engine] = $response !== false ? '成功' : '失败';

                // 记录日志
                $this->logPing($engine, $results[$engine], $url);
            } catch (\Exception $e) {
                $results[$engine] = '错误: ' . $e->getMessage();
            }
        }

        return json([
            'code' => 1,
            'msg' => '通知完成',
            'data' => $results,
            'time' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * 记录搜索引擎ping日志
     */
    protected function logPing($engine, $result, $url)
    {
        $logDir = runtime_path('sitemap');
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/ping.log';
        $logContent = date('Y-m-d H:i:s') . " | {$engine} | {$result} | {$url}\n";
        file_put_contents($logFile, $logContent, FILE_APPEND);
    }

    /**
     * 获取站点地图统计信息
     */
    public function stats()
    {
        try {
            $stats = [
                'goods' => app()->make(ProductRepository::class)->getAllCount(),
                'stores' => app()->make(MerchantRepository::class)->getAllCount(),
                'articles' => app()->make(ArticleRepository::class)->getAllCount(),
                'categories' => app()->make(StoreCategoryRepository::class)->getAllCount(),
                'store_categories' => app()->make(StoreCategoryRepository::class)->getMerAllCount(),
                'static_pages' => count($this->staticPages),
                'last_updated' => $this->getLastModified(),
            ];

            $stats['total_urls'] = $stats['goods'] + $stats['stores'] + $stats['articles'] +
                $stats['categories'] + $stats['store_categories'] + $stats['static_pages'];

            return json([
                'code' => 1,
                'msg' => '获取成功',
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return json([
                'code' => 0,
                'msg' => '获取失败: ' . $e->getMessage()
            ]);
        }
    }
}