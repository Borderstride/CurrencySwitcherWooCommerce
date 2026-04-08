<?php
/**
 * Floating currency switcher widget template.
 *
 * Variables available from render_switcher_widget():
 *   @var \WP_Post[] $currencies            All published YayCurrency currency posts.
 *   @var string     $current_currency_code Active currency code (e.g. 'EUR').
 *
 * @package MutineerCurrencyGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Human-readable currency names keyed by ISO 4217 code.
 * Extend this list whenever you add a new currency in YayCurrency.
 */
$currency_names = array(
	'AED' => 'Dirham',
	'AUD' => 'Australian Dollar',
	'BRL' => 'Brazilian Real',
	'CAD' => 'Canadian Dollar',
	'CHF' => 'Swiss Franc',
	'CNY' => 'Chinese Yuan',
	'CZK' => 'Czech Koruna',
	'DKK' => 'Danish Krone',
	'EUR' => 'Euro',
	'GBP' => 'British Pound',
	'HKD' => 'Hong Kong Dollar',
	'HUF' => 'Hungarian Forint',
	'IDR' => 'Indonesian Rupiah',
	'ILS' => 'Israeli Shekel',
	'INR' => 'Indian Rupee',
	'JPY' => 'Japanese Yen',
	'KRW' => 'South Korean Won',
	'MXN' => 'Mexican Peso',
	'MYR' => 'Malaysian Ringgit',
	'NOK' => 'Norwegian Krone',
	'NZD' => 'New Zealand Dollar',
	'PHP' => 'Philippine Peso',
	'PLN' => 'Polish Zloty',
	'RON' => 'Romanian Leu',
	'RUB' => 'Russian Ruble',
	'SAR' => 'Saudi Riyal',
	'SEK' => 'Swedish Krona',
	'SGD' => 'Singapore Dollar',
	'THB' => 'Thai Baht',
	'TRY' => 'Turkish Lira',
	'TWD' => 'Taiwanese Dollar',
	'UAH' => 'Ukrainian Hryvnia',
	'USD' => 'US Dollar',
	'ZAR' => 'South African Rand',
);
?>

<div
    id="mcg-currency-switcher"
    role="navigation"
    aria-label="<?php esc_attr_e( 'Currency switcher', 'mutineer-currency-geo' ); ?>"
>
    <button
        class="mcg-trigger"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="mcg-currency-list"
    >
        <!-- Globe icon (inline SVG, no external request) -->
        <svg class="mcg-icon" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <line x1="2" y1="12" x2="22" y2="12"/>
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
        </svg>

        <span class="mcg-current-code"><?php echo esc_html( $current_currency_code ); ?></span>
        <span class="mcg-caret" aria-hidden="true"></span>
    </button>

    <ul
        id="mcg-currency-list"
        class="mcg-dropdown"
        role="listbox"
        aria-label="<?php esc_attr_e( 'Available currencies', 'mutineer-currency-geo' ); ?>"
    >
        <?php foreach ( $currencies as $currency_post ) :
            $code      = $currency_post->post_title; // e.g. 'GBP'
            $symbol    = function_exists( 'get_woocommerce_currency_symbol' )
                            ? get_woocommerce_currency_symbol( $code )
                            : $code;
            $name      = $currency_names[ $code ] ?? $code;
            $is_active = ( $code === $current_currency_code );
        ?>
            <li role="option" aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>">
                <button
                    class="mcg-option<?php echo $is_active ? ' mcg-active' : ''; ?>"
                    data-currency-id="<?php echo esc_attr( $currency_post->ID ); ?>"
                    data-currency-code="<?php echo esc_attr( $code ); ?>"
                    type="button"
                    <?php if ( $is_active ) : ?>
                    aria-current="true"
                    <?php endif; ?>
                >
                    <span class="mcg-symbol" aria-hidden="true"><?php echo esc_html( $symbol ); ?></span>
                    <span class="mcg-label">
                        <span class="mcg-code"><?php echo esc_html( $code ); ?></span>
                        <span class="mcg-name"><?php echo esc_html( $name ); ?></span>
                    </span>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
