<?php

class AddressModel
{
    private const API_URL = 'https://provinces.open-api.vn/api/v2/?depth=2';
    private const CACHE_TTL = 86400;

    public function getSnapshot()
    {
        $cache = $this->readCache();

        if ($this->isValid($cache) && $this->isFresh($cache)) {
            return $cache;
        }

        $remote = $this->fetchSnapshot();

        if ($this->isValid($remote)) {
            $remote['stale'] = false;
            $this->writeCache($remote);

            return $remote;
        }

        if ($this->isValid($cache)) {
            $cache['stale'] = true;

            return $cache;
        }

        return null;
    }

    public function findProvince($snapshot, $code)
    {
        $code = $this->normalizeCode($code);
        if ($code === '' || !is_array($snapshot) || empty($snapshot['provinces'])) {
            return null;
        }

        foreach ($snapshot['provinces'] as $province) {
            if (($province['code'] ?? '') === $code) {
                return $province;
            }
        }

        return null;
    }

    public function findWard($snapshot, $provinceCode, $wardCode)
    {
        $provinceCode = $this->normalizeCode($provinceCode);
        $wardCode = $this->normalizeCode($wardCode);
        $wards = $this->getWards($snapshot, $provinceCode);

        if ($wards === null || $wardCode === '') {
            return null;
        }

        foreach ($wards as $ward) {
            if (($ward['code'] ?? '') === $wardCode) {
                return $ward;
            }
        }

        return null;
    }

    public function getWards($snapshot, $provinceCode)
    {
        $provinceCode = $this->normalizeCode($provinceCode);
        if ($provinceCode === '' || !is_array($snapshot) || !isset($snapshot['wards_by_province'])) {
            return null;
        }

        return $snapshot['wards_by_province'][$provinceCode] ?? null;
    }

    private function fetchSnapshot()
    {
        $raw = $this->httpGet(self::API_URL);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        return $this->normalize($decoded);
    }

    private function normalize($provinces)
    {
        $result = [
            'version' => 2,
            'source' => self::API_URL,
            'fetched_at' => time(),
            'stale' => false,
            'provinces' => [],
            'wards_by_province' => [],
        ];

        foreach ($provinces as $province) {
            if (!is_array($province)) {
                continue;
            }

            $provinceCode = $this->normalizeCode($province['code'] ?? '');
            $provinceName = $this->normalizeText($province['name'] ?? '');
            if ($provinceCode === '' || $provinceName === '') {
                continue;
            }

            $result['provinces'][] = [
                'code' => $provinceCode,
                'name' => $provinceName,
            ];

            $wards = [];
            $rawWards = $province['wards'] ?? [];
            if (is_array($rawWards)) {
                foreach ($rawWards as $ward) {
                    if (!is_array($ward)) {
                        continue;
                    }

                    $wardCode = $this->normalizeCode($ward['code'] ?? '');
                    $wardName = $this->normalizeText($ward['name'] ?? '');
                    if ($wardCode === '' || $wardName === '') {
                        continue;
                    }

                    $wards[] = [
                        'code' => $wardCode,
                        'name' => $wardName,
                        'province_code' => $provinceCode,
                    ];
                }
            }

            $result['wards_by_province'][$provinceCode] = $wards;
        }

        return empty($result['provinces']) ? null : $result;
    }

    private function normalizeCode($value)
    {
        if (is_array($value) || is_object($value)) {
            return '';
        }

        $code = trim((string) $value);

        return preg_match('/^\d+$/', $code) === 1 ? $code : '';
    }

    private function normalizeText($value)
    {
        if (is_array($value) || is_object($value)) {
            return '';
        }

        $text = trim((string) $value);
        $collapsed = preg_replace('/\s+/u', ' ', $text);

        return is_string($collapsed) ? $collapsed : $text;
    }

    private function isValid($snapshot)
    {
        return is_array($snapshot)
            && !empty($snapshot['provinces'])
            && isset($snapshot['wards_by_province'])
            && is_array($snapshot['wards_by_province'])
            && (int) ($snapshot['fetched_at'] ?? 0) > 0;
    }

    private function isFresh($snapshot)
    {
        $age = time() - (int) ($snapshot['fetched_at'] ?? 0);

        return $age < self::CACHE_TTL;
    }

    private function readCache()
    {
        $path = $this->cachePath();
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function writeCache($snapshot)
    {
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }

        @file_put_contents($this->cachePath(), $json, LOCK_EX);
    }

    private function cachePath()
    {
        $namespace = defined('DB_NAME') ? DB_NAME : 'sportix';

        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'sportix_address_v2_' . md5($namespace) . '.json';
    }

    private function httpGet($url)
    {
        if (function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_USERAGENT => 'SPORTIX/1.0 (address lookup)',
            ]);

            $body = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($body === false || $status < 200 || $status >= 300) {
                return null;
            }

            return $body;
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 8,
                'header' => "User-Agent: SPORTIX/1.0\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $context);

        return $body === false ? null : $body;
    }
}
