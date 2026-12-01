// The Statistics panel (More → Statistics): a period, its totals, each day or month, the top pages and
// referring sites. Every period comes with the editor's state (lapis.plugin('stats').periods).
export default function (lapis) {
    const { h, t } = lapis;
    const number = new Intl.NumberFormat(lapis.locale);
    const dayName = new Intl.DateTimeFormat(lapis.locale, { weekday: 'short', month: 'short', day: 'numeric' });
    const monthName = new Intl.DateTimeFormat(lapis.locale, { year: 'numeric', month: 'long' });
    let period = '30d';

    const kpis = (stats) => h('dl', { class: 'lp-stat-cards' },
        h('div', { class: 'lp-stat-card' }, h('dt', {}, t('stats.views')), h('dd', {}, number.format(stats.views))),
        h('div', { class: 'lp-stat-card' }, h('dt', {}, t('stats.visitors')), h('dd', {}, number.format(stats.visitors))),
    );
    const kvList = (rows, link = false) => h('ul', { class: 'lp-kv-list' }, ...rows.map(([key, value]) => h('li', {},
        h('span', { class: 'lp-kv-key' }, link && String(key).startsWith('/') ? h('a', { href: key }, key) : key),
        h('span', { class: 'lp-kv-val' }, number.format(value)),
    )));
    const label = (row, by) => (by === 'month' ? monthName : dayName).format(new Date(`${by === 'month' ? `${row.label}-01` : row.label}T12:00:00`));

    // Newest first, as the question is usually "how was last week".
    const table = (stats) => h('table', { class: 'lp-table' },
        h('thead', {}, h('tr', {},
            h('th', { scope: 'col' }, t(stats.by === 'month' ? 'stats.month' : 'stats.day')),
            h('th', { scope: 'col', class: 'lp-num' }, t('stats.views')),
            h('th', { scope: 'col', class: 'lp-num' }, t('stats.visitors_short')))),
        h('tbody', {}, ...[...stats.rows].reverse().map((row) => h('tr', { class: row.views ? null : 'lp-muted-row' },
            h('td', {}, label(row, stats.by)),
            h('td', { class: 'lp-num' }, number.format(row.views)),
            h('td', { class: 'lp-num' }, number.format(row.visitors))))));

    lapis.registerPanel('stats', {
        label: t('stats.title'),
        render(body) {
            const periods = lapis.plugin('stats')?.periods;

            if (!periods || !periods.all.views) {
                body.append(h('p', { class: 'lp-empty' }, t('stats.none')));
                return;
            }

            const content = h('div', { class: 'lp-plugin-panel' });
            const select = h('select', { class: 'lp-select', id: 'lp-stats-period' },
                ...['7d', '30d', '12m', 'all'].map((p) => h('option', { value: p, ...(p === period ? { selected: '' } : {}) }, t(`stats.period_${p}`))));

            const show = () => {
                const stats = periods[period];
                content.replaceChildren(
                    kpis(stats),
                    ...(stats.views ? [
                        h('h3', { class: 'lp-group-title' }, t(stats.by === 'month' ? 'stats.by_month' : 'stats.by_day')),
                        table(stats),
                        ...(stats.pages.length ? [h('h3', { class: 'lp-group-title' }, t('stats.pages')), kvList(stats.pages.map((p) => [p.path, p.views]), true)] : []),
                        ...(stats.referrers.length ? [h('h3', { class: 'lp-group-title' }, t('stats.referrers')), kvList(stats.referrers.map((r) => [r.host, r.views]))] : []),
                    ] : []),
                );
            };

            select.addEventListener('change', () => { period = select.value; show(); });
            show();

            body.append(
                h('div', { class: 'lp-field' }, h('label', { class: 'lp-label', for: 'lp-stats-period' }, t('stats.period')), select),
                content,
                h('p', { class: 'lp-help' }, t('stats.how')),
            );
        },
    });
}
