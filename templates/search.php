<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

$raw_s = '';
if ( isset( $_GET['s'] ) ) {
    $raw_s = wp_unslash( $_GET['s'] );
    if ( ! is_string( $raw_s ) ) { $raw_s = ''; }
}
if ( $raw_s === '' && ! empty( $_SERVER['REQUEST_URI'] ) ) {
    $request_uri = (string) $_SERVER['REQUEST_URI'];
    $q_pos       = strpos( $request_uri, '?' );
    if ( $q_pos !== false ) {
        $qs     = substr( $request_uri, $q_pos + 1 );
        $params = [];
        parse_str( $qs, $params );
        if ( isset( $params['s'] ) && is_string( $params['s'] ) ) {
            $raw_s = $params['s'];
        }
    }
}
if ( $raw_s === '' ) { $raw_s = get_search_query(); }

$initial_query = is_string( $raw_s ) ? trim( $raw_s ) : '';
$min_len       = \WSSF\Plugin::get_min_len();
$query_len     = mb_strlen( $initial_query );
$is_too_short  = ( $initial_query !== '' && $query_len < $min_len );
$has_query     = $initial_query !== '';

$current_cat  = isset( $_GET['cat'] ) ? absint( wp_unslash( $_GET['cat'] ) ) : 0;
$current_type = isset( $_GET['pt'] ) ? sanitize_key( wp_unslash( $_GET['pt'] ) ) : '';

$post_types = \WSSF\Search_Engine::get_post_types();
if ( ! in_array( $current_type, $post_types, true ) ) {
    $current_type = '';
}

$type_labels = [];
foreach ( $post_types as $pt ) {
    $obj = get_post_type_object( $pt );
    if ( $obj && isset( $obj->labels->name ) && (string) $obj->labels->name !== '' ) {
        $type_labels[ $pt ] = (string) $obj->labels->name;
    } else {
        $type_labels[ $pt ] = $pt;
    }
}

$categories = get_categories( [ 'hide_empty' => false ] );

// Chips under the form: examples built from the visitor's own words.
// Every word is reduced to letters and digits before it is shown or put into
// a URL, so a query like <script> or "' onmouseover= can only ever become an
// empty sample: nothing from the request reaches the markup unescaped.
$wssf_sample_words = [];

// The words come from whatever the request actually carries: the template's own
// variable first, then the raw parameter, then WordPress' idea of the query.
// A page reached without a query keeps the neutral placeholders.
$wssf_sample_raw = (string) $initial_query;

if ( '' === trim( $wssf_sample_raw ) && isset( $_GET['s'] ) && is_string( $_GET['s'] ) ) {
    $wssf_sample_raw = wp_unslash( $_GET['s'] );
}

if ( '' === trim( $wssf_sample_raw ) && function_exists( 'get_search_query' ) ) {
    $wssf_sample_raw = (string) get_search_query( false );
}

$wssf_sample_raw = wp_strip_all_tags( $wssf_sample_raw );

foreach ( (array) preg_split( '/\s+/u', $wssf_sample_raw, -1, PREG_SPLIT_NO_EMPTY ) as $wssf_word ) {
    $wssf_word = preg_replace( '/[^\p{L}\p{N}_-]+/u', '', (string) $wssf_word );

    if ( '' === $wssf_word || mb_strlen( $wssf_word ) > 32 ) {
        continue;
    }

    $wssf_sample_words[] = $wssf_word;

    if ( count( $wssf_sample_words ) >= 2 ) {
        break;
    }
}

$wssf_w1 = $wssf_sample_words[0] ?? 'слово';
$wssf_w2 = $wssf_sample_words[1] ?? 'слово';

// Recomputed here, in the same scope as the chips, so a page that reaches the
// template by another route still gets its own words instead of placeholders.
$wssf_words_now = [];
$wssf_source    = trim( (string) $initial_query );

if ( '' === $wssf_source && isset( $_GET['s'] ) && is_string( $_GET['s'] ) ) {
    $wssf_source = trim( (string) wp_unslash( $_GET['s'] ) );
}

if ( '' === $wssf_source && function_exists( 'get_search_query' ) ) {
    $wssf_source = trim( (string) get_search_query( false ) );
}

foreach ( (array) preg_split( '/\s+/u', wp_strip_all_tags( $wssf_source ), -1, PREG_SPLIT_NO_EMPTY ) as $wssf_word ) {
    $wssf_word = preg_replace( '/[^\p{L}\p{N}_-]+/u', '', (string) $wssf_word );

    if ( '' === $wssf_word || mb_strlen( $wssf_word ) > 32 ) {
        continue;
    }

    $wssf_words_now[] = $wssf_word;

    if ( count( $wssf_words_now ) >= 2 ) {
        break;
    }
}

