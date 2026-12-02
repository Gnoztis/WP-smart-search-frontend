<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'manage_options' ) ) { return; }

$stats = \WSSF\Admin_Actions::get_index_stats();

$cron_status   = \WSSF\Hooks::instance( \WSSF\Plugin::instance() )->get_cron_status();
$cron_on       = (bool) $cron_status['enabled'];
$cron_next     = (int) $cron_status['next_run'];
$cron_last_run = (string) $cron_status['last_run'];
$cron_last_res = is_array( $cron_status['last_result'] ) ? $cron_status['last_result'] : [];
?>

<div class="card wssf-card">
    <h2><span class="dashicons dashicons-admin-tools"></span>
        <?php esc_html_e( 'Обслуживание', 'wp-smart-search-frontend' ); ?>
    </h2>

    <p class="description">
        <?php esc_html_e(
            'Очистка индекса и кешей. Действия необратимы; после сброса индекса поиск временно работает через LIKE-fallback.',
            'wp-smart-search-frontend'
        ); ?>
    </p>

    <!-- Все кеши -->
    <h3 class="wssf-maint-title"><?php esc_html_e( 'Все кеши', 'wp-smart-search-frontend' ); ?></h3>
    <p class="description">
        <?php esc_html_e(
            'Очищает кеш поиска, вердикты CleanTalk, rate-limit и транзиенты диагностики за один клик. Индекс не трогается.',
            'wp-smart-search-frontend'
        ); ?>
    </p>

    <div class="wssf-maintenance-row">
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wssf-inline-form"
              onsubmit="return confirm('<?php echo esc_js( __( 'Очистить все кеши?', 'wp-smart-search-frontend' ) ); ?>');">
            <?php wp_nonce_field( 'wssf_clear_all_caches' ); ?>
            <input type="hidden" name="action" value="wssf_clear_all_caches">
            <button type="submit" class="button button-primary">
                <span class="dashicons dashicons-update-alt"></span>
                <?php esc_html_e( 'Очистить всё', 'wp-smart-search-frontend' ); ?>
            </button>
        </form>
    </div>
</div>