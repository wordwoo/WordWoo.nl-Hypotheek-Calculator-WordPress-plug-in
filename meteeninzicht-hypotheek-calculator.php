<?php
/**
 * Plugin Name: WordWoo.nl Hypotheek Calculator
 * Description: Voeg de WordWoo.nl Hypotheek Calculator toe via shortcode.
 * Plugin URI: https://wordwoo.nl
 * Version: 1.5.0
 * Requires at least: 6.0
 * Requires PHP: 7.2
 * Author: WordWoo.nl
 * Author URI: https://wordwoo.nl
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: WordWoo.nl Hypotheek Calculator
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

register_activation_hook(__FILE__, ['MIHC_Hypotheek_Calculator_Plugin', 'activate']);

final class MIHC_Hypotheek_Calculator_Plugin
{
    public const VERSION = '1.5.0';
    public const SHORTCODE = 'meteeninzicht_hypotheek_calculator';

    private const SETTINGS_SLUG = 'mihc-hypotheek-calculator';
    private const OPTION_KEY = 'mihc_settings';

    public function hooks(): void
    {
        add_shortcode(self::SHORTCODE, [$this, 'render_shortcode']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);

        // Enqueue assets early on pages that contain the shortcode.
        // This is important for themes/plugins that load page content dynamically.
        add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue_assets_for_shortcode'], 20);

        // Toon extra links onder de plugin op het Plugins-overzicht (wp-admin > Plugins).
        add_filter('plugin_row_meta', [$this, 'add_plugin_row_meta'], 10, 2);

        // Instellingenpagina (wp-admin > Instellingen).
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);

        // Voeg snelle "Instellingen" link toe in het plugin-overzicht.
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'add_settings_action_link']);

        // Output custom CSS on frontend if enabled.
        add_action('wp_head', [$this, 'output_custom_css'], 100);
    }

    public static function activate(): void
    {
        $option_key = self::OPTION_KEY;
        if (get_option($option_key, null) === null) {
            // Set defaults on first activation.
            $instance = new self();
            add_option($option_key, $instance->default_settings());
        }
    }

    /**
     * Adds a Settings link next to "Deactivate" on the Plugins page.
     *
     * @param string[] $links
     * @return string[]
     */
    public function add_settings_action_link(array $links): array
    {
        $url = admin_url('options-general.php?page=' . self::SETTINGS_SLUG);
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            esc_url($url),
            esc_html__('Instellingen', 'WordWoo.nl Hypotheek Calculator')
        );

        array_unshift($links, $settings_link);
        return $links;
    }

    public function register_settings_page(): void
    {
        add_options_page(
            __('Hypotheek Calculator', 'WordWoo.nl Hypotheek Calculator'),
            __('Hypotheek Calculator', 'WordWoo.nl Hypotheek Calculator'),
            'manage_options',
            self::SETTINGS_SLUG,
            [$this, 'render_settings_page']
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function default_settings(): array
    {
        return [
            'layout' => [
                // max-width for the calculator container (CSS length value)
                'max_width' => '1400px',
                // font-family for the calculator
                'font_family' => '',
                // calculator orientation: vertical (default) or horizontal
                'calculator_orientation' => 'vertical',
            ],
            'defaults' => [
                // default tax rate for calculations
                'tax_rate' => '36.93-2',
            ],
            'tax_rates' => [
                // configurable tax rate percentages
                'rate_1' => '36.93',  // Schijf 1
                'rate_2' => '36.93',  // Schijf 2
                'rate_3' => '49.50',  // Schijf 3
            ],
            'colors' => [
                'primary' => '#007bff',
                'primary_dark' => '#0056b3',
                'border' => '#e9ecef',
                'bg' => '#f8f9fa',
                'container_bg' => '#ffffff',
                'text' => '#333333',
                'text_muted' => '#666666',
                'accent_bg' => '#e7f1ff',
                'success' => '#28a745',
            ],
            'display' => [
                'show_intro' => false,
                'show_features' => true,
                'show_monthly_overview' => true,
                'show_amortization_table' => true,
                'enable_details_modal' => true,
                'enable_tooltips' => true,
                'show_credit_link' => false,
            ],
            'custom_css' => [
                'enabled' => false,
                'css' => '',
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function get_settings(): array
    {
        $saved = get_option(self::OPTION_KEY);
        if (!is_array($saved)) {
            $saved = [];
        }

        $defaults = $this->default_settings();
        return array_replace_recursive($defaults, $saved);
    }

    public function register_settings(): void
    {
        register_setting(
            'mihc_settings_group',
            self::OPTION_KEY,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default' => $this->default_settings(),
            ]
        );

        add_settings_section(
            'mihc_section_layout',
            __('Layout', 'WordWoo.nl Hypotheek Calculator'),
            function () {
                echo '<p>' . esc_html__('Pas de breedte van de calculator aan (maximale breedte van de container).', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG
        );

        $plugin = $this;
        add_settings_field(
            'mihc_layout_max_width',
            __('Maximale breedte', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_text_field('layout', 'max_width', __('Bijv. 1200px of 100%', 'WordWoo.nl Hypotheek Calculator')); },
            self::SETTINGS_SLUG,
            'mihc_section_layout'
        );

        add_settings_field(
            'mihc_layout_font_family',
            __('Lettertype (font-family)', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_text_field('layout', 'font_family', __('Bijv. Arial, sans-serif of laat leeg voor standaard', 'WordWoo.nl Hypotheek Calculator')); },
            self::SETTINGS_SLUG,
            'mihc_section_layout'
        );

        add_settings_field(
            'mihc_layout_calculator_orientation',
            __('Calculator oriëntatie', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_select_field('layout', 'calculator_orientation', [
                'vertical' => __('Verticaal (standaard - invoer links, resultaten rechts)', 'WordWoo.nl Hypotheek Calculator'),
                'horizontal' => __('Horizontaal (invoer boven, resultaten onder)', 'WordWoo.nl Hypotheek Calculator'),
            ]); },
            self::SETTINGS_SLUG,
            'mihc_section_layout'
        );

        add_settings_section(
            'mihc_section_defaults',
            __('Standaardwaarden', 'WordWoo.nl Hypotheek Calculator'),
            function () {
                echo '<p>' . esc_html__('Stel de standaardwaarden in voor de calculator. Deze kunnen per shortcode overschreven worden.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG
        );

        add_settings_field(
            'mihc_defaults_tax_rate',
            __('Standaard belastingtarief', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { 
                $settings = $plugin->get_settings();
                $rate_1 = $settings['tax_rates']['rate_1'] ?? '36.93';
                $rate_2 = $settings['tax_rates']['rate_2'] ?? '36.93';
                $rate_3 = $settings['tax_rates']['rate_3'] ?? '49.50';
                
                return $plugin->render_select_field('defaults', 'tax_rate', [
                    $rate_1 . '-1' => sprintf(__('Schijf 1: Tot €38.441 (%s%%)', 'WordWoo.nl Hypotheek Calculator'), $rate_1),
                    $rate_2 . '-2' => sprintf(__('Schijf 2: €38.441 t/m €76.817 (%s%%)', 'WordWoo.nl Hypotheek Calculator'), $rate_2),
                    $rate_3 . '-3' => sprintf(__('Schijf 3: Boven €76.817 (%s%%)', 'WordWoo.nl Hypotheek Calculator'), $rate_3),
                ]);
            },
            self::SETTINGS_SLUG,
            'mihc_section_defaults'
        );

        add_settings_section(
            'mihc_section_tax_rates',
            __('Belastingtarieven', 'WordWoo.nl Hypotheek Calculator'),
            function () {
                echo '<p>' . esc_html__('Pas de belastingtarieven aan voor de hypotheekrenteaftrek berekening. Deze percentages worden gebruikt in de calculator.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG
        );

        add_settings_field(
            'mihc_tax_rates_rate_1',
            __('Tarief schijf 1 (%)', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { 
                $plugin->render_text_field('tax_rates', 'rate_1', '36.93');
                echo '<p class="description">' . esc_html__('Belastingtarief voor schijf 1 (tot €38.441). Bijvoorbeeld: 36.93', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG,
            'mihc_section_tax_rates'
        );

        add_settings_field(
            'mihc_tax_rates_rate_2',
            __('Tarief schijf 2 (%)', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { 
                $plugin->render_text_field('tax_rates', 'rate_2', '36.93');
                echo '<p class="description">' . esc_html__('Belastingtarief voor schijf 2 (€38.441 t/m €76.817). Bijvoorbeeld: 36.93', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG,
            'mihc_section_tax_rates'
        );

        add_settings_field(
            'mihc_tax_rates_rate_3',
            __('Tarief schijf 3 (%)', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { 
                $plugin->render_text_field('tax_rates', 'rate_3', '49.50');
                echo '<p class="description">' . esc_html__('Belastingtarief voor schijf 3 (boven €76.817). Bijvoorbeeld: 49.50', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG,
            'mihc_section_tax_rates'
        );

        add_settings_section(
            'mihc_section_display',
            __('Weergave', 'WordWoo.nl Hypotheek Calculator'),
            function () {
                echo '<p>' . esc_html__('Kies welke onderdelen van de calculator zichtbaar zijn op de website.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG
        );

        add_settings_field(
            'mihc_show_intro',
            __('Intro tonen', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_checkbox_field('display', 'show_intro'); },
            self::SETTINGS_SLUG,
            'mihc_section_display'
        );

        add_settings_field(
            'mihc_show_features',
            __('Feature-cards tonen (in intro)', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_checkbox_field('display', 'show_features'); },
            self::SETTINGS_SLUG,
            'mihc_section_display'
        );

        add_settings_field(
            'mihc_show_monthly_overview',
            __('Maandelijks overzicht tonen', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_checkbox_field('display', 'show_monthly_overview'); },
            self::SETTINGS_SLUG,
            'mihc_section_display'
        );

        add_settings_field(
            'mihc_show_amortization_table',
            __('Aflossingstabel tonen', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_checkbox_field('display', 'show_amortization_table'); },
            self::SETTINGS_SLUG,
            'mihc_section_display'
        );

        add_settings_field(
            'mihc_enable_details_modal',
            __('Details-popup (Info) inschakelen', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_checkbox_field('display', 'enable_details_modal'); },
            self::SETTINGS_SLUG,
            'mihc_section_display'
        );

        add_settings_field(
            'mihc_enable_tooltips',
            __('Tooltips (info-icoontjes) inschakelen', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { return $plugin->render_checkbox_field('display', 'enable_tooltips'); },
            self::SETTINGS_SLUG,
            'mihc_section_display'
        );

        add_settings_field(
            'mihc_show_credit_link',
            __('WordWoo.nl credit link tonen', 'WordWoo.nl Hypotheek Calculator'),
            function() use ($plugin) { 
                $plugin->render_checkbox_field('display', 'show_credit_link');
                echo '<p class="description">' . esc_html__('Toon een kleine verwijzing naar WordWoo.nl onder de calculator als sponsoring (optioneel).', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG,
            'mihc_section_display'
        );

        add_settings_section(
            'mihc_section_colors',
            __('Kleuren', 'WordWoo.nl Hypotheek Calculator'),
            function () {
                echo '<p>' . esc_html__('Stel de kleuren in die op de front-end gebruikt worden. Deze worden toegepast via CSS-variabelen op de calculator.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            },
            self::SETTINGS_SLUG
        );

        $color_fields = [
            'primary' => __('Primaire kleur (accent/knop)', 'WordWoo.nl Hypotheek Calculator'),
            'primary_dark' => __('Primaire kleur donker (hover)', 'WordWoo.nl Hypotheek Calculator'),
            'bg' => __('Achtergrondvlakken', 'WordWoo.nl Hypotheek Calculator'),
            'container_bg' => __('Container achtergrond', 'WordWoo.nl Hypotheek Calculator'),
            'border' => __('Randen', 'WordWoo.nl Hypotheek Calculator'),
            'text' => __('Tekst', 'WordWoo.nl Hypotheek Calculator'),
            'text_muted' => __('Tekst (licht/secondary)', 'WordWoo.nl Hypotheek Calculator'),
            'accent_bg' => __('Accent achtergrond (highlight)', 'WordWoo.nl Hypotheek Calculator'),
            'success' => __('Succes/korting kleur', 'WordWoo.nl Hypotheek Calculator'),
        ];

        foreach ($color_fields as $key => $label) {
            add_settings_field(
                'mihc_color_' . $key,
                $label,
                function() use ($plugin, $key) { return $plugin->render_color_field('colors', $key); },
                self::SETTINGS_SLUG,
                'mihc_section_colors'
            );
        }
    }

    /**
     * @param mixed $input
     * @return array<string,mixed>
     */
    public function sanitize_settings(mixed $input): array
    {
        $defaults = $this->default_settings();
        if (!is_array($input)) {
            return $defaults;
        }

        $output = $defaults;

        // Layout
        $maxWidthDefault = (string) ($defaults['layout']['max_width'] ?? '1400px');
        $maxWidth = (string) ($input['layout']['max_width'] ?? $maxWidthDefault);
        $maxWidth = trim($maxWidth);
        // Very small allow-list to prevent injection; accept: number+unit or percentage.
        if (!preg_match('/^(\d+(?:\.\d+)?)(px|rem|em|vw|vh|%)$/', $maxWidth)) {
            $maxWidth = $maxWidthDefault;
        }
        $output['layout']['max_width'] = $maxWidth;

        // Font family - sanitize to prevent XSS
        $fontFamily = (string) ($input['layout']['font_family'] ?? '');
        $fontFamily = trim($fontFamily);
        // Allow letters, numbers, spaces, commas, hyphens, quotes - basic font-family syntax
        $fontFamily = preg_replace('/[^a-zA-Z0-9\s,\-\'\"]/','', $fontFamily);
        $output['layout']['font_family'] = $fontFamily;

        // Calculator orientation
        $orientation = (string) ($input['layout']['calculator_orientation'] ?? 'vertical');
        $orientation = in_array($orientation, ['vertical', 'horizontal'], true) ? $orientation : 'vertical';
        $output['layout']['calculator_orientation'] = $orientation;

        // Tax Rates - Sanitize percentages
        $rate_1 = (string) ($input['tax_rates']['rate_1'] ?? '36.93');
        $rate_1 = str_replace(',', '.', trim($rate_1));
        $rate_1_float = (float) $rate_1;
        if ($rate_1_float < 0 || $rate_1_float > 100 || !is_numeric($rate_1)) {
            $rate_1 = '36.93';
        } else {
            $rate_1 = number_format($rate_1_float, 2, '.', '');
        }
        $output['tax_rates']['rate_1'] = $rate_1;

        $rate_2 = (string) ($input['tax_rates']['rate_2'] ?? '36.93');
        $rate_2 = str_replace(',', '.', trim($rate_2));
        $rate_2_float = (float) $rate_2;
        if ($rate_2_float < 0 || $rate_2_float > 100 || !is_numeric($rate_2)) {
            $rate_2 = '36.93';
        } else {
            $rate_2 = number_format($rate_2_float, 2, '.', '');
        }
        $output['tax_rates']['rate_2'] = $rate_2;

        $rate_3 = (string) ($input['tax_rates']['rate_3'] ?? '49.50');
        $rate_3 = str_replace(',', '.', trim($rate_3));
        $rate_3_float = (float) $rate_3;
        if ($rate_3_float < 0 || $rate_3_float > 100 || !is_numeric($rate_3)) {
            $rate_3 = '49.50';
        } else {
            $rate_3 = number_format($rate_3_float, 2, '.', '');
        }
        $output['tax_rates']['rate_3'] = $rate_3;

        // Defaults - Tax rate (validate against current tax rates)
        $taxRate = (string) ($input['defaults']['tax_rate'] ?? $rate_2 . '-2');
        $parts = explode('-', $taxRate);
        if (count($parts) === 2) {
            $rateValue = $parts[0];
            $suffix = $parts[1];
            if (!in_array($suffix, ['1', '2', '3'], true)) {
                $taxRate = $rate_2 . '-2';
            }
        } else {
            $taxRate = $rate_2 . '-2';
        }
        $output['defaults']['tax_rate'] = $taxRate;

        // Display toggles (checkboxes)
        $display_keys = array_keys((array) ($defaults['display'] ?? []));
        foreach ($display_keys as $key) {
            $output['display'][$key] = !empty($input['display'][$key]);
        }

        // Colors
        $color_keys = array_keys((array) ($defaults['colors'] ?? []));
        foreach ($color_keys as $key) {
            $value = $input['colors'][$key] ?? $defaults['colors'][$key] ?? '';
            $sanitized = sanitize_hex_color((string) $value);
            $output['colors'][$key] = $sanitized ?: ($defaults['colors'][$key] ?? '');
        }

        // Custom CSS
        $output['custom_css']['enabled'] = !empty($input['custom_css']['enabled']);
        $output['custom_css']['css'] = isset($input['custom_css']['css']) ? wp_strip_all_tags((string) $input['custom_css']['css']) : '';

        return $output;
    }

    private function render_checkbox_field(string $group, string $key): void
    {
        $settings = $this->get_settings();
        $value = !empty($settings[$group][$key]);

        printf(
            '<label><input type="checkbox" name="%s[%s][%s]" value="1" %s /> %s</label>',
            esc_attr(self::OPTION_KEY),
            esc_attr($group),
            esc_attr($key),
            checked($value, true, false),
            esc_html__('Inschakelen', 'WordWoo.nl Hypotheek Calculator')
        );
    }

    private function render_color_field(string $group, string $key): void
    {
        $settings = $this->get_settings();
        $value = (string) ($settings[$group][$key] ?? '');

        printf(
            '<input type="text" class="mihc-color-field" name="%s[%s][%s]" value="%s" data-default-color="%s" />',
            esc_attr(self::OPTION_KEY),
            esc_attr($group),
            esc_attr($key),
            esc_attr($value),
            esc_attr($this->default_settings()[$group][$key] ?? '')
        );
    }

    private function render_text_field(string $group, string $key, string $placeholder = ''): void
    {
        $settings = $this->get_settings();
        $value = (string) ($settings[$group][$key] ?? '');

        printf(
            '<input type="text" class="regular-text" name="%s[%s][%s]" value="%s" placeholder="%s" />',
            esc_attr(self::OPTION_KEY),
            esc_attr($group),
            esc_attr($key),
            esc_attr($value),
            esc_attr($placeholder)
        );
    }

    /**
     * @param array<string,string> $options
     */
    private function render_select_field(string $group, string $key, array $options): void
    {
        $settings = $this->get_settings();
        $value = (string) ($settings[$group][$key] ?? '');

        printf('<select name="%s[%s][%s]">', esc_attr(self::OPTION_KEY), esc_attr($group), esc_attr($key));
        foreach ($options as $option_value => $option_label) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr($option_value),
                selected($value, $option_value, false),
                esc_html($option_label)
            );
        }
        echo '</select>';
    }

    public function enqueue_admin_assets(string $hook): void
    {
        // Only load on our settings page.
        if ($hook !== 'settings_page_' . self::SETTINGS_SLUG) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        $inline = 'jQuery(function($){$(".mihc-color-field").wpColorPicker();});';
        wp_add_inline_script('wp-color-picker', $inline);
    }

    public function render_settings_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $shortcode = '[' . self::SHORTCODE . ']';
        $example_1 = '[' . self::SHORTCODE . ' loan_amount="350000" interest_rate="4.1" mortgage_type="annuity" tax_rate="36.93-2" show_intro="0"]';

        $attributes = [
            'loan_amount' => __('Leenbedrag (default: 200000)', 'WordWoo.nl Hypotheek Calculator'),
            'interest_rate' => __('Rentepercentage (default: 4.5)', 'WordWoo.nl Hypotheek Calculator'),
            'mortgage_type' => __('Type hypotheek (default: linear) — waarden: linear | annuity', 'WordWoo.nl Hypotheek Calculator'),
            'tax_rate' => __('Belastingtarief (default: 36.93-2) — waarden: 36.93-1 | 36.93-2 | 49.50-3', 'WordWoo.nl Hypotheek Calculator'),
            'show_intro' => __('Toon intro-tekst (default: 1) — waarden: 1 | 0', 'WordWoo.nl Hypotheek Calculator'),
        ];

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Hypotheek Calculator', 'WordWoo.nl Hypotheek Calculator') . '</h1>';

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab switching is a read-only operation
        $tab = isset($_GET['tab']) ? sanitize_key((string) $_GET['tab']) : 'settings';

        echo '<h2 class="nav-tab-wrapper">';
        $settings_url = admin_url('options-general.php?page=' . self::SETTINGS_SLUG . '&tab=settings');
        $custom_css_url = admin_url('options-general.php?page=' . self::SETTINGS_SLUG . '&tab=custom-css');
        $developer_url = admin_url('options-general.php?page=' . self::SETTINGS_SLUG . '&tab=developer');

        printf(
            '<a href="%s" class="nav-tab %s">%s</a>',
            esc_url($settings_url),
            $tab === 'settings' ? 'nav-tab-active' : '',
            esc_html__('Instellingen', 'WordWoo.nl Hypotheek Calculator')
        );

        printf(
            '<a href="%s" class="nav-tab %s">%s</a>',
            esc_url($custom_css_url),
            $tab === 'custom-css' ? 'nav-tab-active' : '',
            esc_html__('Custom CSS', 'WordWoo.nl Hypotheek Calculator')
        );

        printf(
            '<a href="%s" class="nav-tab %s">%s</a>',
            esc_url($developer_url),
            $tab === 'developer' ? 'nav-tab-active' : '',
            esc_html__('Ontwikkelaar', 'WordWoo.nl Hypotheek Calculator')
        );
        echo '</h2>';

        if ($tab === 'custom-css') {
            $this->render_custom_css_tab();
            echo '</div>';
            return;
        }

        if ($tab === 'developer') {
            echo '<h2>' . esc_html__('Over deze plugin', 'WordWoo.nl Hypotheek Calculator') . '</h2>';
            echo '<div style="max-width: 900px;">';
            
            echo '<h3>' . esc_html__('Ontstaan vanuit de community', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
            echo '<p>' . esc_html__('Deze hypotheek calculator is tot stand gekomen op basis van wensen vanuit de WordWoo.nl community. Veel reguliere hypotheek calculators vragen om persoonlijke gegevens voordat je een berekening kunt maken. Deze tool is ontwikkeld met privacy als uitgangspunt: volledig anoniem te gebruiken, zonder dat er data wordt verzameld of verwerkt.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            
            echo '<p>' . esc_html__('WordWoo.nl is een community voor WordPress en WooCommerce die op basis van input van haar leden praktische plugins ontwikkelt. Deze calculator is daar een mooi voorbeeld van: een tool die echt nuttig is en tegelijkertijd de privacy van gebruikers respecteert.', 'WordWoo.nl Hypotheek Calculator') . '</p>';

            echo '<h3>' . esc_html__('Privacy & Gegevensverwerking', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
            echo '<p>' . esc_html__('Deze plugin verzamelt of verwerkt geen persoonlijke gegevens. Alle berekeningen worden lokaal in de browser uitgevoerd. Er worden geen gegevens naar externe servers verstuurd. U kunt de calculator volledig anoniem gebruiken.', 'WordWoo.nl Hypotheek Calculator') . '</p>';

            echo '<h3>' . esc_html__('Documentatie', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
            echo '<p>' . esc_html__('Voor uitgebreide handleidingen, voorbeelden en tips kunt u de volledige documentatie raadplegen.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            echo '<p>';
            printf(
                '<a href="%s" target="_blank" rel="noopener noreferrer" style="display: inline-block; padding: 10px 20px; background-color: #007bff; color: #fff; text-decoration: none; border-radius: 5px; font-weight: 500;">%s</a>',
                esc_url('https://www.wordwoo.nl/documentatie/wordwoo-nl-hypotheek-calculator/'),
                esc_html__('📖 Bekijk de documentatie', 'WordWoo.nl Hypotheek Calculator')
            );
            echo '</p>';

            echo '<h3>' . esc_html__('Community & Feedback', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
            echo '<p>' . esc_html__('Heeft u vragen, suggesties of wensen voor extra functionaliteit? Deel deze dan in ons community forum. Hier kunt u discussiëren over de plugin en uw ideeën voor verbeteringen kenbaar maken.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            echo '<p>';
            printf(
                '<a href="%s" target="_blank" rel="noopener noreferrer" style="display: inline-block; padding: 10px 20px; background-color: #007bff; color: #fff; text-decoration: none; border-radius: 5px; font-weight: 500;">%s</a>',
                esc_url('https://www.wordwoo.nl/community/wordpress-plugins-wordwoo/wordwoo-nl-hypotheek-calculator/'),
                esc_html__('Ga naar het community forum', 'WordWoo.nl Hypotheek Calculator')
            );
            echo '</p>';

            echo '<h3>' . esc_html__('Steun dit project', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
            echo '<p>' . esc_html__('Deze plugin is gratis beschikbaar en wordt actief onderhouden. Als u dit project waardeert en wilt steunen, kunt u een kleine donatie doen via Buy Me a Coffee. Uw steun helpt ons om deze en andere nuttige tools te blijven ontwikkelen en verbeteren.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
            echo '<p>';
            printf(
                '<a href="%s" target="_blank" rel="noopener noreferrer" style="display: inline-block; padding: 10px 20px; background-color: #FFDD00; color: #000; text-decoration: none; border-radius: 5px; font-weight: 500;">%s</a>',
                esc_url('https://buymeacoffee.com/wordwoo'),
                esc_html__('☕ Steun ons via Buy Me a Coffee', 'WordWoo.nl Hypotheek Calculator')
            );
            echo '</p>';

            echo '</div>';
            echo '</div>';
            return;
        }

        // Settings tab.
        echo '<form method="post" action="options.php">';
        settings_fields('mihc_settings_group');
        do_settings_sections(self::SETTINGS_SLUG);
        submit_button();
        echo '</form>';

        echo '<hr />';

        echo '<h2>' . esc_html__('Shortcode gebruiken in WordPress', 'WordWoo.nl Hypotheek Calculator') . '</h2>';
        echo '<ol style="max-width: 900px;">';
        echo '<li>' . esc_html__('Ga naar Pagina\'s (of Berichten) en open de pagina waar je de calculator wilt tonen.', 'WordWoo.nl Hypotheek Calculator') . '</li>';
        echo '<li>' . esc_html__('Voeg een Shortcode-blok toe (Gutenberg) of plak de shortcode in een HTML/tekst-blok.', 'WordWoo.nl Hypotheek Calculator') . '</li>';
        echo '<li>' . esc_html__('Plak één van de shortcodes hieronder en publiceer/werk de pagina bij.', 'WordWoo.nl Hypotheek Calculator') . '</li>';
        echo '</ol>';

        echo '<h3>' . esc_html__('Shortcode', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
        echo '<p><code>' . esc_html($shortcode) . '</code></p>';

        echo '<h3>' . esc_html__('Voorbeeld', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
        echo '<p><code>' . esc_html($example_1) . '</code></p>';

        echo '<h3>' . esc_html__('Beschikbare attributen', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
        echo '<table class="widefat striped" style="max-width: 900px;">';
        echo '<thead><tr><th>' . esc_html__('Attribuut', 'WordWoo.nl Hypotheek Calculator') . '</th><th>' . esc_html__('Uitleg', 'WordWoo.nl Hypotheek Calculator') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($attributes as $name => $description) {
            echo '<tr>';
            echo '<td><code>' . esc_html($name) . '</code></td>';
            echo '<td>' . esc_html($description) . '</td>';
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';

        echo '<hr />';

        echo '</div>';
    }

    /**
     * Adds a credit link to the maker of this plugin (WordWoo.nl) in the plugin list table.
     *
     * @param string[] $links
     * @param string   $file
     *
     * @return string[]
     */
    public function add_plugin_row_meta(array $links, string $file): array
    {
        if ($file !== plugin_basename(__FILE__)) {
            return $links;
        }

        $links[] = sprintf(
            '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
            esc_url('https://wordwoo.nl'),
            esc_html__('Door WordWoo.nl', 'WordWoo.nl Hypotheek Calculator')
        );

        return $links;
    }

    public function register_assets(): void
    {
        $base_url = plugin_dir_url(__FILE__);

        wp_register_style(
            'mihc-calculator',
            $base_url . 'assets/css/mihc-calculator.css',
            [],
            self::VERSION
        );

        wp_register_script(
            'mihc-calculator',
            $base_url . 'assets/js/mihc-calculator.js',
            [],
            self::VERSION,
            true
        );

        // Provide translatable strings to JS (basic i18n support).
        wp_localize_script(
            'mihc-calculator',
            'MIHC_I18N',
            [
                'firstMonth' => __('Eerste maand', 'WordWoo.nl Hypotheek Calculator'),
                'lastMonth' => __('Laatste maand', 'WordWoo.nl Hypotheek Calculator'),
                'grossMonthlyPayment' => __('Bruto maandbedrag', 'WordWoo.nl Hypotheek Calculator'),
                'principal' => __('Aflossing', 'WordWoo.nl Hypotheek Calculator'),
                'interest' => __('Rente', 'WordWoo.nl Hypotheek Calculator'),
                'taxDeduction' => __('Hypotheekrenteaftrek', 'WordWoo.nl Hypotheek Calculator'),
                'netMonthlyPayment' => __('Netto maandbedrag', 'WordWoo.nl Hypotheek Calculator'),
                'details' => __('Details', 'WordWoo.nl Hypotheek Calculator'),
                /* translators: %s: month number */
                'monthOverview' => __('Maand %s - Overzicht', 'WordWoo.nl Hypotheek Calculator'),
                'paymentComposition' => __('Opbouw Maandbedrag', 'WordWoo.nl Hypotheek Calculator'),
                'taxBenefit' => __('Belastingvoordeel', 'WordWoo.nl Hypotheek Calculator'),
                'taxBracket' => __('Belastingschijf', 'WordWoo.nl Hypotheek Calculator'),
                'repaymentProgress' => __('Voortgang Aflossing', 'WordWoo.nl Hypotheek Calculator'),
                'repaid' => __('Afgelost:', 'WordWoo.nl Hypotheek Calculator'),
                'remainingDebt' => __('Resterende schuld', 'WordWoo.nl Hypotheek Calculator'),
                'disclaimer' => __('Deze berekening is gebaseerd op de ingevoerde waarden en een indicatieve belastingaftrek. Raadpleeg een hypotheekadviseur voor persoonlijk advies.', 'WordWoo.nl Hypotheek Calculator'),
                'showDetails' => __('Toon details', 'WordWoo.nl Hypotheek Calculator'),
            ]
        );
    }

    /**
     * Ensure assets are enqueued on pages where the shortcode exists in the content.
     * This helps when the theme loads content via AJAX (shortcode renders later).
     */
    public function maybe_enqueue_assets_for_shortcode(): void
    {
        if (is_admin()) {
            return;
        }

        if (!is_singular()) {
            return;
        }

        global $post;
        if (!$post instanceof WP_Post) {
            return;
        }

        if (!has_shortcode((string) $post->post_content, self::SHORTCODE)) {
            return;
        }

        // Enqueue now. (They are registered by register_assets() on the same hook.)
        wp_enqueue_style('mihc-calculator');
        wp_enqueue_script('mihc-calculator');
    }

    private function normalize_mortgage_type(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, ['linear', 'annuity'], true) ? $value : 'linear';
    }

    /**
     * Accepts values like:
     * - "36.93-1" / "36.93-2" / "49.50-3" (preferred)
     * - "36.93" or "49.50" (legacy)
     */
    private function normalize_tax_rate(string $value): string
    {
        $value = trim($value);
        // PHP 7.4 compatible: use strpos instead of str_contains (PHP 8.0+)
        if (strpos($value, '-') !== false) {
            return $value;
        }

        $numeric = (string) ((float) str_replace(',', '.', $value));
        
        // PHP 7.4 compatible version (match is PHP 8.0+)
        if ($numeric === '49.5' || $numeric === '49.50') {
            return '49.50-3';
        }
        
        return '36.93-2';
    }

    private function render_custom_css_tab(): void
    {
        $settings = $this->get_settings();
        $enabled = !empty($settings['custom_css']['enabled']);
        $css = (string) ($settings['custom_css']['css'] ?? '');

        echo '<h2>' . esc_html__('Custom CSS Editor', 'WordWoo.nl Hypotheek Calculator') . '</h2>';
        echo '<div style="max-width: 900px;">';
        
        echo '<p>' . esc_html__('Voeg hier je eigen CSS toe om de calculator verder aan te passen. Deze CSS wordt alleen geladen wanneer de calculator op een pagina wordt weergegeven.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
        
        echo '<form method="post" action="options.php">';
        settings_fields('mihc_settings_group');
        wp_nonce_field('mihc_settings_group-options');
        
        echo '<table class="form-table" role="presentation">';
        echo '<tbody>';
        
        // Enable/Disable checkbox
        echo '<tr>';
        echo '<th scope="row">' . esc_html__('Custom CSS inschakelen', 'WordWoo.nl Hypotheek Calculator') . '</th>';
        echo '<td>';
        printf(
            '<label><input type="checkbox" name="%s[custom_css][enabled]" value="1" %s /> %s</label>',
            esc_attr(self::OPTION_KEY),
            checked($enabled, true, false),
            esc_html__('Schakel custom CSS in', 'WordWoo.nl Hypotheek Calculator')
        );
        echo '<p class="description">' . esc_html__('Vink dit aan om je custom CSS te activeren op de frontend.', 'WordWoo.nl Hypotheek Calculator') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // CSS Editor
        echo '<tr>';
        echo '<th scope="row">' . esc_html__('CSS Code', 'WordWoo.nl Hypotheek Calculator') . '</th>';
        echo '<td>';
        printf(
            '<textarea name="%s[custom_css][css]" rows="20" class="large-text code" style="font-family: monospace; width: 100%%; max-width: 100%%;">%s</textarea>',
            esc_attr(self::OPTION_KEY),
            esc_textarea($css)
        );
        echo '<p class="description">' . esc_html__('Voeg hier je custom CSS code toe. Gebruik de .mihc class als prefix voor je selectors. Bijvoorbeeld: .mihc .mihc-container { background: #fff; }', 'WordWoo.nl Hypotheek Calculator') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '</tbody>';
        echo '</table>';
        
        submit_button();
        echo '</form>';
        
        echo '<hr />';
        
        echo '<h3>' . esc_html__('Voorbeelden', 'WordWoo.nl Hypotheek Calculator') . '</h3>';
        echo '<p>' . esc_html__('Hier zijn enkele voorbeelden van custom CSS die je kunt gebruiken:', 'WordWoo.nl Hypotheek Calculator') . '</p>';
        
        $examples = [
            [
                'title' => __('Achtergrondkleur van de container aanpassen', 'WordWoo.nl Hypotheek Calculator'),
                'code' => '.mihc .mihc-container {
    background-color: #f0f0f0;
    border: 2px solid #ddd;
}',
            ],
            [
                'title' => __('Knop styling aanpassen', 'WordWoo.nl Hypotheek Calculator'),
                'code' => '.mihc .mihc-calc-btn {
    background-color: #28a745;
    border-radius: 25px;
    font-size: 18px;
}

.mihc .mihc-calc-btn:hover {
    background-color: #218838;
}',
            ],
            [
                'title' => __('Lettertype en tekstgrootte aanpassen', 'WordWoo.nl Hypotheek Calculator'),
                'code' => '.mihc {
    font-size: 16px;
}

.mihc h3 {
    font-size: 24px;
    font-weight: 700;
}',
            ],
        ];
        
        foreach ($examples as $example) {
            echo '<h4>' . esc_html($example['title']) . '</h4>';
            echo '<pre style="background: #f5f5f5; padding: 15px; border: 1px solid #ddd; border-radius: 4px; overflow-x: auto;"><code>' . esc_html($example['code']) . '</code></pre>';
        }
        
        echo '</div>';
    }

    /**
     * Output custom CSS in the frontend <head> if enabled.
     */
    public function output_custom_css(): void
    {
        $settings = $this->get_settings();
        
        if (empty($settings['custom_css']['enabled'])) {
            return;
        }
        
        $css = trim((string) ($settings['custom_css']['css'] ?? ''));
        
        if (empty($css)) {
            return;
        }
        
        echo "\n<!-- WordWoo.nl Hypotheek Calculator - Custom CSS -->\n";
        echo '<style type="text/css" id="mihc-custom-css">' . "\n";
        echo esc_html($css) . "\n";
        echo '</style>' . "\n";
    }

    /**
     * Shortcode: [meteeninzicht_hypotheek_calculator]
     */
    public function render_shortcode(array $atts = [], ?string $content = null): string
    {
        // Enqueue only when the shortcode is actually rendered.
        wp_enqueue_style('mihc-calculator');
        wp_enqueue_script('mihc-calculator');

        $instance_id = wp_unique_id('mihc-');
        
        // Get settings to use as defaults
        $settings = $this->get_settings();
        $default_tax_rate = (string) ($settings['defaults']['tax_rate'] ?? '36.93-2');

        $atts = shortcode_atts(
            [
                'loan_amount' => '200000',
                'interest_rate' => '4.5',
                'mortgage_type' => 'linear', // linear|annuity
                // NB: schijf 1 en 2 hebben hetzelfde percentage. We gebruiken een suffix om de keuze te onderscheiden.
                'tax_rate' => $default_tax_rate,
                'show_intro' => '1',
            ],
            $atts,
            self::SHORTCODE
        );

        $mortgage_type = $this->normalize_mortgage_type((string) $atts['mortgage_type']);
        $tax_rate = $this->normalize_tax_rate((string) $atts['tax_rate']);

        $data = [
            'instance_id' => $instance_id,
            'defaults' => [
                'loanAmount' => (string) $atts['loan_amount'],
                'interestRate' => (string) $atts['interest_rate'],
                'mortgageType' => $mortgage_type,
                'taxRate' => $tax_rate,
            ],
            'show_intro' => ($atts['show_intro'] === '1' || $atts['show_intro'] === 'true'),
            'settings' => $this->get_settings(),
        ];

        ob_start();
        $template = __DIR__ . '/templates/calculator.php';
        if (file_exists($template)) {
            /** @var array{instance_id:string,defaults:array<string,string>,show_intro:bool} $data */
            include $template;
        } else {
            echo '<!-- MIHC: template missing -->';
        }
        return (string) ob_get_clean();
    }
}

(new MIHC_Hypotheek_Calculator_Plugin())->hooks();