// Last resort: a query that consists only of characters the filter strips still
// deserves to appear in the chips, otherwise the row looks broken next to a
// visible search term.
if ( empty( $wssf_words_now ) && '' !== $wssf_source ) {
    $wssf_words_now = [ mb_substr( $wssf_source, 0, 32 ) ];
}

$wssf_w1 = $wssf_words_now[0] ?? $wssf_w1;
$wssf_w2 = $wssf_words_now[1] ?? $wssf_w2;

$wssf_sample_words = $wssf_words_now;

$wssf_syntax_samples = [
    __( 'фраза', 'wp-smart-search-frontend' )   => '"' . $wssf_w1 . ' ' . $wssf_w2 . '"',
    __( 'или', 'wp-smart-search-frontend' )     => $wssf_w1 . ' OR ' . $wssf_w2,
    __( 'без', 'wp-smart-search-frontend' )     => $wssf_w1 . ' -' . $wssf_w2,
    __( 'метка', 'wp-smart-search-frontend' )   => 'tag:' . $wssf_w1,
    __( 'сайт', 'wp-smart-search-frontend' )    => 'site:' . $wssf_w1,
];
?>

<style>.wssf-syntax-line{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:10px 0 0;font-size:12px;line-height:1.4}.wssf-syntax-lead{opacity:.55}.wssf-syntax-line+.wssf-did-you-mean-slot{margin-top:10px}a.wssf-syntax-item{text-decoration:none;transition:background .15s ease,color .15s ease}a.wssf-syntax-item:hover,a.wssf-syntax-item:focus-visible{background:rgba(127,127,127,.26);color:#fff;outline:none}.wssf-syntax-item{display:inline-flex;align-items:center;gap:6px;padding:3px 9px;border-radius:999px;background:rgba(127,127,127,.14);color:rgba(255,255,255,.62);border:1px solid rgba(127,127,127,.22)}.wssf-syntax-item b{font-weight:600;opacity:.8}.wssf-syntax-item code{font-family:inherit;font-size:12px;color:rgba(255,255,255,.92);white-space:nowrap}@media (prefers-color-scheme:light){.wssf-syntax-item{background:rgba(0,0,0,.05);color:rgba(0,0,0,.6);border-color:rgba(0,0,0,.1)}.wssf-syntax-item code{color:rgba(0,0,0,.85)}}@media (max-width:600px){.wssf-syntax-line{gap:6px}.wssf-syntax-item{padding:2px 7px}}</style>
<main id="primary" class="site-main">
    <div class="site-main-inner">
        <div class="wssf-wrap">

            <h1 class="wssf-title">
                <?php
                printf(
                    esc_html__( 'Результаты поиска: %s', 'wp-smart-search-frontend' ),
                    '<span id="wssf-title-query">' . esc_html( $initial_query ) . '</span>'
                );
                ?>
            </h1>

            <form role="search" method="get" class="wssf-search-form"
                  action="<?php echo esc_url( home_url( '/' ) ); ?>">

                <div class="wssf-input-wrap">
                    <input type="search"
                           name="s"
                           id="wssf-input"
                           class="wssf-input<?php if ( $is_too_short ) { echo ' wssf-input--error'; } ?>"
                           value="<?php echo esc_attr( $initial_query ); ?>"
                           placeholder="<?php echo esc_attr_x( 'Поиск…', 'placeholder', 'wp-smart-search-frontend' ); ?>"
                           aria-label="<?php esc_attr_e( 'Поиск', 'wp-smart-search-frontend' ); ?>"
                           <?php if ( $is_too_short ) { echo 'aria-invalid="true"'; } ?>
                           autocomplete="off" />

                    <button type="button"
                            id="wssf-clear"
                            class="wssf-clear"
                            aria-label="<?php esc_attr_e( 'Очистить строку поиска', 'wp-smart-search-frontend' ); ?>"
                            title="<?php esc_attr_e( 'Очистить', 'wp-smart-search-frontend' ); ?>"
                            <?php if ( ! $has_query ) { echo 'hidden'; } ?>>
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>



                <?php if ( ! empty( $categories ) ) : ?>
                    <select name="cat" id="wssf-cat" class="wssf-select"
                            aria-label="<?php esc_attr_e( 'Фильтр по категории', 'wp-smart-search-frontend' ); ?>">
                        <option value=""><?php esc_html_e( 'Все категории', 'wp-smart-search-frontend' ); ?></option>
                        <?php foreach ( $categories as $cat ) : ?>
                            <option value="<?php echo esc_attr( $cat->term_id ); ?>"
                                <?php selected( $current_cat, (int) $cat->term_id ); ?>>
                                <?php echo esc_html( $cat->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <?php if ( ! empty( $post_types ) ) : ?>
                    <select name="pt" id="wssf-type" class="wssf-select"
                            aria-label="<?php esc_attr_e( 'Тип контента', 'wp-smart-search-frontend' ); ?>">
                        <option value="" <?php selected( $current_type, '' ); ?>>
                            <?php esc_html_e( 'Всё', 'wp-smart-search-frontend' ); ?>
                        </option>
                        <?php foreach ( $post_types as $pt ) : ?>
                            <option value="<?php echo esc_attr( $pt ); ?>"
                                <?php selected( $current_type, $pt ); ?>>
                                <?php echo esc_html( $type_labels[ $pt ] ?? $pt ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <button type="submit" class="wssf-submit">
                    <?php esc_html_e( 'Найти', 'wp-smart-search-frontend' ); ?>
                </button>

                <?php
                // Hidden fields of the CleanTalk check: empty unless the
                // integration is active (see \WSSF\CleanTalk::active()).
                echo \WSSF\CleanTalk::form_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- third-party CleanTalk markup, returned only when the integration is active.
                ?>
            </form>
            <?php
            // The hint sits in the space that already exists between the form and
            // the tag list: plain text, no popover, nothing to break.
            ?>
            <div class="wssf-syntax-line" role="note" id="wssf-syntax">
                <?php if ( ! empty( $wssf_sample_words ) ) : ?>
                <span class="wssf-syntax-lead"><?php
                    echo esc_html( sprintf(
                        /* translators: %s: the searched query. */
                        __( 'Разбор запроса «%s»:', 'wp-smart-search-frontend' ),
                        implode( ' ', $wssf_sample_words )
                    ) );
                ?> </span>
                <?php endif; ?>
                
                <?php foreach ( $wssf_syntax_samples as $wssf_label => $wssf_sample ) :
                    // add_query_arg() encodes the value; esc_url() is the last word
                    // before it reaches an attribute, and esc_html() covers the text.
                    $wssf_href = esc_url( add_query_arg( 's', $wssf_sample, home_url( '/' ) ) );
                ?>
                    <a class="wssf-syntax-item"
                       href="<?php echo $wssf_href; ?>"
                       title="<?php echo esc_attr( sprintf( /* translators: %s: example query. */ __( 'Искать: %s', 'wp-smart-search-frontend' ), $wssf_sample ) ); ?>">
                        <b><?php echo esc_html( $wssf_label ); ?></b>
                        <code><?php echo esc_html( $wssf_sample ); ?></code>
                    </a>
                <?php endforeach; ?>
            </div>


            <div id="wssf-did-you-mean-slot" class="wssf-did-you-mean-slot"></div>

            <button type="button" id="wssf-filters-toggle" class="wssf-filters-toggle"
                    aria-expanded="false" aria-controls="wssf-facets-panel">
                <span class="wssf-filters-toggle-icon" aria-hidden="true">⚙</span>
                <span class="wssf-filters-toggle-label"><?php esc_html_e( 'Фильтры', 'wp-smart-search-frontend' ); ?></span>
                <span class="wssf-filters-toggle-badge" hidden>0</span>
            </button>

            <div class="wssf-active-filters" id="wssf-active-filters" hidden></div>

            <div class="wssf-progress" id="wssf-progress" aria-hidden="true">
                <div class="wssf-progress-bar"></div>
            </div>

            <div id="wssf-status" class="wssf-status" role="status" aria-live="polite"><?php
                if ( $is_too_short ) {
                    printf(
                        esc_html__( 'Введите не менее %d символов', 'wp-smart-search-frontend' ),
                        $min_len
                    );
                }
            ?></div>

            <div id="wssf-results" class="wssf-results"></div>

        </div>
    </div>
</main>

<div class="wssf-facets-panel" id="wssf-facets-panel" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="wssf-facets-panel-header">
        <span class="wssf-facets-panel-title"><?php esc_html_e( 'Фильтры', 'wp-smart-search-frontend' ); ?></span>
        <button type="button" class="wssf-facets-panel-close" id="wssf-facets-close"
                aria-label="<?php esc_attr_e( 'Закрыть', 'wp-smart-search-frontend' ); ?>">×</button>
    </div>
    <div class="wssf-facets-panel-body"></div>
</div>
<div class="wssf-facets-backdrop" id="wssf-facets-backdrop" hidden></div>

<?php
get_footer();