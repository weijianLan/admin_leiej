<?php
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2020 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------


namespace crmeb\services\upload\storage;

use crmeb\exceptions\UploadException;


/**
 * TODO Cloudflare上传
 * Class Blue
 */

class Cloudflare {
    private $accessKey;
    private $secretKey;
    private $endpoint;
    private $region = 'auto';
    private $bucket;
    private $domain;

    public function __construct($config) {
        $this->accessKey = $config['accessKeyId'];
        $this->secretKey = $config['secretAccessKey'];
        $this->endpoint = $config['accountId'] . '.r2.cloudflarestorage.com';
        $this->bucket = $config['bucketName'];
        $this->domain = $config['domain'];
        // 确保使用 UTC 时间
        date_default_timezone_set('Asia/Shanghai');
    }

    /**
     * 生成访问 URL（优先使用加速域名）
     */
    private function generateAccessUrl($objectKey) {
        $objectKey = str_replace(' ','_',$objectKey);
        if ($this->domain) {
            // 使用加速域名
            return "https://{$this->domain}/{$objectKey}";
        } else {
            // 使用 R2 默认域名
            return 'https://r2.leiej.com/'.$objectKey;
            //return "https://{$this->bucket}.{$this->endpoint}/{$objectKey}";
        }
    }

    /**
     * 生成 AWS Signature Version 4
     */
    private function signRequest($method, $path, $headers = [], $payloadHash = 'UNSIGNED-PAYLOAD') {
        $service = 's3';
        $algorithm = 'AWS4-HMAC-SHA256';

        $now = time();
        $date = gmdate('Ymd', $now);
        $timestamp = gmdate('Ymd\THis\Z', $now);

        // 准备规范化 headers
        $headerMap = [];
        $canonicalHeaders = "";
        $signedHeaders = "";

        // 必须包含 host header
        $host = "{$this->bucket}.{$this->endpoint}";
        $headerMap['host'] = $host;

        // 处理传入的 headers
        foreach ($headers as $header) {
            list($key, $value) = explode(': ', $header, 2);
            $lowerKey = strtolower(trim($key));
            $headerMap[$lowerKey] = trim($value);
        }

        // 添加必要的 Amazon headers
        $headerMap['x-amz-date'] = $timestamp;
        $headerMap['x-amz-content-sha256'] = $payloadHash;

        // 对 headers 按键排序
        ksort($headerMap);

        // 构建规范化 headers 字符串
        foreach ($headerMap as $key => $value) {
            $canonicalHeaders .= "{$key}:{$value}\n";
            $signedHeaders .= ($signedHeaders ? ";" : "") . $key;
        }

        // 规范化请求
        $canonicalRequest = implode("\n", [
            $method,
            $path,
            "", // 查询字符串
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash
        ]);

        // 创建签名字符串
        $credentialScope = "{$date}/{$this->region}/{$service}/aws4_request";
        $stringToSign = implode("\n", [
            $algorithm,
            $timestamp,
            $credentialScope,
            hash('sha256', $canonicalRequest)
        ]);

        // 计算签名
        $signingKey = $this->getSigningKey($date);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        // 生成 Authorization header
        $authorization = "{$algorithm} Credential={$this->accessKey}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        // 构建最终请求头
        $finalHeaders = [
            "Authorization: {$authorization}",
            "x-amz-date: {$timestamp}",
            "x-amz-content-sha256: {$payloadHash}"
        ];

        // 添加其他 headers
        foreach ($headers as $header) {
            $finalHeaders[] = $header;
        }

        return ['headers' => $finalHeaders];
    }

