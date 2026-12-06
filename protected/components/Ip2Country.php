<?php
/**
 * IP to Country lookup component.
 * Uses ip-api.com with 24h caching for accurate, up-to-date results.
 * Falls back to the bundled ip2country.dat for offline use.
 */
class Ip2Country extends CApplicationComponent
{
    // Cache duration: 7 days per IP lookup
    const CACHE_TTL = 604800;

    // ip-api.com batch endpoint (free, up to 100 IPs per request, 45 req/min)
    const API_URL = 'http://ip-api.com/batch?fields=countryCode&lang=en';

    // Pending IPs to look up in batch
    private static $pending = [];
    private static $results = [];

    // Legacy binary .dat file fallback
    private $fp     = null;
    private $index  = null;
    private $data   = [];
    private $offset;
    private $datalen;
    private $lastentry;

    public function init()
    {
        parent::init();
    }

    /**
     * Look up a single IP and return two-letter ISO country code.
     * Returns 'zz' for unknown/private IPs.
     */
    public function lookup($ip = null)
    {
        if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return 'zz';
        }

        // Private / reserved ranges → no country
        if ($this->isPrivateIp($ip)) {
            return 'zz';
        }

        // Check Yii cache first
        $cacheKey = 'ip2country_' . $ip;
        $cached = Yii::app()->cache->get($cacheKey);
        if ($cached !== false) {
            return strtolower($cached);
        }

        // Try ip-api.com (single lookup)
        $code = $this->lookupViaApi($ip);
        if ($code && $code !== 'XX') {
            Yii::app()->cache->set($cacheKey, strtolower($code), self::CACHE_TTL);
            return strtolower($code);
        }

        // Fall back to local .dat file
        $code = $this->lookupLocal($ip);
        if ($code) {
            Yii::app()->cache->set($cacheKey, strtolower($code), self::CACHE_TTL);
            return strtolower($code);
        }

        return 'zz';
    }

    /**
     * Look up via ip-api.com API (single IP, with 3 second timeout).
     */
    private function lookupViaApi($ip)
    {
        $url = "http://ip-api.com/json/{$ip}?fields=countryCode";
        $ctx = stream_context_create(['http' => [
            'timeout' => 3,
            'ignore_errors' => true,
        ]]);

        $json = @file_get_contents($url, false, $ctx);
        if (!$json || !is_string($json)) return null;

        $data = @json_decode($json, true);
        if (!is_array($data)) return null;
        if (json_last_error() !== JSON_ERROR_NONE) return null;
        if (empty($data['countryCode'])) return null;

        return $data['countryCode'];
    }

    /**
     * Check if IP is in a private/reserved range.
     */
    private function isPrivateIp($ip)
    {
        return !filter_var($ip, FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4 |
            FILTER_FLAG_NO_PRIV_RANGE |
            FILTER_FLAG_NO_RES_RANGE
        );
    }

    // ─── Legacy .dat file fallback ────────────────────────────────────────────

    private function initDat()
    {
        if ($this->index !== null) return; // already loaded

        $datafile = ROOTPATH . '/include/ip2country.dat';
        if (!file_exists($datafile)) return;

        $this->fp = @fopen($datafile, 'r');
        if (!$this->fp) return;

        $header = fread($this->fp, 8);
        if (strlen($header) < 8) { fclose($this->fp); $this->fp = null; return; }

        list(, $indexlen, $this->datalen) = unpack('L2', $header);
        $this->offset = 8 + $indexlen;

        $this->index = array_fill_keys(range(0, 8191), null);
        $index = str_split(fread($this->fp, $indexlen), 12);
        foreach ($index as $ix) {
            $this->index[self::ipgroup($ix)] .= $ix;
        }

        $lastv = null;
        foreach ($this->index as $k => &$v) {
            if ($v) { $lastv = $v; } else { $v = $lastv; }
        }
    }

    private function lookupLocal($ip)
    {
        try {
            $this->initDat();
            if ($this->index === null) return null;

            $ipbin = inet_pton($ip);
            if (!$ipbin) return null;

            $code = $this->lookupbin($ipbin);
            return $code ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    private static function ipgroup($ipbin)
    {
        return (ord($ipbin[0]) << 8 | ord($ipbin[1])) >> 3;
    }

    private function lookupbin($ipbin)
    {
        if (
            strlen($this->lastentry) == 10 &&
            strcmp($ipbin, substr($this->lastentry, 0, 4)) >= 0 &&
            strcmp($ipbin, substr($this->lastentry, 6, 4)) < 0
        ) {
            return substr($this->lastentry, 4, 2);
        }

        $ix = $this->findIndex($ipbin);
        if (!$ix || strlen($ix) < 12) return null;

        list(, , $pos, $len) = unpack('L3', $ix);
        $data = $this->getDataEntry($pos, $len);
        if (!$data) return null;

        $this->lastentry = $this->findRecord($data, $ipbin, 6);
        return substr($this->lastentry, 4, 2);
    }

    private function findIndex($ipbin)
    {
        $group = self::ipgroup($ipbin);
        $ix = $this->index[$group];
        if (!$ix) return null;

        if (strcmp($ipbin, substr($ix, 0, 4)) < 0 && $group > 0) {
            $ix = $this->index[$group - 1];
        }
        if (!$ix) return null;

        if (strlen($ix) > 12) {
            $ix = $this->findRecord($ix, $ipbin, 12);
        }
        return $ix;
    }

    private function getDataEntry($pos, $len)
    {
        if (!isset($this->data[$pos])) {
            if (!$this->fp) return null;
            fseek($this->fp, $pos + $this->offset);
            $this->data[$pos] = fread($this->fp, $len + 6);
        }
        return $this->data[$pos];
    }

    private function findRecord($data, $str, $reclen)
    {
        $l = 0;
        $count = (int)(strlen($data) / $reclen);
        $h = $count - 1;

        while ($l <= $h) {
            $i = ($l + $h) >> 1;
            $rec = substr($data, $i * $reclen, $reclen + 4);
            $c = strcmp($str, substr($rec, 0, 4));

            if ($c == 0) return $rec;

            if ($c > 0) {
                if ($i + 1 >= $count) return $rec;
                $rec1 = substr($data, ($i + 1) * $reclen, $reclen + 4);
                $c1 = strcmp($str, substr($rec1, 0, 4));
                if ($c1 == 0) return $rec1;
                if ($c1 < 0)  return $rec;
                $l = $i + 1;
            } else {
                $h = $i - 1;
            }
        }
        return $str; // fallback
    }

    public function __destruct()
    {
        if ($this->fp) {
            fclose($this->fp);
        }
    }
}
