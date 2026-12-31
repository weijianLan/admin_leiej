<?php

namespace app\common\services;

use DOMDocument;
use DOMXPath;
use think\exception\ValidateException;

class BaiduTranslateService
{
    private $appId;
    private $secretKey;
    private $translationCache = [];

    public function __construct()
    {
        $this->appId = trim((string)env('BAIDU_TRANSLATE.APP_ID', '20231026001859811'));
        $this->secretKey = trim((string)env('BAIDU_TRANSLATE.SECRET_KEY', 'pOcx5pkImNhew2EUn6Gh'));
        if ($this->appId === '' || $this->secretKey === '') {
            throw new ValidateException('百度翻译服务未配置，请联系管理员');
        }
    }

    public function translateProductFields(array $data): array
    {
        $name = trim((string)($data['store_name_spanish'] ?? ''));
        $info = trim((string)($data['store_info_spanish'] ?? ''));
        $unit = trim((string)($data['unit_name_spanish'] ?? ''));
        $content = (string)($data['content_spanish'] ?? '');

        $sourceFields = array_filter([
            'store_name' => $name,
            'store_info' => $info,
            'unit_name' => $unit,
        ], static function (string $value): bool {
            return $value !== '';
        });

        $translations = [];
        if ($sourceFields) {
            foreach (['zh' => '', 'en' => '_english'] as $target => $suffix) {
                $translatedFields = $this->translateFields($sourceFields, $target);
                foreach ($translatedFields as $field => $translation) {
                    $translations[$field . $suffix] = $translation;
                }
            }
        }

//        if (trim($content) !== '') {
//            $translations['content'] = $this->translateHtml($content, 'zh');
//            $translations['content_english'] = $this->translateHtml($content, 'en');
//        }
        return $translations;
    }

    private function translateFields(array $fields, string $target): array
    {
        return array_combine(
            array_keys($fields),
            $this->translateSegments(array_values($fields), $target)
        );
    }