    private function getSigningKey($date) {
        $kSecret = 'AWS4' . $this->secretKey;
        $kDate = hash_hmac('sha256', $date, $kSecret, true);
        $kRegion = hash_hmac('sha256', $this->region, $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    /**
     * 简化的文件流上传（避免签名问题）
     */
    public function uploadFromStream($objectKey, $stream, $contentType = 'application/octet-stream', $contentLength = null) {
        $method = 'PUT';
        $objectKey = str_replace(' ','_',$objectKey);
        $path = '/' . $objectKey;

        // 对于流式上传使用 UNSIGNED-PAYLOAD
        $payloadHash = 'UNSIGNED-PAYLOAD';

        $headers = [
            'Content-Type: ' . $contentType,
        ];

        if ($contentLength !== null) {
            $headers[] = 'Content-Length: ' . $contentLength;
        }

        // 生成签名
        $signature = $this->signRequest($method, $path, $headers, $payloadHash);

        // 构建请求 URL
        $url = "https://{$this->bucket}.{$this->endpoint}{$path}";

        // 执行流式上传请求
        $ch = curl_init();

        $curlOptions = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $stream,
            CURLOPT_HTTPHEADER => $signature['headers'],
            CURLOPT_HEADER => true
        ];

        if ($contentLength !== null) {
            $curlOptions[CURLOPT_INFILESIZE] = $contentLength;
        }

        curl_setopt_array($ch, $curlOptions);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        $responseHeaders = substr($response, 0, $headerSize);
        $responseBody = substr($response, $headerSize);

        $curlError = curl_error($ch);
        curl_close($ch);

        return [
            'success' => $httpCode === 200,
            'http_code' => $httpCode,
            'url' => $url,
            'headers' => $responseHeaders,
            'body' => $responseBody,
            'error' => $curlError
        ];
    }

    /**
     * 图片转换为 WebP 格式
     */
    private function convertToWebP($sourcePath, $quality = 80) {
        // 检查 GD 扩展是否支持 WebP
        if (!function_exists('imagewebp')) {
            throw new UploadException('GD 扩展不支持 WebP 格式');
        }

        // 获取图片信息
        $imageInfo = getimagesize($sourcePath);
        if (!$imageInfo) {
            throw new UploadException('无法读取图片文件');
        }

        $mimeType = $imageInfo['mime'];

        // 根据 MIME 类型创建图像资源
        switch ($mimeType) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $image = imagecreatefrompng($sourcePath);
                // 保留透明度
                imagepalettetotruecolor($image);
                imagealphablending($image, true);
                imagesavealpha($image, true);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($sourcePath);
                break;
            case 'image/webp':
                // 如果已经是 WebP，直接返回原文件
                return file_get_contents($sourcePath);
            default:
                throw new UploadException('不支持的图片格式: ' . $mimeType);
        }

        if (!$image) {
            throw new UploadException('无法创建图像资源');
        }

        // 捕获输出到缓冲区
        ob_start();
        $success = imagewebp($image, null, $quality);
        $webpContent = ob_get_clean();

        imagedestroy($image);

        if (!$success || empty($webpContent)) {
            throw new UploadException('WebP 转换失败');
        }

        return $webpContent;
    }

    /**
     * 获取优化的 WebP 质量参数
     */
    private function getOptimizedQuality($originalQuality = 80, $fileSize) {
        // 根据文件大小调整质量
        if ($fileSize > 5 * 1024 * 1024) { // 大于 5MB
            return max(60, $originalQuality - 20);
        } elseif ($fileSize > 2 * 1024 * 1024) { // 2-5MB
            return max(70, $originalQuality - 10);
        } elseif ($fileSize > 1 * 1024 * 1024) { // 1-2MB
            return max(75, $originalQuality - 5);
        }
        return $originalQuality;
    }

    /**
     * 使用预签名 URL 进行上传（避免服务器端签名问题）uploadFile
     */
    public function uploadFile($objectKey, $filePath, $contentType = null) {
        $objectKey = str_replace(' ','_',$objectKey);
        // 生成预签名 URL
        $presignedUrl = $this->generatePresignedUrl($objectKey, 3600, 'PUT');

        if (!file_exists($filePath)) {
            throw new UploadException("文件不存在: {$filePath}");
        }

        // 自动检测内容类型
        if ($contentType === null) {
            $contentType = mime_content_type($filePath) ?: 'application/octet-stream';
        }

        $fileContent = file_get_contents($filePath);
        $contentLength = strlen($fileContent);

        // 使用预签名 URL 上传
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $presignedUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $fileContent,
            CURLOPT_HTTPHEADER => [
                'Content-Type: ' . $contentType,
                'Content-Length: ' . $contentLength
            ],
            CURLOPT_HEADER => true
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        $responseHeaders = substr($response, 0, $headerSize);
        $responseBody = substr($response, $headerSize);

        $curlError = curl_error($ch);
        curl_close($ch);

        return [
            'success' => $httpCode === 200,
            'http_code' => $httpCode,
            'r2_url' => $presignedUrl,
            'url' => $this->generateAccessUrl($objectKey),
            'headers' => $responseHeaders,
            'body' => $responseBody,
            'error' => $curlError
        ];
    }

