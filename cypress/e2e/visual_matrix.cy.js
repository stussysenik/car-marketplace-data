/// <reference types="cypress" />
/**
 * Visual matrix — captures every key surface at mobile (378) and desktop (1280)
 * width. This is the launch-readiness mirror: if it looks quiet, precise, and
 * correctly spaced here, it ships. Run with: npm run visual
 */

const CAR_ID = 'lexus-rx350-2013-exec';
const paths = {
  home: `/`,
  car: `/car.php?id=${CAR_ID}`,
  analytics: `/analytics`,
};

const viewports = [
  { name: 'mobile', width: 378, height: 812 },
  { name: 'desktop', width: 1280, height: 800 },
];

describe('Timeless — launch visual matrix', () => {
  beforeEach(() => {
    cy.freezeMotion();
  });

  context('Home feed', () => {
    viewports.forEach(({ name, width, height }) => {
      it(`home feed — magazine view (${name})`, () => {
        cy.openAt(paths.home, width, height);
        cy.get('.magazine-card').should('have.length.greaterThan', 0);
        cy.get('.magazine__track').should('exist');
        cy.screenshot(`home-magazine-${name}`, { capture: 'viewport' });
      });

      it(`home feed — list view (${name})`, () => {
        cy.visit('/', { qs: { view: 'list' } });
        cy.viewport(width, height);
        cy.get('body', { timeout: 10000 }).should('exist');
        cy.wait(400);
        cy.get('.feed-row, .feed-card').should('have.length.greaterThan', 0);
        cy.screenshot(`home-list-${name}`, { capture: 'viewport' });
      });

      it(`home feed — gallery view (${name})`, () => {
        cy.visit('/', { qs: { view: 'gallery' } });
        cy.viewport(width, height);
        cy.get('body', { timeout: 10000 }).should('exist');
        cy.wait(400);
        cy.get('.feed-grid').should('exist');
        cy.screenshot(`home-gallery-${name}`, { capture: 'viewport' });
      });

      it(`home feed — reader view (${name})`, () => {
        cy.visit('/', { qs: { view: 'reader' } });
        cy.viewport(width, height);
        cy.get('body', { timeout: 10000 }).should('exist');
        cy.wait(400);
        cy.get('.db-table').should('exist');
        cy.screenshot(`home-reader-${name}`, { capture: 'viewport' });
      });

      it(`home feed — deal carousel (${name})`, () => {
        cy.visit('/', { qs: { view: 'list' } });
        cy.viewport(width, height);
        cy.get('body', { timeout: 10000 }).should('exist');
        cy.wait(400);
        cy.get('.deal-carousel').should('exist');
        cy.screenshot(`home-deals-${name}`, { capture: 'viewport' });
      });
    });
  });

  context('Car detail', () => {
    viewports.forEach(({ name, width, height }) => {
      it(`car detail — header + stats (${name})`, () => {
        cy.openAt(paths.car, width, height);
        cy.get('.detail-header').should('exist');
        cy.get('.detail-stats').should('exist');
        cy.screenshot(`car-header-${name}`, { capture: 'viewport' });
      });

      it(`car detail — repairs + projection (${name})`, () => {
        cy.openAt(paths.car, width, height);
        cy.get('.repair-table').should('exist');
        cy.get('.timeline').should('exist');
        cy.screenshot(`car-repairs-${name}`, { capture: 'viewport' });
      });

      it(`car detail — similar + paywall (${name})`, () => {
        cy.openAt(paths.car, width, height);
        cy.get('.similar-grid').should('exist');
        cy.get('.deal-action-panel').should('exist');
        cy.screenshot(`car-bottom-${name}`, { capture: 'viewport' });
      });
    });
  });

  context('Analytics', () => {
    viewports.forEach(({ name, width, height }) => {
      it(`analytics dashboard (${name})`, () => {
        cy.openAt(paths.analytics, width, height);
        cy.get('h1').should('exist');
        cy.screenshot(`analytics-${name}`, { capture: 'viewport' });
      });
    });
  });
});
