/* global Intl, MIHC_I18N */
(() => {
    'use strict';

    const I18N = (typeof window.MIHC_I18N === 'object' && window.MIHC_I18N) ? window.MIHC_I18N : {};

    function t(key, fallback) {
        const value = I18N && Object.prototype.hasOwnProperty.call(I18N, key) ? I18N[key] : undefined;
        return typeof value === 'string' && value.length ? value : fallback;
    }

    const LOAN_TERM_MONTHS = 30 * 12;
    const ROWS_PER_PAGE = 15;

    function parseDefaults(root) {
        try {
            const raw = root.getAttribute('data-mihc-defaults');
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    function parseConfig(root) {
        try {
            const raw = root.getAttribute('data-mihc-config');
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    function formatCurrency(amount) {
        return new Intl.NumberFormat('nl-NL', {
            style: 'currency',
            currency: 'EUR',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount);
    }

    function formatPercentage(percentage) {
        return new Intl.NumberFormat('nl-NL', {
            style: 'percent',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(percentage / 100);
    }

    function initTooltips(root) {
        const tooltipElements = root.querySelectorAll('.mihc-info-tooltip');
        const tooltip = root.querySelector('.mihc-tooltip');
        if (!tooltip) return;

        const showTooltip = (element, text) => {
            tooltip.textContent = text;
            tooltip.style.display = 'block';
            tooltip.setAttribute('aria-hidden', 'false');

            // Use fixed positioning so the tooltip aligns even inside complex WP layouts.
            const rect = element.getBoundingClientRect();
            const tooltipHeight = tooltip.offsetHeight;

            const spaceAbove = rect.top;
            const spaceBelow = window.innerHeight - rect.bottom;

            if (spaceAbove > tooltipHeight + 10) {
                tooltip.style.top = (rect.top - tooltipHeight - 10) + 'px';
                tooltip.className = 'mihc-tooltip mihc-tooltip-top';
            } else {
                tooltip.style.top = (rect.bottom + 10) + 'px';
                tooltip.className = 'mihc-tooltip mihc-tooltip-bottom';
            }

            const tooltipWidth = tooltip.offsetWidth;
            const left = rect.left + (rect.width - tooltipWidth) / 2;
            tooltip.style.left = Math.max(10, Math.min(window.innerWidth - tooltipWidth - 10, left)) + 'px';
        };

        const hideTooltip = () => {
            tooltip.style.display = 'none';
            tooltip.setAttribute('aria-hidden', 'true');
        };

        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', e => {
                const title = e.target.getAttribute('title');
                if (!title) return;
                e.target.setAttribute('data-title', title);
                e.target.removeAttribute('title');
                showTooltip(e.target, e.target.getAttribute('data-title'));
            });

            element.addEventListener('mouseleave', e => {
                const title = e.target.getAttribute('data-title');
                if (!title) return;
                e.target.setAttribute('title', title);
                e.target.removeAttribute('data-title');
                hideTooltip();
            });
        });

        root.addEventListener('scroll', hideTooltip, true);
        window.addEventListener('scroll', hideTooltip, true);
        window.addEventListener('resize', hideTooltip);
    }

    function openModal(root, html) {
        const modal = root.querySelector('.mihc-modal');
        const details = root.querySelector('.mihc-calculation-details');
        if (!modal || !details) return;

        details.innerHTML = html;
        modal.style.display = 'block';
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal(root) {
        const modal = root.querySelector('.mihc-modal');
        if (!modal) return;
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
    }

    function printMonthlyOverview(root) {
        window.print();
    }

    function printAmortizationTable(root) {
        window.print();
    }

    function printModalDetails(root) {
        window.print();
    }

    function emailMonthlyOverview(root) {
        const monthlyOverview = root.querySelector('.mihc-monthly-overview');
        if (!monthlyOverview) return;

        const sections = monthlyOverview.querySelectorAll('.mihc-overview-section');
        if (sections.length < 2) return;

        let emailBody = 'HYPOTHEEK CALCULATOR - MAANDELIJKS OVERZICHT\n\n';

        sections.forEach(function(section) {
            const title = section.querySelector('h4');
            if (title) {
                emailBody += title.textContent.trim() + '\n';
                emailBody += '='.repeat(40) + '\n';
            }

            const rows = section.querySelectorAll('.mihc-detail-row');
            rows.forEach(function(row) {
                const label = row.querySelector('.mihc-detail-label');
                const value = row.querySelector('.mihc-detail-value');
                if (label && value) {
                    emailBody += label.textContent.trim() + ': ' + value.textContent.trim() + '\n';
                }
            });

            emailBody += '\n';
        });

        emailBody += '\n---\nDeze berekening is indicatief. Raadpleeg een hypotheekadviseur voor persoonlijk advies.';

        const mailtoLink = 'mailto:?subject=' + encodeURIComponent('Hypotheek Calculator - Maandelijks Overzicht') +
            '&body=' + encodeURIComponent(emailBody);

        window.location.href = mailtoLink;
    }

    function emailAmortizationTable(root) {
        const schedule = root._amortizationSchedule;
        if (!schedule || !schedule.length) return;

        let emailBody = 'HYPOTHEEK CALCULATOR - AFLOSSINGSTABEL\n\n';
        emailBody += 'Totaal aantal maanden: ' + schedule.length + '\n';
        emailBody += '='.repeat(60) + '\n\n';

        emailBody += 'EERSTE MAAND:\n';
        const first = schedule[0];
        emailBody += 'Jaar: ' + first.year + ', Maand: ' + first.month + '\n';
        emailBody += 'Maandbedrag: ' + formatCurrency(first.payment) + '\n';
        emailBody += 'Aflossing: ' + formatCurrency(first.principal) + '\n';
        emailBody += 'Rente: ' + formatCurrency(first.interest) + '\n';
        emailBody += 'Hypotheekrenteaftrek: ' + formatCurrency(first.taxDeduction) + '\n';
        emailBody += 'Netto maandbedrag: ' + formatCurrency(first.netPayment) + '\n';
        emailBody += 'Resterende schuld: ' + formatCurrency(first.remainingBalance) + '\n\n';

        emailBody += 'LAATSTE MAAND:\n';
        const last = schedule[schedule.length - 1];
        emailBody += 'Jaar: ' + last.year + ', Maand: ' + last.month + '\n';
        emailBody += 'Maandbedrag: ' + formatCurrency(last.payment) + '\n';
        emailBody += 'Aflossing: ' + formatCurrency(last.principal) + '\n';
        emailBody += 'Rente: ' + formatCurrency(last.interest) + '\n';
        emailBody += 'Hypotheekrenteaftrek: ' + formatCurrency(last.taxDeduction) + '\n';
        emailBody += 'Netto maandbedrag: ' + formatCurrency(last.netPayment) + '\n';
        emailBody += 'Resterende schuld: ' + formatCurrency(last.remainingBalance) + '\n\n';

        emailBody += '---\nDeze berekening is indicatief. Raadpleeg een hypotheekadviseur voor persoonlijk advies.';

        const mailtoLink = 'mailto:?subject=' + encodeURIComponent('Hypotheek Calculator - Aflossingstabel') +
            '&body=' + encodeURIComponent(emailBody);

        window.location.href = mailtoLink;
    }

    function emailModalDetails(root) {
        const detailsContainer = root.querySelector('.mihc-calculation-details');
        if (!detailsContainer) return;

        let emailBody = 'HYPOTHEEK CALCULATOR - DETAILS\n\n';

        const sections = detailsContainer.querySelectorAll('.mihc-calculation-section');
        sections.forEach(function(section) {
            const title = section.querySelector('h4');
            if (title) {
                const titleText = title.textContent.trim().replace(/\s+/g, ' ');
                emailBody += titleText + '\n';
                emailBody += '='.repeat(40) + '\n';
            }

            const rows = section.querySelectorAll('.mihc-detail-row');
            rows.forEach(function(row) {
                const label = row.querySelector('.mihc-detail-label');
                const value = row.querySelector('.mihc-detail-value');
                if (label && value) {
                    emailBody += label.textContent.trim() + ': ' + value.textContent.trim() + '\n';
                }
            });

            const progressLabels = section.querySelector('.mihc-progress-labels');
            if (progressLabels) {
                const labelSpan = progressLabels.querySelector('.mihc-progress-label');
                const valueSpan = progressLabels.querySelector('.mihc-progress-value');
                if (labelSpan && valueSpan) {
                    emailBody += labelSpan.textContent.trim() + ' ' + valueSpan.textContent.trim() + '\n';
                }
            }

            emailBody += '\n';
        });

        const note = detailsContainer.querySelector('.mihc-calculation-note p');
        if (note) {
            emailBody += '---\n' + note.textContent.trim();
        }

        const mailtoLink = 'mailto:?subject=' + encodeURIComponent('Hypotheek Calculator - Details') +
            '&body=' + encodeURIComponent(emailBody);

        window.location.href = mailtoLink;
    }

    function showCalculationDetails(root, payload) {
        const taxDeduction = (payload.interest * (payload.taxRate / 100));
        const netPayment = payload.payment - taxDeduction;
        const totalLoan = payload.loanAmount;
        const amortized = totalLoan - payload.remainingBalance;
        const amortizedPercentage = (amortized / totalLoan) * 100;

        const html = `
            <div class="mihc-calculation-section">
                <h4><i class="fas fa-calendar-alt" aria-hidden="true"></i> ${t('monthOverview', 'Maand %s - Overzicht').replace('%s', String(payload.monthIndex))}</h4>
                <div class="mihc-detail-group">
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('grossMonthlyPayment', 'Bruto maandbedrag')}</span>
                        <span class="mihc-detail-value mihc-highlight-value">${formatCurrency(payload.payment)}</span>
                    </div>
                </div>
            </div>

            <div class="mihc-calculation-section">
                <h4><i class="fas fa-chart-bar" aria-hidden="true"></i> ${t('paymentComposition', 'Opbouw Maandbedrag')}</h4>
                <div class="mihc-payment-composition">
                    <div class="mihc-composition-bar">
                        <div class="mihc-principal-bar" style="width: ${(payload.principal / payload.payment) * 100}%">
                            <span class="mihc-bar-label">${t('principal', 'Aflossing')}</span>
                        </div>
                        <div class="mihc-interest-bar" style="width: ${(payload.interest / payload.payment) * 100}%">
                            <span class="mihc-bar-label">${t('interest', 'Rente')}</span>
                        </div>
                    </div>
                </div>
                <div class="mihc-detail-group">
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('principal', 'Aflossing')}</span>
                        <span class="mihc-detail-value">${formatCurrency(payload.principal)}</span>
                    </div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('interest', 'Rente')}</span>
                        <span class="mihc-detail-value">${formatCurrency(payload.interest)}</span>
                    </div>
                </div>
            </div>

            <div class="mihc-calculation-section">
                <h4><i class="fas fa-percentage" aria-hidden="true"></i> ${t('taxBenefit', 'Belastingvoordeel')}</h4>
                <div class="mihc-detail-group">
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('taxBracket', 'Belastingschijf')}</span>
                        <span class="mihc-detail-value">${formatPercentage(payload.taxRate)}</span>
                    </div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('taxDeduction', 'Hypotheekrenteaftrek')}</span>
                        <span class="mihc-detail-value mihc-positive-value">${formatCurrency(taxDeduction)}</span>
                    </div>
                    <div class="mihc-detail-divider"></div>
                    <div class="mihc-detail-row mihc-highlight">
                        <span class="mihc-detail-label">${t('netMonthlyPayment', 'Netto maandbedrag')}</span>
                        <span class="mihc-detail-value">${formatCurrency(netPayment)}</span>
                    </div>
                </div>
            </div>

            <div class="mihc-calculation-section">
                <h4><i class="fas fa-chart-pie" aria-hidden="true"></i> ${t('repaymentProgress', 'Voortgang Aflossing')}</h4>
                <div class="mihc-progress-container">
                    <div class="mihc-progress-bar">
                        <div class="mihc-progress" style="width: ${amortizedPercentage}%"></div>
                    </div>
                    <div class="mihc-progress-labels">
                        <span class="mihc-progress-label">${t('repaid', 'Afgelost:')} ${formatPercentage(amortizedPercentage / 100)}</span>
                        <span class="mihc-progress-value">${formatCurrency(amortized)}</span>
                    </div>
                </div>
                <div class="mihc-detail-group">
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('remainingDebt', 'Resterende schuld')}</span>
                        <span class="mihc-detail-value">${formatCurrency(payload.remainingBalance)}</span>
                    </div>
                </div>
            </div>

            <div class="mihc-calculation-note">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <p>${t('disclaimer', 'Deze berekening is gebaseerd op de ingevoerde waarden en een indicatieve belastingaftrek. Raadpleeg een hypotheekadviseur voor persoonlijk advies.')}</p>
            </div>

            <div class="mihc-action-buttons">
                <button type="button" class="mihc-print-btn mihc-print-modal">
                    <i class="fas fa-print" aria-hidden="true"></i>
                    ${t('print', 'Printen')}
                </button>
                <button type="button" class="mihc-email-btn mihc-email-modal">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    ${t('email', 'E-mailen')}
                </button>
            </div>
        `;

        openModal(root, html);
    }

    function calculateMortgage(root) {
        const config = parseConfig(root);

        const loanAmountEl = root.querySelector('input[id$="-loanAmount"]');
        const interestRateEl = root.querySelector('input[id$="-interestRate"]');
        const taxRateEl = root.querySelector('select[id$="-taxRate"]');
        const mortgageTypeEl = root.querySelector('input[name$="-mortgageType"]:checked');

        const monthlyOverview = root.querySelector('.mihc-monthly-overview');
        const tableBody = root.querySelector('.mihc-amortization-body');

        if (!loanAmountEl || !interestRateEl || !taxRateEl || !mortgageTypeEl) return;

        const loanAmount = parseFloat(loanAmountEl.value);
        const annualInterestRate = parseFloat(interestRateEl.value) / 100;
        const mortgageType = mortgageTypeEl.value;

        // value comes in as e.g. "36.93-2". we only need the numeric percentage.
        const taxRateRaw = String(taxRateEl.value || '0');
        const taxRate = parseFloat(taxRateRaw.split('-')[0]);

        if (!isFinite(loanAmount) || loanAmount <= 0) return;
        if (!isFinite(annualInterestRate) || annualInterestRate < 0) return;

        const monthlyInterestRate = annualInterestRate / 12;
        const amortizationSchedule = [];

        if (mortgageType === 'linear') {
            const monthlyPrincipal = loanAmount / LOAN_TERM_MONTHS;
            let remainingBalance = loanAmount;

            for (let monthIndex = 1; monthIndex <= LOAN_TERM_MONTHS; monthIndex++) {
                const monthlyInterest = remainingBalance * monthlyInterestRate;
                const totalMonthlyPayment = monthlyPrincipal + monthlyInterest;
                const taxDeduction = monthlyInterest * (taxRate / 100);
                const netPayment = totalMonthlyPayment - taxDeduction;

                amortizationSchedule.push({
                    monthIndex,
                    year: Math.ceil(monthIndex / 12),
                    month: ((monthIndex - 1) % 12) + 1,
                    payment: totalMonthlyPayment,
                    principal: monthlyPrincipal,
                    interest: monthlyInterest,
                    taxDeduction,
                    netPayment,
                    remainingBalance: remainingBalance - monthlyPrincipal
                });

                remainingBalance -= monthlyPrincipal;
            }
        } else {
            // Annuity (annuity mortgage)
            const monthlyPayment = loanAmount *
                (monthlyInterestRate * Math.pow(1 + monthlyInterestRate, LOAN_TERM_MONTHS)) /
                (Math.pow(1 + monthlyInterestRate, LOAN_TERM_MONTHS) - 1);

            let remainingBalance = loanAmount;

            for (let monthIndex = 1; monthIndex <= LOAN_TERM_MONTHS; monthIndex++) {
                const monthlyInterest = remainingBalance * monthlyInterestRate;
                const monthlyPrincipal = monthlyPayment - monthlyInterest;
                const taxDeduction = monthlyInterest * (taxRate / 100);
                const netPayment = monthlyPayment - taxDeduction;

                amortizationSchedule.push({
                    monthIndex,
                    year: Math.ceil(monthIndex / 12),
                    month: ((monthIndex - 1) % 12) + 1,
                    payment: monthlyPayment,
                    principal: monthlyPrincipal,
                    interest: monthlyInterest,
                    taxDeduction,
                    netPayment,
                    remainingBalance: remainingBalance - monthlyPrincipal
                });

                remainingBalance -= monthlyPrincipal;
            }
        }

        const firstPayment = amortizationSchedule[0];
        const lastPayment = amortizationSchedule[amortizationSchedule.length - 1];

        if (config.showMonthlyOverview !== false && monthlyOverview) {
            monthlyOverview.innerHTML = `
            <div class="mihc-overview-section">
                <h4>${t('firstMonth', 'Eerste maand')}</h4>
                <div class="mihc-detail-group">
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('grossMonthlyPayment', 'Bruto maandbedrag')}</span>
                        <span class="mihc-detail-value mihc-highlight-value">${formatCurrency(firstPayment.payment)}</span>
                    </div>
                    <div class="mihc-detail-divider"></div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('principal', 'Aflossing')}</span>
                        <span class="mihc-detail-value">${formatCurrency(firstPayment.principal)}</span>
                    </div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('interest', 'Rente')}</span>
                        <span class="mihc-detail-value">${formatCurrency(firstPayment.interest)}</span>
                    </div>
                    <div class="mihc-detail-divider"></div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('taxDeduction', 'Hypotheekrenteaftrek')}</span>
                        <span class="mihc-detail-value mihc-positive-value">${formatCurrency(firstPayment.taxDeduction)}</span>
                    </div>
                    <div class="mihc-detail-row mihc-highlight">
                        <span class="mihc-detail-label">${t('netMonthlyPayment', 'Netto maandbedrag')}</span>
                        <span class="mihc-detail-value">${formatCurrency(firstPayment.netPayment)}</span>
                    </div>
                </div>
            </div>

            <div class="mihc-overview-section">
                <h4>${t('lastMonth', 'Laatste maand')}</h4>
                <div class="mihc-detail-group">
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('grossMonthlyPayment', 'Bruto maandbedrag')}</span>
                        <span class="mihc-detail-value mihc-highlight-value">${formatCurrency(lastPayment.payment)}</span>
                    </div>
                    <div class="mihc-detail-divider"></div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('principal', 'Aflossing')}</span>
                        <span class="mihc-detail-value">${formatCurrency(lastPayment.principal)}</span>
                    </div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('interest', 'Rente')}</span>
                        <span class="mihc-detail-value">${formatCurrency(lastPayment.interest)}</span>
                    </div>
                    <div class="mihc-detail-divider"></div>
                    <div class="mihc-detail-row">
                        <span class="mihc-detail-label">${t('taxDeduction', 'Hypotheekrenteaftrek')}</span>
                        <span class="mihc-detail-value mihc-positive-value">${formatCurrency(lastPayment.taxDeduction)}</span>
                    </div>
                    <div class="mihc-detail-row mihc-highlight">
                        <span class="mihc-detail-label">${t('netMonthlyPayment', 'Netto maandbedrag')}</span>
                        <span class="mihc-detail-value">${formatCurrency(lastPayment.netPayment)}</span>
                    </div>
                </div>
            </div>
        `;
        }

        if (config.showAmortizationTable !== false && tableBody) {
            // Store schedule in root for pagination
            root._amortizationSchedule = amortizationSchedule;
            root._currentPage = 0;
            root._taxRate = taxRate;
            root._loanAmount = loanAmount;

            // Populate year/month selectors
            populateJumpSelectors(root, amortizationSchedule);

            // Render first page
            renderTablePage(root, 0);
        }
    }

    function populateJumpSelectors(root, schedule) {
        const jumpYear = root.querySelector('.mihc-jump-year');
        const jumpMonth = root.querySelector('.mihc-jump-month');
        if (!jumpYear || !jumpMonth) return;

        // Get unique years
        const years = [...new Set(schedule.map(p => p.year))];
        jumpYear.innerHTML = '<option value="">Selecteer jaar</option>';
        years.forEach(year => {
            const option = document.createElement('option');
            option.value = year;
            option.textContent = `Jaar ${year}`;
            jumpYear.appendChild(option);
        });

        // Month names
        const monthNames = ['Januari', 'Februari', 'Maart', 'April', 'Mei', 'Juni', 'Juli', 'Augustus', 'September', 'Oktober', 'November', 'December'];
        jumpMonth.innerHTML = '<option value="">Selecteer maand</option>';
        for (let i = 1; i <= 12; i++) {
            const option = document.createElement('option');
            option.value = i;
            option.textContent = monthNames[i - 1];
            jumpMonth.appendChild(option);
        }
    }

    function renderTablePage(root, page) {
        const schedule = root._amortizationSchedule;
        if (!schedule || !schedule.length) return;

        const config = parseConfig(root);
        const tableBody = root.querySelector('.mihc-amortization-body');
        const paginationInfo = root.querySelector('.mihc-pagination-info');
        const prevBtn = root.querySelector('.mihc-prev-btn');
        const nextBtn = root.querySelector('.mihc-next-btn');

        if (!tableBody) return;

        const totalPages = Math.ceil(schedule.length / ROWS_PER_PAGE);
        const currentPage = Math.max(0, Math.min(page, totalPages - 1));
        root._currentPage = currentPage;

        const start = currentPage * ROWS_PER_PAGE;
        const end = Math.min(start + ROWS_PER_PAGE, schedule.length);
        const pageData = schedule.slice(start, end);

        tableBody.innerHTML = '';

        pageData.forEach(p => {
            const row = document.createElement('tr');
            const showInfo = (config.enableDetailsModal !== false);

            row.innerHTML = `
                <td>${p.year}</td>
                <td>${p.month}</td>
                <td>${formatCurrency(p.payment)}</td>
                <td>${formatCurrency(p.principal)}</td>
                <td>${formatCurrency(p.interest)}</td>
                <td>${formatCurrency(p.taxDeduction)}</td>
                <td>${formatCurrency(p.netPayment)}</td>
                <td>${formatCurrency(p.remainingBalance)}</td>
                ${showInfo ? `
                <td>
                    <button
                        type="button"
                        class="mihc-info-btn"
                        aria-label="${t('showDetails', 'Toon details')}"
                        data-month-index="${p.monthIndex}"
                        data-payment="${p.payment}"
                        data-principal="${p.principal}"
                        data-interest="${p.interest}"
                        data-remaining="${p.remainingBalance}">
                        ${t('details', 'Meer info')}
                    </button>
                </td>` : ''}
            `;

            tableBody.appendChild(row);
        });

        // Update pagination info
        if (paginationInfo) {
            paginationInfo.textContent = `${start + 1}-${end} van ${schedule.length}`;
        }

        // Update button states
        if (prevBtn) {
            prevBtn.disabled = currentPage === 0;
        }
        if (nextBtn) {
            nextBtn.disabled = currentPage >= totalPages - 1;
        }

        // Attach detail modal handlers
        if (config.enableDetailsModal !== false) {
            tableBody.querySelectorAll('.mihc-info-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const monthIndex = parseInt(btn.getAttribute('data-month-index'), 10);
                    const payment = parseFloat(btn.getAttribute('data-payment'));
                    const principal = parseFloat(btn.getAttribute('data-principal'));
                    const interest = parseFloat(btn.getAttribute('data-interest'));
                    const remainingBalance = parseFloat(btn.getAttribute('data-remaining'));

                    showCalculationDetails(root, {
                        monthIndex,
                        payment,
                        principal,
                        interest,
                        remainingBalance,
                        taxRate: root._taxRate,
                        loanAmount: root._loanAmount
                    });
                });
            });
        }
    }

    function initCalculator(root) {
        if (!root) return;

        const config = parseConfig(root);

        // Prevent double-initialization (important when the calculator is injected via AJAX).
        if (root.getAttribute('data-mihc-initialized') === '1') {
            return;
        }
        root.setAttribute('data-mihc-initialized', '1');

        // Apply defaults (if not already in DOM)
        const defaults = parseDefaults(root);
        const loanAmountEl = root.querySelector('input[id$="-loanAmount"]');
        const interestRateEl = root.querySelector('input[id$="-interestRate"]');
        const taxRateEl = root.querySelector('select[id$="-taxRate"]');

        if (loanAmountEl && defaults.loanAmount && !loanAmountEl.value) loanAmountEl.value = defaults.loanAmount;
        if (interestRateEl && defaults.interestRate && !interestRateEl.value) interestRateEl.value = defaults.interestRate;
        if (taxRateEl && defaults.taxRate) taxRateEl.value = defaults.taxRate;

        if (config.enableTooltips !== false) {
            initTooltips(root);
        }

        const calcBtn = root.querySelector('.mihc-calc-btn');
        if (calcBtn) {
            calcBtn.addEventListener('click', () => calculateMortgage(root));
        }

        // Pagination handlers
        const prevBtn = root.querySelector('.mihc-prev-btn');
        const nextBtn = root.querySelector('.mihc-next-btn');
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                const currentPage = root._currentPage || 0;
                renderTablePage(root, currentPage - 1);
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                const currentPage = root._currentPage || 0;
                renderTablePage(root, currentPage + 1);
            });
        }

        // Jump to month handler
        const jumpBtn = root.querySelector('.mihc-jump-btn');
        const jumpYear = root.querySelector('.mihc-jump-year');
        const jumpMonth = root.querySelector('.mihc-jump-month');
        if (jumpBtn && jumpYear && jumpMonth) {
            jumpBtn.addEventListener('click', () => {
                const year = parseInt(jumpYear.value, 10);
                const month = parseInt(jumpMonth.value, 10);
                if (!year || !month) return;

                const schedule = root._amortizationSchedule;
                if (!schedule) return;

                const targetIndex = schedule.findIndex(p => p.year === year && p.month === month);
                if (targetIndex === -1) return;

                const targetPage = Math.floor(targetIndex / ROWS_PER_PAGE);
                renderTablePage(root, targetPage);
            });
        }

        // Modal handlers
        if (config.enableDetailsModal !== false) {
            const modal = root.querySelector('.mihc-modal');
            const closeBtn = root.querySelector('.mihc-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => closeModal(root));
            }

            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeModal(root);
                });
            }
        }

        // Print & Email button handlers (delegated to handle dynamically added buttons)
        root.addEventListener('click', function(e) {
            const target = e.target.closest('.mihc-print-btn, .mihc-email-btn');
            if (!target) return;

            e.preventDefault();

            if (target.classList.contains('mihc-print-overview')) {
                printMonthlyOverview(root);
            } else if (target.classList.contains('mihc-print-table')) {
                printAmortizationTable(root);
            } else if (target.classList.contains('mihc-print-modal')) {
                printModalDetails(root);
            } else if (target.classList.contains('mihc-email-overview')) {
                emailMonthlyOverview(root);
            } else if (target.classList.contains('mihc-email-table')) {
                emailAmortizationTable(root);
            } else if (target.classList.contains('mihc-email-modal')) {
                emailModalDetails(root);
            }
        });

        // Initial calculation
        calculateMortgage(root);
    }

    function boot() {
        document.querySelectorAll('.mihc').forEach(initCalculator);
    }

    function observeDynamicCalculators() {
        if (typeof MutationObserver === 'undefined') return;

        const observer = new MutationObserver(mutations => {
            for (const mutation of mutations) {
                mutation.addedNodes.forEach(node => {
                    if (!(node instanceof Element)) return;

                    if (node.matches && node.matches('.mihc')) {
                        initCalculator(node);
                        return;
                    }

                    // In case a wrapper element is inserted containing one or more calculators.
                    if (node.querySelectorAll) {
                        node.querySelectorAll('.mihc').forEach(initCalculator);
                    }
                });
            }
        });

        observer.observe(document.body, { childList: true, subtree: true });
    }

    // Support situations where this script is loaded after DOMContentLoaded (e.g. cache/performance plugins with defer).
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    // Also support calculators that are inserted later (AJAX/page builders/themes).
    observeDynamicCalculators();
})();
