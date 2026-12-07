<?php

declare(strict_types=1);

namespace BlooLab\Blootrue\Connect;

use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The BlooTrue account this site is connected to, the same way the WordPress
 * plugin connects (BlooTrue site connections): the owner approves this site
 * on app.blootrue.com/connect/typo3, the browser comes back to the BlooTrue
 * backend module with a single-use code, and the site trades it, server to
 * server, for a token that can only list the account's widgets.
 *
 * Kept in the Registry (sys_registry, never exported config). Disconnecting
 * only stops the list: content elements already on pages keep rendering.
 */
final class Client
{
    public const VERSION = '1.1.0';
    public const PLATFORM = 'typo3';
    private const NS = 'blootrue';
    private const TTL = 300;

    /** The API origin; $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['blootrue']['api'] is for a test stub only. */
    public static function api(): string
    {
        $o = (string)($GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['blootrue']['api'] ?? '');
        return rtrim($o !== '' ? $o : 'https://api.blootrue.com', '/');
    }

    public static function app(): string
    {
        return 'https://app.blootrue.com';
    }

    private static function registry(): Registry
    {
        return GeneralUtility::makeInstance(Registry::class);
    }

    /** ['token', 'name', 'plan', 'connected'] or null. */
    public static function connection(): ?array
    {
        $c = self::registry()->get(self::NS, 'connection');
        return (is_array($c) && is_string($c['token'] ?? null) && $c['token'] !== '') ? $c : null;
    }

    /** Trade the code: ['ok' => bool, 'message' => string]. */
    public static function exchange(string $code, string $site): array
    {
        $res = self::call('POST', '/token', ['code' => $code, 'site' => $site, 'platform' => self::PLATFORM]);
        if ($res['status'] !== 200 || !is_string($res['body']['token'] ?? null) || $res['body']['token'] === '') {
            $msg = is_string($res['body']['message'] ?? null) ? $res['body']['message'] : 'BlooTrue could not finish connecting. Try again.';
            return ['ok' => false, 'message' => mb_substr($msg, 0, 300)];
        }
        $account = is_array($res['body']['account'] ?? null) ? $res['body']['account'] : [];
        self::registry()->set(self::NS, 'connection', [
            'token' => $res['body']['token'],
            'name' => mb_substr((string)($account['name'] ?? ''), 0, 200),
            'plan' => mb_substr((string)($account['plan'] ?? ''), 0, 60),
            'connected' => time(),
        ]);
        self::registry()->remove(self::NS, 'widgets');
        self::report('activated');
        return ['ok' => true, 'message' => ''];
    }

    /** The account's widgets, cached five minutes: [['id','type','name','source']]. */
    public static function widgets(bool $refresh = false): array
    {
        $conn = self::connection();
        if (!$conn) {
            return [];
        }
        $cache = self::registry()->get(self::NS, 'widgets');
        if (!$refresh && is_array($cache) && (int)($cache['at'] ?? 0) > time() - self::TTL && is_array($cache['list'] ?? null)) {
            return $cache['list'];
        }
        $res = self::call('GET', '/widgets', null, $conn['token']);
        if ($res['status'] === 401) {
            self::forget();
            return [];
        }
        $list = [];
        foreach (is_array($res['body']['widgets'] ?? null) ? $res['body']['widgets'] : [] as $w) {
            if (!is_array($w) || !is_string($w['id'] ?? null) || !preg_match('~^[A-Za-z0-9_-]{6,40}$~', $w['id'])) {
                continue;
            }
            $list[] = [
                'id' => $w['id'],
                'type' => in_array($w['type'] ?? '', ['reviews', 'showcase', 'photo-quote', 'video-reviews'], true) ? $w['type'] : 'reviews',
                'name' => mb_substr((string)($w['name'] ?? 'Widget'), 0, 120),
                'source' => is_string($w['source'] ?? null) ? $w['source'] : '',
            ];
        }
        if ($res['status'] === 200) {
            self::registry()->set(self::NS, 'widgets', ['at' => time(), 'list' => $list]);
        }
        return $list;
    }

    /** A widget's saved form: its mount class, which Embed::parse reads. */
    public static function key(array $w): string
    {
        return 'blootrue-' . ($w['type'] === 'reviews' ? 'widget' : $w['type']) . '-' . $w['id'];
    }

    /** TCA itemsProcFunc for tt_content.tx_blootrue_picked. */
    public function items(array &$params): void
    {
        foreach (self::widgets() as $w) {
            $params['items'][] = ['label' => $w['name'] . ' (' . ($w['type'] === 'reviews' ? ($w['source'] ?: 'reviews') : $w['type']) . ')', 'value' => self::key($w)];
        }
    }

    /** Tell BlooTrue (best effort), then forget the token. */
    public static function disconnect(): void
    {
        $conn = self::connection();
        if ($conn) {
            self::call('DELETE', '/me', null, $conn['token']);
        }
        self::forget();
    }

    /** activated / deactivated / uninstalled, so BlooTrue's install counts are real. */
    public static function report(string $event): void
    {
        $conn = self::connection();
        if ($conn && in_array($event, ['activated', 'deactivated', 'uninstalled'], true)) {
            self::call('POST', '/me/events', ['event' => $event, 'version' => self::VERSION], $conn['token']);
        }
    }

    private static function forget(): void
    {
        self::registry()->remove(self::NS, 'connection');
        self::registry()->remove(self::NS, 'widgets');
    }

    /** One call to /api/site-connections. Never throws; 10 s. */
    private static function call(string $method, string $path, ?array $json, ?string $token = null): array
    {
        $opts = ['timeout' => 10, 'connect_timeout' => 3, 'http_errors' => false, 'headers' => ['Accept' => 'application/json', 'User-Agent' => 'BlooTrue-TYPO3/' . self::VERSION]];
        if ($json !== null) {
            $opts['json'] = $json;
        }
        if ($token !== null) {
            $opts['headers']['Authorization'] = 'Bearer ' . $token;
        }
        try {
            $r = GeneralUtility::makeInstance(RequestFactory::class)->request(self::api() . '/api/site-connections' . $path, $method, $opts);
            $body = json_decode((string)$r->getBody(), true);
            return ['status' => $r->getStatusCode(), 'body' => is_array($body) ? $body : []];
        } catch (\Throwable) {
            return ['status' => 0, 'body' => []];
        }
    }
}