    /**
     * 上传文件并可选转换为 WebP
     */
    public function uploadWithPresignedUrl($objectKey, $filePath, $contentType = null, $convertToWebP = true, $webpQuality = 85) {
        if (!file_exists($filePath)) {
            throw new UploadException("文件不存在: {$filePath}");
        }

        $objectKey = str_replace(' ','_',$objectKey);
        $fileSize = filesize($filePath);
        $originalContentType = $contentType ?: (mime_content_type($filePath) ?: 'application/octet-stream');

        // 检查是否需要转换为 WebP
        $isImage = strpos($originalContentType, 'image/') === 0;
        $shouldConvert = $convertToWebP && $isImage;

        if ($shouldConvert) {
            try {
                // 优化质量参数
                $optimizedQuality = $this->getOptimizedQuality($webpQuality, $fileSize);

                // 转换为 WebP
                $fileContent = $this->convertToWebP($filePath, $optimizedQuality);
                $contentType = 'image/webp';

                // 修改文件扩展名为 .webp
                $pathInfo = pathinfo($objectKey);
                if (isset($pathInfo['extension'])) {
                    $objectKey = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '.webp';
                } else {
                    $objectKey .= '.webp';
                }

                $contentLength = strlen($fileContent);
                $method = 'PUT';
                $path = '/' . $objectKey;

                // 计算实际内容的哈希
                $payloadHash = hash('sha256', $fileContent);

                $headers = [
                    'Content-Type: ' . $contentType,
                    'Content-Length: ' . $contentLength
                ];

                // 生成签名
                $signature = $this->signRequest($method, $path, $headers, $payloadHash);

                // 构建请求 URL
                $url = "https://{$this->bucket}.{$this->endpoint}{$path}";

                // 执行请求
                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CUSTOMREQUEST => $method,
                    CURLOPT_POSTFIELDS => $fileContent,
                    CURLOPT_HTTPHEADER => $signature['headers'],
                    CURLOPT_HEADER => true
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

                $responseHeaders = substr($response, 0, $headerSize);
                $responseBody = substr($response, $headerSize);

                $curlError = curl_error($ch);
                curl_close($ch);

                return [
                    'success' => $httpCode === 200,
                    'http_code' => $httpCode,
                    'r2_url' => $url,
                    'url' => $this->generateAccessUrl($objectKey),
                    'headers' => $responseHeaders,
                    'body' => $responseBody,
                    'error' => $curlError,
                    'converted_to_webp' => true,
                    'original_content_type' => $originalContentType,
                    'webp_quality' => $optimizedQuality
                ];

            } catch (\Exception $e) {
                // 如果转换失败，回退到原始文件上传
                error_log("WebP 转换失败，使用原文件: " . $e->getMessage());
                $shouldConvert = false;
            }
        }

        // 原始文件上传（未转换或转换失败）
        if (!$shouldConvert) {
            $fileContent = file_get_contents($filePath);
            $contentType = $originalContentType;
            $contentLength = strlen($fileContent);

            $method = 'PUT';
            $path = '/' . $objectKey;

            // 计算实际内容的哈希
            $payloadHash = hash('sha256', $fileContent);

            $headers = [
                'Content-Type: ' . $contentType,
                'Content-Length: ' . $contentLength
            ];

            // 生成签名
            $signature = $this->signRequest($method, $path, $headers, $payloadHash);

            // 构建请求 URL
            $url = "https://{$this->bucket}.{$this->endpoint}{$path}";

            // 执行请求
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_POSTFIELDS => $fileContent,
                CURLOPT_HTTPHEADER => $signature['headers'],
                CURLOPT_HEADER => true
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

            $responseHeaders = substr($response, 0, $headerSize);
            $responseBody = substr($response, $headerSize);

            $curlError = curl_error($ch);
            curl_close($ch);

            return [
                'success' => $httpCode === 200,
                'http_code' => $httpCode,
                'r2_url' => $url,
                'url' => $this->generateAccessUrl($objectKey),
                'headers' => $responseHeaders,
                'body' => $responseBody,
                'error' => $curlError,
                'converted_to_webp' => false,
                'original_content_type' => $originalContentType
            ];
        }
    }

