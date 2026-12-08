<?php
namespace rediscli;

/**
 * Minimal Redis (RESP2) client over fsockopen — no phpredis extension needed.
 *
 * Positioning: optional hot cache. The database remains the single source of
 * truth. Any failure (connect/timeout/error reply) surfaces as available()=false
 * or null; callers MUST keep a database fallback path. The cache never fails hard.
 *
 * Usage:
 *   $r = \rediscli\redis();               // shared per-request connection, null if down
 *   if ($r) { $r->set('k', 'v', 60); }    // with a 60s TTL
 *   $r->pipeline([['GET','a'],['GET','b']]);
 */
class RedisClient
{
    private $fp = null;
    private $ok = false;

    public function __construct($host = '127.0.0.1', $port = 6379, $timeout = 1.0)
    {
        $this->fp = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if ($this->fp === false) { $this->fp = null; return; }
        stream_set_timeout($this->fp, max(1, (int)$timeout));
        $this->ok = true;
    }

    public function available() { return $this->ok && $this->fp !== null; }

    public function cmd(...$args)
    {
        if (!$this->available()) return null;
        $this->writeCmd($args);
        return $this->readReply();
    }

    public function pipeline(array $cmds)
    {
        if (!$this->available() || !$cmds) return [];
        foreach ($cmds as $c) { $this->writeCmd((array)$c); if (!$this->ok) return []; }
        $out = [];
        foreach ($cmds as $i => $c) {
            $out[$i] = $this->readReply();
            if (!$this->ok) break;
        }
        return $out;
    }

    private function writeCmd(array $args)
    {
        $s = '*' . count($args) . "\r\n";
        foreach ($args as $a) {
            $a = (string)$a;
            $s .= '$' . strlen($a) . "\r\n" . $a . "\r\n";
        }
        while ($s !== '') {
            $w = @fwrite($this->fp, $s);
            if ($w === false || $w === 0) { $this->ok = false; return; }
            $s = (string)substr($s, $w);
        }
    }

    private function readLine()
    {
        $line = @fgets($this->fp);
        if ($line === false) { $this->ok = false; return null; }
        return substr($line, 0, -2);
    }

    private function readReply()
    {
        if (!$this->available()) return null;
        $line = $this->readLine();
        if ($line === null || $line === '') { $this->ok = false; return null; }
        $t = $line[0];
        $rest = substr($line, 1);
        switch ($t) {
            case '+': return $rest;
            case '-': return null;
            case ':': return (int)$rest;
            case '$':
                $n = (int)$rest;
                if ($n === -1) return null;
                $data = '';
                $need = $n + 2;
                while ($need > 0) {
                    $chunk = @fread($this->fp, $need);
                    if ($chunk === false || $chunk === '') { $this->ok = false; return null; }
                    $data .= $chunk;
                    $need -= strlen($chunk);
                }
                return substr($data, 0, $n);
            case '*':
                $n = (int)$rest;
                if ($n === -1) return null;
                $arr = [];
                for ($i = 0; $i < $n; $i++) {
                    $arr[] = $this->readReply();
                    if (!$this->ok) return null;
                }
                return $arr;
        }
        $this->ok = false;
        return null;
    }

    public function get($k)                       { return $this->cmd('GET', $k); }
    public function set($k, $v, $ttl = 0)
    {
        return $ttl > 0 ? $this->cmd('SET', $k, $v, 'EX', (int)$ttl) : $this->cmd('SET', $k, $v);
    }
    public function del(...$keys)                 { return $keys ? $this->cmd('DEL', ...$keys) : 0; }
    public function exists($k)                    { return (int)$this->cmd('EXISTS', $k) > 0; }
    public function expire($k, $sec)              { return $this->cmd('EXPIRE', $k, (int)$sec); }
    public function incrBy($k, $n)                { return $this->cmd('INCRBY', $k, (int)$n); }
    public function hSetAll($k, array $map, $ttl = 0)
    {
        if (!$map) return 0;
        $args = ['HSET', $k];
        foreach ($map as $f => $v) { $args[] = (string)$f; $args[] = (string)$v; }
        $r = $this->cmd(...$args);
        if ($ttl > 0) $this->cmd('EXPIRE', $k, (int)$ttl);
        return $r;
    }
    public function hGetAll($k)
    {
        $flat = $this->cmd('HGETALL', $k);
        if (!is_array($flat)) return [];
        $out = [];
        for ($i = 0; $i + 1 < count($flat); $i += 2) { $out[$flat[$i]] = $flat[$i + 1]; }
        return $out;
    }
    public function rPush($k, $v)                 { return $this->cmd('RPUSH', $k, (string)$v); }
    public function lRange($k, $s, $e)            { $r = $this->cmd('LRANGE', $k, (int)$s, (int)$e); return is_array($r) ? $r : []; }
    public function lTrim($k, $s, $e)             { return $this->cmd('LTRIM', $k, (int)$s, (int)$e); }
    public function lLen($k)                      { return (int)$this->cmd('LLEN', $k); }

    public function close()
    {
        if ($this->fp) { @fclose($this->fp); $this->fp = null; }
        $this->ok = false;
    }
}

/**
 * Shared per-request connection. Returns null when Redis is unavailable or
 * disabled in config — callers use `if ($r = redis()) {...}` and fall back
 * to the database otherwise.
 */
function redis()
{
    static $c = null;
    static $init = false;
    if (!$init) {
        $init = true;
        $cfg = $GLOBALS['config']['redis'] ?? [];
        if (!empty($cfg['enabled'])) {
            $c = new RedisClient($cfg['host'] ?? '127.0.0.1', (int)($cfg['port'] ?? 6379), (float)($cfg['timeout'] ?? 1.0));
        }
    }
    return ($c !== null && $c->available()) ? $c : null;
}
