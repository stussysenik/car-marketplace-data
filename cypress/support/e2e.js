// Shared helpers for the Timeless visual suite.

// Visit a path and wait for the feed / key markers to settle.
Cypress.Commands.add('openAt', (path, width = 1280, height = 800) => {
  cy.viewport(width, height);
  cy.visit(path);
  // Wait for Alpine + htmx to settle.
  cy.get('body', { timeout: 10000 }).should('exist');
  cy.wait(400);
});

// Freeze animated elements so screenshots are deterministic.
Cypress.Commands.add('freezeMotion', () => {
  cy.document().then((doc) => {
    const style = doc.createElement('style');
    style.setAttribute('data-freeze', 'true');
    style.textContent =
      '*, *::before, *::after { animation: none !important; transition: none !important; }';
    doc.head.appendChild(style);
  });
});
