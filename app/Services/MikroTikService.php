<?php

namespace App\Services;

use Exception;

class MikroTikService
{
    protected $host;
    protected $user;
    protected $pass;
    protected $port;

    protected $socket;
    protected $reconnectAttempts = 3;
    protected $timeout = 10;

    public function __construct()
    {
        $this->host = config('services.mikrotik.host');
        $this->user = config('services.mikrotik.user');
        $this->pass = config('services.mikrotik.pass');
        $this->port = 8728;

        $this->connect();
    }

    
    /* ============================================================
     * AUTO RECONNECT
     * ============================================================ */
    private function ensureConnection()
    {
        if ($this->socket && is_resource($this->socket)) {
            return true;
        }

        return $this->reconnect();
    }

    private function reconnect()
    {
        $attempt = 0;

        while ($attempt < $this->reconnectAttempts) {
            $attempt++;

            try {
                $this->connect();
                return true;
            } catch (\Throwable $e) {
                if ($attempt >= $this->reconnectAttempts) {
                    throw new Exception("RouterOS reconnect failed: " . $e->getMessage());
                }

                sleep(1);
            }
        }

        return false;
    }

    /* ============================================================
     * CONNECT + LOGIN
     * ============================================================ */
    private function connect()
    {
        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);

        if (!$this->socket) {
            throw new Exception("Could not connect RouterOS: $errstr ($errno)");
        }

        $this->writeWord('/login');
        $this->writeWord('=name=' . $this->user);
        $this->writeWord('=password=' . $this->pass);
        $this->writeWord('');

        $this->readRaw(); // ignore login reply
    }

    /* ============================================================
     * WRITE (SAFE)
     * ============================================================ */
    private function write($command, $params = [])
    {
        $this->ensureConnection();

        try {
            $this->writeWord($command);

            foreach ($params as $p) {
                $this->writeWord($p);
            }

            $this->writeWord('');
        } catch (\Throwable $e) {
            $this->reconnect();
            $this->write($command, $params);
        }
    }

    private function writeWord($word)
    {
        $len = strlen($word);
        fwrite($this->socket, $this->encodeLength($len) . $word);
    }

    private function encodeLength($len)
    {
        if ($len < 0x80) {
            return chr($len);
        } else if ($len < 0x4000) {
            return chr(($len >> 8) | 0x80) . chr($len & 0xFF);
        } else if ($len < 0x200000) {
            return chr(($len >> 16) | 0xC0) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        } else if ($len < 0x10000000) {
            return chr(($len >> 24) | 0xE0) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        } else {
            return chr(($len >> 32) | 0xF0) . chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF)
                . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        }
    }

    /* ============================================================
     * READ (SAFE)
     * ============================================================ */
    private function readRaw()
    {
        $this->ensureConnection();

        try {
            $reply = [];

            while (true) {
                $word = $this->readWord();
                if ($word === null) break;
                $reply[] = $word;
                if ($word === '!done') break;
            }

            return $reply;

        } catch (\Throwable $e) {
            $this->reconnect();
            return $this->readRaw();
        }
    }

    private function readWord()
    {
        $len = $this->readLength();
        if ($len < 0) return null;
        if ($len === 0) return '';

        return fread($this->socket, $len);
    }

    private function readLength()
    {
        $c = ord(fgetc($this->socket));

        if ($c < 0x80) {
            return $c;
        }
        if (($c & 0xC0) == 0x80) {
            $c = $c & 0x3F;
            $c2 = ord(fgetc($this->socket));
            return ($c << 8) + $c2;
        }
        if (($c & 0xE0) == 0xC0) {
            $c = $c & 0x1F;
            $c2 = ord(fgetc($this->socket));
            $c3 = ord(fgetc($this->socket));
            return ($c << 16) + ($c2 << 8) + $c3;
        }
        if (($c & 0xF0) == 0xE0) {
            $c = $c & 0x0F;
            $c2 = ord(fgetc($this->socket));
            $c3 = ord(fgetc($this->socket));
            $c4 = ord(fgetc($this->socket));
            return ($c << 24) + ($c2 << 16) + ($c3 << 8) + $c4;
        }
        if (($c & 0xF8) == 0xF0) {
            $c = $c & 0x07;
            $c2 = ord(fgetc($this->socket));
            $c3 = ord(fgetc($this->socket));
            $c4 = ord(fgetc($this->socket));
            $c5 = ord(fgetc($this->socket));
            return ($c << 32) + ($c2 << 24) + ($c3 << 16) + ($c4 << 8) + $c5;
        }

        return -1;
    }

    /* ============================================================
     * PARSER
     * ============================================================ */
    private function parseResponse($raw)
    {
        $rows = [];
        $current = [];

        foreach ($raw as $line) {

            if ($line === '!done') {
                if (!empty($current)) {
                    $rows[] = $current;
                }
                break;
            }

            if ($line === '!re') {
                if (!empty($current)) {
                    $rows[] = $current;
                }
                $current = [];
            } elseif (substr($line, 0, 1) === '=') {
                list($key, $val) = explode('=', substr($line, 1), 2);
                $current[$key] = $val;
            }
        }

        return $rows;
    }

    /* ============================================================
     * PUBLIC COMMAND API
     * ============================================================ */
    public function command($path, $params = [])
    {
        $this->write($path, $params);
        $raw = $this->readRaw();
        return $this->parseResponse($raw);
    }

    /* ============================================================
     * FIREWALL ADDRESS LIST OPS
     * ============================================================ */
    public function firewallAddressList($list)
    {
        return $this->command('/ip/firewall/address-list/print', ['?list='.$list]);
    }

    public function addAddressList($list, $address, $comment = null)
    {
        $params = [
            '=list=' . $list,
            '=address=' . $address,
        ];

        if ($comment) {
            $params[] = '=comment=' . $comment;
        }

        return $this->command('/ip/firewall/address-list/add', $params);
    }

    public function removeAddressList($id)
    {
        return $this->command('/ip/firewall/address-list/remove', [
            '=.id=' . $id,
        ]);
    }

    public function setAddressList($id, $data = [])
    {
        $params = ['=.id=' . $id];

        foreach ($data as $key => $val) {
            $params[] = '=' . $key . '=' . $val;
        } 
        return $this->command('/ip/firewall/address-list/set', $params);
    }
    
    public function disableByComment($list, $keyword, $status)
    {
        // Step 1: print all
        $rows = $this->command('/ip/firewall/address-list/print', [
            '?list=' . $list
        ]);

        // Step 2: manual filter
        $filtered = array_filter($rows, function($row) use ($keyword) {
            return isset($row['comment']) &&
                stripos($row['comment'], $keyword) !== false;
        });

        // Step 3: update
        foreach ($filtered as $row) {
            $this->command('/ip/firewall/address-list/set', [
                '=.id=' . $row['.id'],
                '=disabled='.$status
            ]);
        }

        return count($filtered);
    }

     


}