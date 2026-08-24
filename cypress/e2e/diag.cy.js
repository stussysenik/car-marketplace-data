function sel(s){ return Cypress.$(s).length; }
describe('diagnose', () => {
  it('catalogs home', () => {
    cy.visit('/');
    cy.window().then(w => {
      const out = {
        carLinks: sel('a[href^="/car.php"]'),
        viewBtns: sel('[data-view]'),
        searchName: sel('[data-feed-search][name]'),
        filterSelectsNamed: sel('select[name]'),
        filterSelectsHtmx: sel('select[hx-get]'),
        forms: sel('form[action]'),
        alpineRoots: sel('[x-data]'),
        htmxAjax: sel('[hx-get],[hx-post]'),
        cards: sel('.feed-card,.feed-row'),
        url: w.location.href,
      };
      cy.writeFile('cypress/diag/home.json', out);
    });
  });
  it('catalogs car', () => {
    cy.visit('/car.php?id=lexus-rx350-2013-exec');
    cy.window().then(w => {
      const out = {
        checkoutForm: sel('form[action="/checkout"]'),
        similarCards: sel('.similar-card'),
        similarWithHref: sel('.similar-card[href]'),
        sourceLinks: sel('.btn-source'),
        repairRows: sel('.repair-table tbody tr'),
        timeline: sel('.timeline__item'),
        atomic: sel('.atomic-item'),
        alpineRoots: sel('[x-data]'),
        url: w.location.href,
      };
      cy.writeFile('cypress/diag/car.json', out);
    });
  });
});
