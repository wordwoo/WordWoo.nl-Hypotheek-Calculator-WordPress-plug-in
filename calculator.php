<?php
/**
 * @var array{
 *   instance_id:string,
 *   defaults:array<string,string>,
 *   show_intro:bool,
 *   settings?:array{colors?:array<string,string>,display?:array<string,bool>}
 * } $data
 */

if (!defined('ABSPATH')) {
    exit;
}

$mihc_id = $data['instance_id'];
$mihc_defaults = $data['defaults'];
$mihc_show_intro = $data['show_intro'];

$mihc_settings = $data['settings'] ?? [];
$mihc_layout = (array) ($mihc_settings['layout'] ?? []);
$mihc_colors = (array) ($mihc_settings['colors'] ?? []);
$mihc_display = (array) ($mihc_settings['display'] ?? []);

$mihc_show_intro = $mihc_show_intro && (!array_key_exists('show_intro', $mihc_display) || (bool) $mihc_display['show_intro']);
$mihc_show_features = (!array_key_exists('show_features', $mihc_display) || (bool) $mihc_display['show_features']);
$mihc_show_monthly_overview = (!array_key_exists('show_monthly_overview', $mihc_display) || (bool) $mihc_display['show_monthly_overview']);
$mihc_show_amortization_table = (!array_key_exists('show_amortization_table', $mihc_display) || (bool) $mihc_display['show_amortization_table']);
$mihc_enable_details_modal = (!array_key_exists('enable_details_modal', $mihc_display) || (bool) $mihc_display['enable_details_modal']);
$mihc_enable_tooltips = (!array_key_exists('enable_tooltips', $mihc_display) || (bool) $mihc_display['enable_tooltips']);
$mihc_show_credit_link = (!empty($mihc_display['show_credit_link']));

$mihc_style_vars = [
    '--mihc-container-max-width' => $mihc_layout['max_width'] ?? '',
    '--mihc-font-family' => $mihc_layout['font_family'] ?? '',
    '--mihc-primary' => $mihc_colors['primary'] ?? '',
    '--mihc-primary-dark' => $mihc_colors['primary_dark'] ?? '',
    '--mihc-border' => $mihc_colors['border'] ?? '',
    '--mihc-bg' => $mihc_colors['bg'] ?? '',
    '--mihc-container-bg' => $mihc_colors['container_bg'] ?? '',
    '--mihc-text' => $mihc_colors['text'] ?? '',
    '--mihc-text-muted' => $mihc_colors['text_muted'] ?? '',
    '--mihc-accent-bg' => $mihc_colors['accent_bg'] ?? '',
    '--mihc-success' => $mihc_colors['success'] ?? '',
];

$mihc_style_attr = '';
foreach ($mihc_style_vars as $mihc_key => $mihc_value) {
    $mihc_value = trim((string) $mihc_value);
    if ($mihc_value === '') {
        continue;
    }
    $mihc_style_attr .= $mihc_key . ':' . $mihc_value . ';';
}

$mihc_calculator_orientation = $mihc_layout['calculator_orientation'] ?? 'vertical';
$mihc_orientation_class = ($mihc_calculator_orientation === 'horizontal') ? ' mihc-horizontal' : '';

$mihc_config = [
    'showMonthlyOverview' => $mihc_show_monthly_overview,
    'showAmortizationTable' => $mihc_show_amortization_table,
    'enableDetailsModal' => $mihc_enable_details_modal,
    'enableTooltips' => $mihc_enable_tooltips,
];
?>

<div
    id="<?php echo esc_attr($mihc_id); ?>"
    class="mihc<?php echo esc_attr($mihc_orientation_class); ?>"
    style="<?php echo esc_attr($mihc_style_attr); ?>"
    data-mihc-defaults="<?php echo esc_attr(wp_json_encode($mihc_defaults)); ?>"
    data-mihc-config="<?php echo esc_attr(wp_json_encode($mihc_config)); ?>"