    private function translateHtml(string $html, string $target): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorSetting = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="baidu-translate-root">' . $html . '</div>',
            LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);
        if (!$loaded) {
            throw new ValidateException('商品详情解析失败，无法翻译');
        }

        $xpath = new DOMXPath($document);
        $nodes = $xpath->query('//*[@id="baidu-translate-root"]//text()');
        if ($nodes === false) {
            throw new ValidateException('商品详情解析失败，无法翻译');
        }

        $textNodes = [];
        $sourceTexts = [];
        foreach ($nodes as $node) {
            $parentName = strtolower($node->parentNode->nodeName);
            if (in_array($parentName, ['script', 'style', 'code', 'pre'], true) || trim($node->nodeValue) === '') {
                continue;
            }

            $leadingWhitespace = '';
            $trailingWhitespace = '';
            preg_match('/^\s*/u', $node->nodeValue, $leadingMatch);
            preg_match('/\s*$/u', $node->nodeValue, $trailingMatch);
            $leadingWhitespace = $leadingMatch[0] ?? '';
            $trailingWhitespace = $trailingMatch[0] ?? '';
            $textNodes[] = [$node, $leadingWhitespace, $trailingWhitespace];
            $sourceTexts[] = trim($node->nodeValue);
        }

        $translatedTexts = $this->translateSegments($sourceTexts, $target);
        foreach ($textNodes as $index => $textNode) {
            [$node, $leadingWhitespace, $trailingWhitespace] = $textNode;
            $node->nodeValue = $leadingWhitespace . $translatedTexts[$index] . $trailingWhitespace;
        }

        $root = $document->getElementById('baidu-translate-root');
        if (!$root) {
            throw new ValidateException('商品详情解析失败，无法翻译');
        }
        $translatedHtml = '';
        foreach ($root->childNodes as $child) {
            $translatedHtml .= $document->saveHTML($child);
        }
        return $translatedHtml;
    }

    private function translateSegments(array $segments, string $target): array
    {
        $translations = [];
        $pending = [];
        foreach ($segments as $index => $text) {
            $cacheKey = $target . ':' . sha1($text);
            if (isset($this->translationCache[$cacheKey])) {
                $translations[$index] = $this->translationCache[$cacheKey];
            } else {
                $pending[$index] = $text;
            }
        }

        $batches = [];
        $batch = [];
        $batchBytes = 0;
        $maxBatchBytes = 4000;
        $separatorBytes = 64;
        foreach ($pending as $index => $text) {
            $textBytes = strlen($text);
            if ($batch && $batchBytes + $textBytes + $separatorBytes > $maxBatchBytes) {
                $batches[] = $batch;
                $batch = [];
                $batchBytes = 0;
            }
            $batch[$index] = $text;
            $batchBytes += $textBytes + $separatorBytes;
        }
        if ($batch) {
            $batches[] = $batch;
        }

        foreach ($batches as $batch) {
            if (count($batch) === 1) {
                $index = key($batch);
                $batchTranslations = [$index => $this->translateText(reset($batch), $target)];
            } else {
                $separator = 'DOSYU_FIELD_' . strtoupper(bin2hex(random_bytes(12))) . '_END';
                $batchTranslations = null;
                try {
                    $translated = $this->translateText(implode($separator, $batch), $target);
                    $values = explode($separator, $translated);
                    if (count($values) === count($batch)) {
                        $batchTranslations = array_combine(array_keys($batch), array_map('trim', $values));
                    }
                } catch (ValidateException $exception) {
                    if (stripos($exception->getMessage(), 'INVALID QUERY') === false) {
                        throw $exception;
                    }
                }

                if ($batchTranslations === null) {
                    $batchTranslations = [];
                    foreach ($batch as $index => $text) {
                        $batchTranslations[$index] = $this->translateText($text, $target);
                    }
                }
            }

            foreach ($batchTranslations as $index => $translation) {
                $cacheKey = $target . ':' . sha1($segments[$index]);
                $this->translationCache[$cacheKey] = $translation;
                $translations[$index] = $translation;
            }
        }

        ksort($translations);
        return array_values($translations);
    }

    private function translateText(string $text, string $target): string
    {
        $cacheKey = $target . ':' . sha1($text);
        if (isset($this->translationCache[$cacheKey])) {
            return $this->translationCache[$cacheKey];
        }

        $translated = '';
        $remaining = $text;
        while ($remaining !== '') {
            $chunk = mb_strcut($remaining, 0, 5000, 'UTF-8');
            if ($chunk === '') {
                throw new ValidateException('商品文本包含无法识别的字符，无法翻译');
            }
            $translated .= $this->requestTranslation($chunk, $target);
            $remaining = mb_substr($remaining, mb_strlen($chunk, 'UTF-8'), null, 'UTF-8');
        }

        $this->translationCache[$cacheKey] = $translated;
        return $translated;
    }

    private function requestTranslation(string $text, string $target): string
    {
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $salt = bin2hex(random_bytes(8));
            $params = [
                'q' => $text,
                'from' => 'spa',
                'to' => $target,
                'appid' => $this->appId,
                'salt' => $salt,
                'sign' => md5($this->appId . $text . $salt . $this->secretKey),
            ];

            $curl = curl_init('https://fanyi-api.baidu.com/api/trans/vip/translate');
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($params),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $response = curl_exec($curl);
            $curlError = curl_error($curl);
            $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            if ($response === false || $httpCode !== 200) {
                throw new ValidateException('百度翻译请求失败' . ($curlError !== '' ? '：' . $curlError : ''));
            }

            $result = json_decode($response, true);
            if (!is_array($result)) {
                throw new ValidateException('百度翻译返回了无效响应');
            }
            if (!empty($result['error_code'])) {
                if ($result['error_code'] === '54003' && $attempt < 3) {
                    sleep($attempt + 1);
                    continue;
                }
                throw new ValidateException(
                    '百度翻译失败(' . $result['error_code'] . ')：' . ($result['error_msg'] ?? '未知错误')
                );
            }
            if (empty($result['trans_result']) || !is_array($result['trans_result'])) {
                throw new ValidateException('百度翻译未返回译文');
            }

            return implode('', array_column($result['trans_result'], 'dst'));
        }
        throw new ValidateException('百度翻译请求频率过高，请稍后重试');
    }
}
