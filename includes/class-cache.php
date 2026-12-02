<?php
declare(strict_types=1);

namespace WSSF;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Cache facade without a cache.
 *
 * There is no backend. The previous version talked to a cache server, and on a
 * busy search box that server grew until the kernel killed it; the owner's
 * decision was to remove the cache entirely and let the index answer.
 *
 * The class stays because callers ask it for a generation number and expect a
 * rate limiter to exist. Everything that read or wrote a cache is a no-op:
 * get() returns null, set() does nothing, delete() does nothing. A miss is the
 * only possible outcome, and that is not an error.
 */
final class Cache {

    private const CACHE_GEN_OPTION = 'wssf_cache_gen';

    /** Search results are recomputed now; the TTL is kept for callers. */
    private const CACHE_TTL = 0;

    /**
     * TTL callers may pass around. Zero: nothing is stored.
     */
    public static function default_ttl(): int {
        return self::CACHE_TTL;
    }

    /**
     * Active backend. There is none, and the answer says so.
     */
    public static function backend(): string {
        return 'none';
    }

    public static function is_available(): bool {
        return false;
    }

    /* ============================================================
     *  Read / write
     * ============================================================ */

    /**
     * Cached value: always absent.
     *
     * @param string $key Cache key.
     */
    public function get( string $key ): ?array {
        return null;
    }

    /**
     * Stores a value: never stored.
     *
     * @param string   $key   Cache key.
     * @param array    $value Value.
     * @param int|null $ttl   Seconds.
     */
    public function set( string $key, array $value, ?int $ttl = null ): void {
    }

    /**
     * Drops a value: nothing to drop.
     *
     * @param string $key Cache key.
     */
    public function delete( string $key ): void {
    }

    /**
     * Increments a counter and returns the new value, or null when the cache server is
     * the only counter and it is gone.
     *
     * The limiter must exist without a cache, so callers fall back to a
     * transient when this returns null — see Security::rate_limit_incr().
     *
     * @param string $key    Counter key.
     * @param int    $window Seconds.
     */
    public function rate_incr( string $key, int $window ): ?int {
        return null;
    }

    /* ============================================================
     *  Generation
     * ============================================================ */

    /**
     * Cache generation counter.
     */
    public function generation(): int {
        return (int) get_option( self::CACHE_GEN_OPTION, 0 );
    }

    /**
     * Invalidates everything built from the previous generation.
     */
    public function bump_generation(): void {
        $value = (int) get_option( self::CACHE_GEN_OPTION, 0 );
        update_option( self::CACHE_GEN_OPTION, $value + 1, true );
    }

    /* ============================================================
     *  Cleanup helpers used by the maintenance screen
     * ============================================================ */

    /**
     * Removes transient rows whose key starts with $prefix.
     *
     * Older plugin versions wrote their cache into wp_options; the sweep is
     * still useful on an upgraded site.
     *
     * @param string $prefix Key prefix.
     */
    /**
     * Deletes wp_options rows whose name starts with $prefix.
     *
     * The maintenance screen clears bookkeeping that lives in options rather
     * than in a transient; a prefix sweep is the only way to reach those keys
     * without knowing each one.
     *
     * @param string $prefix Option name prefix.
     */
    public function delete_options_by_prefix( string $prefix ): int {
        if ( '' === $prefix ) {
            return 0;
        }

        global $wpdb;

        $like = $wpdb->esc_like( $prefix ) . '%';
        $rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                $like
            )
        );

        $removed = 0;

        foreach ( (array) $rows as $name ) {
            if ( delete_option( (string) $name ) ) {
                $removed++;
            }
        }

        return $removed;
    }

    public function delete_transients_by_prefix( string $prefix ): int {
        if ( ! preg_match( '/^[a-zA-Z0-9_]+$/', $prefix ) ) {
            return 0;
        }

        global $wpdb;

        $like = $wpdb->esc_like( '_transient_wssf_' . $prefix ) . '%';
        $rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                $like
            )
        );

        $removed = 0;

        foreach ( (array) $rows as $name ) {
            $key = substr( (string) $name, strlen( '_transient_' ) );

            if ( delete_transient( $key ) ) {
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Drops the rate-limit transients.
     *
     * The counters live in wp_options now, so the group is a prefix sweep.
     */
    public function flush_rate_limit_group(): int {
        return $this->delete_transients_by_prefix( 'rl_' );
    }
}
