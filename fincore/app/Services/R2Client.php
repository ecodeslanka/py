<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Small S3 client (AWS Signature Version 4) for Cloudflare R2 and other S3-compatible storage.
 * Uses path-style addressing: {endpoint}/{bucket}/{key}. Only what FINCORE needs:
 * put, get, head, delete, bucket CORS and presigned GET links.
 */
final class R2Client
{
    private string $endpoint;
    private string $host;
    private string $basePath;

    public function __construct(
        string $endpoint,
        private string $accessKey,
        private string $secretKey,
        private string $region = 'auto',
        private int $timeout = 60,
    ) {
        $endpoint = rtrim($endpoint, '/');
        $p = parse_url($endpoint);
        if (!$p || empty($p['host']) || !in_array($p['scheme'] ?? '', ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Invalid storage endpoint URL.');
        }
        $this->endpoint = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        $this->host = $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        $this->basePath = rtrim($p['path'] ?? '', '/');
    }

    /** Cloudflare R2 endpoint for an account id. */
    public static function r2Endpoint(string $accountId): string
    {
        return 'https://' . strtolower(trim($accountId)) . '.r2.cloudflarestorage.com';
    }

    public function put(string $bucket, string $key, string $body, string $contentType = 'application/octet-stream', array $headers = []): void
    {
        $headers = ['content-type' => $contentType] + array_change_key_case($headers, CASE_LOWER);
        $r = $this->request('PUT', $bucket, $key, [], $headers, $body);
        if ($r['status'] !== 200) {
            throw new \RuntimeException('Upload of ' . $key . ' failed: ' . self::error($r));
        }
    }

    /** Upload a local file (read into memory; FINCORE files are at most a few MB). */
    public function putFile(string $bucket, string $key, string $path, ?string $contentType = null, array $headers = []): void
    {
        $body = file_get_contents($path);
        if ($body === false) {
            throw new \RuntimeException('Cannot read ' . $path);
        }
        $this->put($bucket, $key, $body, $contentType ?? self::mimeFor($path), $headers);
    }

    /** Returns the object body, or null when it does not exist. */
    public function get(string $bucket, string $key): ?string
    {
        $r = $this->request('GET', $bucket, $key);
        if ($r['status'] === 404) {
            return null;
        }
        if ($r['status'] !== 200) {
            throw new \RuntimeException('Download of ' . $key . ' failed: ' . self::error($r));
        }
        return $r['body'];
    }

    /** Returns ['size' => int, 'type' => string] or null when missing. */
    public function head(string $bucket, string $key): ?array
    {
        $r = $this->request('HEAD', $bucket, $key);
        if ($r['status'] === 404) {
            return null;
        }
        if ($r['status'] !== 200) {
            throw new \RuntimeException('Check of ' . $key . ' failed: HTTP ' . $r['status']);
        }
        return ['size' => (int)($r['headers']['content-length'] ?? 0), 'type' => (string)($r['headers']['content-type'] ?? '')];
    }

    public function delete(string $bucket, string $key): void
    {
        $r = $this->request('DELETE', $bucket, $key);
        if (!in_array($r['status'], [200, 204, 404], true)) {
            throw new \RuntimeException('Delete of ' . $key . ' failed: ' . self::error($r));
        }
    }

    /** Checks that the bucket exists and the keys can reach it. */
    public function bucketOk(string $bucket): void
    {
        $r = $this->request('GET', $bucket, '', ['list-type' => '2', 'max-keys' => '1']);
        if ($r['status'] !== 200) {
            throw new \RuntimeException('Bucket "' . $bucket . '": ' . self::error($r));
        }
    }

    /** Allow browsers on the given origins to load fonts and files from the public bucket. */
    public function putCors(string $bucket, array $origins): void
    {
        $o = '';
        foreach ($origins as $origin) {
            $o .= '<AllowedOrigin>' . htmlspecialchars($origin, ENT_XML1) . '</AllowedOrigin>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><CORSConfiguration><CORSRule>' . $o
            . '<AllowedMethod>GET</AllowedMethod><AllowedMethod>HEAD</AllowedMethod><AllowedHeader>*</AllowedHeader><MaxAgeSeconds>86400</MaxAgeSeconds></CORSRule></CORSConfiguration>';
        $r = $this->request('PUT', $bucket, '', ['cors' => ''], ['content-type' => 'application/xml', 'content-md5' => base64_encode(md5($xml, true))], $xml);
        if ($r['status'] !== 200) {
            throw new \RuntimeException('Setting CORS on "' . $bucket . '" failed: ' . self::error($r));
        }
    }

    /** A time-limited link that lets a browser download one private object. */
    public function presignGet(string $bucket, string $key, int $expires = 300, array $responseParams = [], ?int $now = null): string
    {
        $now ??= time();
        $amzDate = gmdate('Ymd\THis\Z', $now);
        $date = substr($amzDate, 0, 8);
        $scope = $date . '/' . $this->region . '/s3/aws4_request';
        $query = $responseParams + [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => $this->accessKey . '/' . $scope,
            'X-Amz-Date' => $amzDate,
            'X-Amz-Expires' => (string)max(1, min(604800, $expires)),
            'X-Amz-SignedHeaders' => 'host',
        ];
        $path = $this->path($bucket, $key);
        $canonicalQuery = self::canonicalQuery($query);
        $canonical = "GET\n" . $path . "\n" . $canonicalQuery . "\nhost:" . $this->host . "\n\nhost\nUNSIGNED-PAYLOAD";
        $toSign = "AWS4-HMAC-SHA256\n" . $amzDate . "\n" . $scope . "\n" . hash('sha256', $canonical);
        $sig = hash_hmac('sha256', $toSign, $this->signingKey($date));
        return $this->endpoint . $path . '?' . $canonicalQuery . '&X-Amz-Signature=' . $sig;
    }

    /** @return array{status:int, headers:array<string,string>, body:string} */
    private function request(string $method, string $bucket, string $key, array $query = [], array $headers = [], string $body = ''): array
    {
        $headers = $this->sign($method, $bucket, $key, $query, $headers, $body);
        $path = $this->path($bucket, $key);
        $canonicalQuery = self::canonicalQuery($query);

        $out = [];
        foreach ($headers as $k => $v) {
            if ($k !== 'host') {
                $out[] = $k . ': ' . $v;
            }
        }
        $out[] = 'Expect:';
        $respHeaders = [];
        $ch = curl_init($this->endpoint . $path . ($canonicalQuery !== '' ? '?' . $canonicalQuery : ''));
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $out,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_NOBODY => $method === 'HEAD',
            CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$respHeaders) {
                $p = strpos($line, ':');
                if ($p !== false) {
                    $respHeaders[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                }
                return strlen($line);
            },
        ]);
        if ($method === 'PUT' || $method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $resp = curl_exec($ch);
        if ($resp === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('Cannot reach the storage server: ' . $err);
        }
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['status' => $status, 'headers' => $respHeaders, 'body' => (string)$resp];
    }

    /** Adds the x-amz-* and authorization headers for one request (public for testing). */
    public function sign(string $method, string $bucket, string $key, array $query, array $headers, string $body, ?int $now = null): array
    {
        $amzDate = gmdate('Ymd\THis\Z', $now ?? time());
        $date = substr($amzDate, 0, 8);
        $payloadHash = hash('sha256', $body);
        $headers = array_change_key_case($headers, CASE_LOWER) + [
            'host' => $this->host,
            'x-amz-content-sha256' => $payloadHash,
            'x-amz-date' => $amzDate,
        ];
        ksort($headers);
        $canonHeaders = '';
        foreach ($headers as $k => $v) {
            $canonHeaders .= $k . ':' . trim(preg_replace('/\s+/', ' ', (string)$v)) . "\n";
        }
        $signed = implode(';', array_keys($headers));
        $canonical = $method . "\n" . $this->path($bucket, $key) . "\n" . self::canonicalQuery($query) . "\n" . $canonHeaders . "\n" . $signed . "\n" . $payloadHash;
        $scope = $date . '/' . $this->region . '/s3/aws4_request';
        $toSign = "AWS4-HMAC-SHA256\n" . $amzDate . "\n" . $scope . "\n" . hash('sha256', $canonical);
        $sig = hash_hmac('sha256', $toSign, $this->signingKey($date));
        $headers['authorization'] = 'AWS4-HMAC-SHA256 Credential=' . $this->accessKey . '/' . $scope . ', SignedHeaders=' . $signed . ', Signature=' . $sig;
        return $headers;
    }

    private function signingKey(string $date): string
    {
        $k = hash_hmac('sha256', $date, 'AWS4' . $this->secretKey, true);
        $k = hash_hmac('sha256', $this->region, $k, true);
        $k = hash_hmac('sha256', 's3', $k, true);
        return hash_hmac('sha256', 'aws4_request', $k, true);
    }

    private function path(string $bucket, string $key): string
    {
        $p = $this->basePath . '/' . rawurlencode($bucket);
        if ($key !== '') {
            $p .= '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($key, '/'))));
        }
        return $p;
    }

    private static function canonicalQuery(array $q): string
    {
        ksort($q, SORT_STRING);
        $parts = [];
        foreach ($q as $k => $v) {
            $parts[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v);
        }
        return implode('&', $parts);
    }

    private static function error(array $r): string
    {
        if (preg_match('/<Code>([^<]+)<\/Code>/', $r['body'], $m)) {
            $msg = preg_match('/<Message>([^<]+)<\/Message>/', $r['body'], $mm) ? ': ' . $mm[1] : '';
            return $m[1] . $msg . ' (HTTP ' . $r['status'] . ')';
        }
        return 'HTTP ' . $r['status'];
    }

    public static function mimeFor(string $path): string
    {
        return [
            'css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8', 'json' => 'application/json',
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif',
            'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
            'pdf' => 'application/pdf', 'webmanifest' => 'application/manifest+json', 'txt' => 'text/plain; charset=utf-8', 'map' => 'application/json',
        ][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }
}