    /**
     * 从本地文件路径进行流式上传
     */
    public function uploadFileAsStream($objectKey, $filePath, $contentType = null) {
        if (!file_exists($filePath)) {
            throw new UploadException("文件不存在: {$filePath}");
        }
        $objectKey = str_replace(' ','_',$objectKey);

        // 自动检测内容类型
        if ($contentType === null) {
            $contentType = mime_content_type($filePath) ?: 'application/octet-stream';
        }

        $fileSize = filesize($filePath);
        $stream = fopen($filePath, 'rb');

        if (!$stream) {
            throw new UploadException("无法打开文件: {$filePath}");
        }

        $result = $this->uploadFromStream($objectKey, $stream, $contentType, $fileSize);
        fclose($stream);

        return $result;
    }

    /**
     * 从字符串内容上传
     */
    public function uploadFromString($objectKey, $content, $contentType = 'application/octet-stream') {
        $method = 'PUT';
        $objectKey = str_replace(' ','_',$objectKey);
        $path = '/' . $objectKey;
        $contentLength = strlen($content);

        // 计算实际内容的哈希
        $payloadHash = hash('sha256', $content);

        $headers = [
            'Content-Type: ' . $contentType,
            'Content-Length: ' . $contentLength
        ];

        // 生成签名
        $signature = $this->signRequest($method, $path, $headers, $payloadHash);

        // 构建请求 URL
        $url = "https://{$this->bucket}.{$this->endpoint}{$path}";

        // 执行请求
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $content,
            CURLOPT_HTTPHEADER => $signature['headers'],
            CURLOPT_HEADER => true
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        $responseHeaders = substr($response, 0, $headerSize);
        $responseBody = substr($response, $headerSize);

        $curlError = curl_error($ch);
        curl_close($ch);

        return [
            'success' => $httpCode === 200,
            'http_code' => $httpCode,
            'r2_url' => $url,
            'url' => $this->generateAccessUrl($objectKey),
            'headers' => $responseHeaders,
            'body' => $responseBody,
            'error' => $curlError
        ];
    }

    /**
     * 生成预签名上传 URL
     */
    public function generatePresignedUrl($objectKey, $expires = 3600, $method = 'PUT') {
        $now = time();

        $objectKey = str_replace(' ','_',$objectKey);
        $date = gmdate('Ymd', $now);
        $timestamp = gmdate('Ymd\THis\Z', $now);
        $credentialScope = "{$date}/{$this->region}/s3/aws4_request";

        // 生成签名所需的参数
        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => urlencode($this->accessKey . '/' . $credentialScope),
            'X-Amz-Date' => $timestamp,
            'X-Amz-Expires' => $expires,
            'X-Amz-SignedHeaders' => 'host'
        ];

        // 对参数进行排序
        ksort($queryParams);

        // 创建规范查询字符串
        $canonicalQueryString = '';
        foreach ($queryParams as $key => $value) {
            $canonicalQueryString .= $key . '=' . $value . '&';
        }
        $canonicalQueryString = rtrim($canonicalQueryString, '&');

        // 创建规范请求
        $canonicalRequest = "{$method}\n/{$objectKey}\n{$canonicalQueryString}\nhost:{$this->bucket}.{$this->endpoint}\n\nhost\nUNSIGNED-PAYLOAD";

        // 创建签名字符串
        $stringToSign = "AWS4-HMAC-SHA256\n{$timestamp}\n{$credentialScope}\n" .
            hash('sha256', $canonicalRequest);

        // 计算签名
        $signingKey = $this->getSigningKey($date);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        // 构建预签名 URL
        $url = "https://{$this->bucket}.{$this->endpoint}/{$objectKey}";
        $url .= "?" . $canonicalQueryString . "&X-Amz-Signature=" . $signature;

        return $url;
    }

    /**
     * 验证配置是否正确
     */
    public function testConnection() {
        try {
            $testContent = "R2 Connection Test - " . date('Y-m-d H:i:s');
            $testKey = 'test-connection-' . uniqid() . '.txt';

            // 使用预签名 URL 测试，避免签名问题
            $result = $this->uploadWithPresignedUrl($testKey,
                $this->createTempFile($testContent), 'text/plain');

            return [
                'success' => $result['success'],
                'http_code' => $result['http_code'],
                'message' => $result['success'] ? '连接测试成功' : '连接测试失败',
                'test_key' => $testKey,
                'error' => $result['error'] ?? null
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    private function createTempFile($content) {
        $tempFile = tempnam(sys_get_temp_dir(), 'r2test');
        file_put_contents($tempFile, $content);
        return $tempFile;
    }
}