>
    <div class="mihc-container">

        <?php if ($mihc_show_intro) : ?>
            <section class="mihc-intro">
                <h2><?php echo esc_html__('Hypotheek Calculator', 'WordWoo.nl Hypotheek Calculator'); ?></h2>
                <p>
                    <?php
                    echo esc_html__(
                        'Met deze tool kunt u uw maandelijkse hypotheeklasten berekenen over een looptijd van 30 jaar. U kunt kiezen tussen een lineaire hypotheek of annuïteitenhypotheek en direct uw hypotheekrenteaftrek (indicatief) meenemen in het netto maandbedrag.',
                        'WordWoo.nl Hypotheek Calculator'
                    );
                    ?>
                </p>

                <?php if ($mihc_show_features) : ?>
                    <div class="mihc-calculator-features">
                        <div class="mihc-feature-card">
                            <h3><?php echo esc_html__('Nauwkeurige Berekeningen', 'WordWoo.nl Hypotheek Calculator'); ?></h3>
                            <p><?php echo esc_html__('Verdeling tussen aflossing en rente per maand.', 'WordWoo.nl Hypotheek Calculator'); ?></p>
                        </div>
                        <div class="mihc-feature-card">
                            <h3><?php echo esc_html__('Hypotheekrenteaftrek', 'WordWoo.nl Hypotheek Calculator'); ?></h3>
                            <p><?php echo esc_html__('Indicatieve berekening op basis van uw belastingschijf.', 'WordWoo.nl Hypotheek Calculator'); ?></p>
                        </div>
                        <div class="mihc-feature-card">
                            <h3><?php echo esc_html__('Volledig Overzicht', 'WordWoo.nl Hypotheek Calculator'); ?></h3>
                            <p><?php echo esc_html__('Aflossingstabel voor de gehele looptijd.', 'WordWoo.nl Hypotheek Calculator'); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="mihc-calculator">
            <section class="mihc-calculator-section">
                <h3><?php echo esc_html__('Bereken uw hypotheeklasten', 'WordWoo.nl Hypotheek Calculator'); ?></h3>

                <div class="mihc-input-group">
                    <label for="<?php echo esc_attr($mihc_id); ?>-loanAmount">
                        <?php echo esc_html__('Hypotheekbedrag (€)', 'WordWoo.nl Hypotheek Calculator'); ?>
                        <?php if ($mihc_enable_tooltips) : ?>
                            <span
                                class="mihc-info-tooltip"
                                title="<?php echo esc_attr__('Het totale bedrag dat u wilt lenen voor uw hypotheek', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                aria-label="<?php echo esc_attr__('Meer informatie', 'WordWoo.nl Hypotheek Calculator'); ?>"
                            ></span>
                        <?php endif; ?>
                    </label>
                    <input type="number" id="<?php echo esc_attr($mihc_id); ?>-loanAmount" min="0" step="1000" value="<?php echo esc_attr($mihc_defaults['loanAmount']); ?>">
                    <small class="mihc-help-text"><?php echo esc_html__('Voer het gewenste hypotheekbedrag in', 'WordWoo.nl Hypotheek Calculator'); ?></small>
                </div>

                <div class="mihc-input-group">
                    <label for="<?php echo esc_attr($mihc_id); ?>-interestRate">
                        <?php echo esc_html__('Rentepercentage (%)', 'WordWoo.nl Hypotheek Calculator'); ?>
                        <?php if ($mihc_enable_tooltips) : ?>
                            <span
                                class="mihc-info-tooltip"
                                title="<?php echo esc_attr__('De jaarlijkse rente die u betaalt over uw hypotheek', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                aria-label="<?php echo esc_attr__('Meer informatie', 'WordWoo.nl Hypotheek Calculator'); ?>"
                            ></span>
                        <?php endif; ?>
                    </label>
                    <input type="number" id="<?php echo esc_attr($mihc_id); ?>-interestRate" min="0" step="0.1" value="<?php echo esc_attr($mihc_defaults['interestRate']); ?>">
                    <small class="mihc-help-text"><?php echo esc_html__('Voer het actuele rentepercentage in', 'WordWoo.nl Hypotheek Calculator'); ?></small>
                </div>

                <div class="mihc-input-group">
                    <label>
                        <?php echo esc_html__('Aflossingsmethode', 'WordWoo.nl Hypotheek Calculator'); ?>
                        <?php if ($mihc_enable_tooltips) : ?>
                            <span
                                class="mihc-info-tooltip"
                                title="<?php echo esc_attr__('Kies tussen een lineaire hypotheek (vast aflossingsbedrag) of annuïteitenhypotheek (vast maandbedrag)', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                aria-label="<?php echo esc_attr__('Meer informatie', 'WordWoo.nl Hypotheek Calculator'); ?>"
                            ></span>
                        <?php endif; ?>
                    </label>

                    <div class="mihc-radio-group" role="radiogroup" aria-label="<?php echo esc_attr__('Kies uw aflossingsmethode', 'WordWoo.nl Hypotheek Calculator'); ?>">
                        <div class="mihc-radio-option">
                            <input type="radio" id="<?php echo esc_attr($mihc_id); ?>-linear" name="<?php echo esc_attr($mihc_id); ?>-mortgageType" value="linear" <?php checked($mihc_defaults['mortgageType'], 'linear'); ?>>
                            <label for="<?php echo esc_attr($mihc_id); ?>-linear"><?php echo esc_html__('Lineaire hypotheek', 'WordWoo.nl Hypotheek Calculator'); ?></label>
                            <?php if ($mihc_enable_tooltips) : ?>
                                <span
                                    class="mihc-info-tooltip"
                                    title="<?php echo esc_attr__('Bij een lineaire hypotheek lost u elke maand een vast bedrag af. De rente wordt berekend over het resterende hypotheekbedrag.', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                    aria-label="<?php echo esc_attr__('Meer informatie', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                ></span>
                            <?php endif; ?>
                        </div>

                        <div class="mihc-radio-option">
                            <input type="radio" id="<?php echo esc_attr($mihc_id); ?>-annuity" name="<?php echo esc_attr($mihc_id); ?>-mortgageType" value="annuity" <?php checked($mihc_defaults['mortgageType'], 'annuity'); ?>>
                            <label for="<?php echo esc_attr($mihc_id); ?>-annuity"><?php echo esc_html__('Annuïteitenhypotheek', 'WordWoo.nl Hypotheek Calculator'); ?></label>
                            <?php if ($mihc_enable_tooltips) : ?>
                                <span
                                    class="mihc-info-tooltip"
                                    title="<?php echo esc_attr__('Bij een annuïteitenhypotheek betaalt u elke maand hetzelfde bedrag. In het begin bestaat dit vooral uit rente.', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                    aria-label="<?php echo esc_attr__('Meer informatie', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                ></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mihc-input-group">
                    <label for="<?php echo esc_attr($mihc_id); ?>-taxRate">
                        <?php echo esc_html__('Belastingschijf 2025', 'WordWoo.nl Hypotheek Calculator'); ?>
                        <?php if ($mihc_enable_tooltips) : ?>
                            <span
                                class="mihc-info-tooltip"
                                title="<?php echo esc_attr__('Kies uw belastingschijf voor de berekening van de hypotheekrenteaftrek', 'WordWoo.nl Hypotheek Calculator'); ?>"
                                aria-label="<?php echo esc_attr__('Meer informatie', 'WordWoo.nl Hypotheek Calculator'); ?>"
                            ></span>
                        <?php endif; ?>
                    </label>

                    <select id="<?php echo esc_attr($mihc_id); ?>-taxRate">
                        <option value="36.93-1" <?php selected($mihc_defaults['taxRate'], '36.93-1'); ?>><?php echo esc_html__('Schijf 1: Tot €38.441 (36,93%)', 'WordWoo.nl Hypotheek Calculator'); ?></option>
                        <option value="36.93-2" <?php selected($mihc_defaults['taxRate'], '36.93-2'); ?>><?php echo esc_html__('Schijf 2: €38.441 t/m €76.817 (36,93%)', 'WordWoo.nl Hypotheek Calculator'); ?></option>
                        <option value="49.50-3" <?php selected($mihc_defaults['taxRate'], '49.50-3'); ?>><?php echo esc_html__('Schijf 3: Boven €76.817 (49,50%)', 'WordWoo.nl Hypotheek Calculator'); ?></option>
                    </select>
                    <small class="mihc-help-text"><?php echo esc_html__('Selecteer uw belastingschijf voor de hypotheekrenteaftrek', 'WordWoo.nl Hypotheek Calculator'); ?></small>
                </div>

                <button type="button" class="mihc-calc-btn"><?php echo esc_html__('Bereken uw maandlasten', 'WordWoo.nl Hypotheek Calculator'); ?></button>
            </section>

            <?php if ($mihc_show_monthly_overview || $mihc_show_amortization_table) : ?>
                <section class="mihc-results">
                    <?php if ($mihc_show_monthly_overview) : ?>
                        <h3><?php echo esc_html__('Maandelijks overzicht', 'WordWoo.nl Hypotheek Calculator'); ?></h3>
                        <div class="mihc-monthly-overview">
                            <p class="mihc-placeholder-text"><?php echo esc_html__('Voer de gegevens in en klik op "Bereken uw maandlasten"', 'WordWoo.nl Hypotheek Calculator'); ?></p>
                        </div>
                        <div class="mihc-action-buttons">
                            <button type="button" class="mihc-print-btn mihc-print-overview">
                                
                                <?php echo esc_html__('Printen', 'WordWoo.nl Hypotheek Calculator'); ?>
                            </button>
                            <button type="button" class="mihc-email-btn mihc-email-overview">
                                
                                <?php echo esc_html__('E-mailen', 'WordWoo.nl Hypotheek Calculator'); ?>
                            </button>
                        </div>
                    <?php endif; ?>

                    <?php if ($mihc_show_amortization_table) : ?>
                        <h3><?php echo esc_html__('Aflossingstabel', 'WordWoo.nl Hypotheek Calculator'); ?></h3>
                        <div class="mihc-table-controls">
                            <div class="mihc-jump-to-month">
                                <label for="<?php echo esc_attr($mihc_id); ?>-jumpYear"><?php echo esc_html__('Spring naar:', 'WordWoo.nl Hypotheek Calculator'); ?></label>
                                <select id="<?php echo esc_attr($mihc_id); ?>-jumpYear" class="mihc-jump-year">
                                    <option value=""><?php echo esc_html__('Selecteer jaar', 'WordWoo.nl Hypotheek Calculator'); ?></option>
                                </select>
                                <select id="<?php echo esc_attr($mihc_id); ?>-jumpMonth" class="mihc-jump-month">
                                    <option value=""><?php echo esc_html__('Selecteer maand', 'WordWoo.nl Hypotheek Calculator'); ?></option>
                                </select>
                                <button type="button" class="mihc-jump-btn"><?php echo esc_html__('Ga naar', 'WordWoo.nl Hypotheek Calculator'); ?></button>
                            </div>
                        </div>
                        <div class="mihc-table-container">
                            <table class="mihc-table" aria-label="<?php echo esc_attr__('Aflossingstabel met maandelijkse specificaties', 'WordWoo.nl Hypotheek Calculator'); ?>">
                                <thead>
                                <tr>
                                    <th scope="col"><?php echo esc_html__('Jaar', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <th scope="col"><?php echo esc_html__('Maand', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <th scope="col"><?php echo esc_html__('Maandbedrag', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <th scope="col"><?php echo esc_html__('Aflossing', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <th scope="col"><?php echo esc_html__('Rente', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <th scope="col"><?php echo esc_html__('Hypotheekrenteaftrek', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <th scope="col"><?php echo esc_html__('Netto maandbedrag', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <th scope="col"><?php echo esc_html__('Resterende schuld', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <?php if ($mihc_enable_details_modal) : ?>
                                        <th scope="col"><?php echo esc_html__('Info', 'WordWoo.nl Hypotheek Calculator'); ?></th>
                                    <?php endif; ?>
                                </tr>
                                </thead>
                                <tbody class="mihc-amortization-body"></tbody>
                            </table>
                        </div>
                        <div class="mihc-pagination">
                            <button type="button" class="mihc-pagination-btn mihc-prev-btn" disabled><?php echo esc_html__('Vorige', 'WordWoo.nl Hypotheek Calculator'); ?></button>
                            <span class="mihc-pagination-info"></span>
                            <button type="button" class="mihc-pagination-btn mihc-next-btn"><?php echo esc_html__('Volgende', 'WordWoo.nl Hypotheek Calculator'); ?></button>
                        </div>
                        <div class="mihc-action-buttons">
                            <button type="button" class="mihc-print-btn mihc-print-table">
                                
                                <?php echo esc_html__('Printen', 'WordWoo.nl Hypotheek Calculator'); ?>
                            </button>
                            <button type="button" class="mihc-email-btn mihc-email-table">
                                
                                <?php echo esc_html__('E-mailen', 'WordWoo.nl Hypotheek Calculator'); ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($mihc_enable_details_modal) : ?>
        <div class="mihc-modal" role="dialog" aria-label="<?php echo esc_attr__('Berekening details', 'WordWoo.nl Hypotheek Calculator'); ?>" aria-hidden="true">
            <div class="mihc-modal-content">
                <button type="button" class="mihc-close" aria-label="<?php echo esc_attr__('Sluit modal', 'WordWoo.nl Hypotheek Calculator'); ?>">&times;</button>
                <div class="mihc-calculation-details"></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($mihc_enable_tooltips) : ?>
        <div class="mihc-tooltip" role="tooltip" aria-hidden="true"></div>
    <?php endif; ?>
</div>





    <?php if ($mihc_show_credit_link) : ?>
        <div class="mihc-credit" style="text-align: center; margin-top: 20px; padding: 10px; font-size: 12px; color: #666;">
            <p><?php
                /* translators: %s: link to WordWoo.nl */
                printf(
                    esc_html__('Deze calculator is mogelijk gemaakt door %s', 'WordWoo.nl Hypotheek Calculator'),
                    '<a href="https://www.wordwoo.nl/documentatie/wordwoo-nl-hypotheek-calculator/" target="_blank" rel="noopener noreferrer">WordWoo.nl</a>'
                );
            ?></p>
        </div>
    <?php endif; ?>
