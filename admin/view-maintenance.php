<?php
// The reset says what happened: a silent success over a table that still has
// rows is how the old screen lied about the numbers.
$wssf_index_left = isset( $_GET['index_left'] ) ? (int) $_GET['index_left'] : 0;

if ( isset( $_GET['index_reset'], $_GET['index_left'] ) && $wssf_index_left > 0 ) :
?>
<div class="notice notice-error"><p>
    <?php
    echo esc_html( sprintf(
        /* translators: %d: rows left. */
        __( 'Индекс не очищен: в таблице осталось %d строк. Причина — в логе сервера (WSSF index reset).', 'wp-smart-search-frontend' ),
        $wssf_index_left
    ) );
    ?>
</p></div>
<?php endif; ?>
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

    <!-- Индекс -->
<h3 class="wssf-maint-title"><?php esc_html_e( 'Индекс', 'wp-smart-search-frontend' ); ?></h3>
<p class="description">
    <?php esc_html_e(
        'Очистка удаляет записи индекса и словарь терминов; поиск продолжает работать, но до переиндексации отвечает пусто. Действие необратимо.',
        'wp-smart-search-frontend'
    ); ?>
</p>

<div class="wssf-maintenance-row">
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wssf-inline-form"
          onsubmit="return confirm('<?php echo esc_js( __( 'Очистить индекс? Записи будут удалены.', 'wp-smart-search-frontend' ) ); ?>');">
        <?php wp_nonce_field( 'wssf_reset_index' ); ?>
        <input type="hidden" name="action" value="wssf_reset_index">
        <button type="submit" class="button">
            <span class="dashicons dashicons-database-remove"></span>
            <?php esc_html_e( 'Очистить индекс', 'wp-smart-search-frontend' ); ?>
        </button>
    </form>
</div>

<div class="wssf-maintenance-row">
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wssf-inline-form"
          onsubmit="return confirm('<?php echo esc_js( __( 'Удалить таблицы индекса полностью?', 'wp-smart-search-frontend' ) ); ?>');">
        <?php wp_nonce_field( 'wssf_drop_index' ); ?>
        <input type="hidden" name="action" value="wssf_drop_index">
        <button type="submit" class="button button-link-delete">
            <span class="dashicons dashicons-trash"></span>
            <?php esc_html_e( 'Удалить таблицы индекса', 'wp-smart-search-frontend' ); ?>
        </button>
    </form>
</div>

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