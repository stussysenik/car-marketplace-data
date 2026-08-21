<?php
/**
 * OpenSpec browser: lists specs + changes, renders artifact markdown.
 *
 * Shows everything by default; clicking a change expands its artifacts
 * (proposal, design, tasks, specs) inline via htmx.
 */
ob_start();
?>

<section class="section--tight">
  <h1>OpenSpec</h1>
  <p>Specs and changes — the product's decision log. Every capability spec
  and every change proposal, design, and task list, browsable.</p>
</section>

<!-- Specs -->
<?php if (!empty($index['specs'])): ?>
<section class="u-mb-5">
  <h2 class="u-mb-3" style="border-bottom:1px solid var(--border);padding-bottom:var(--space-3)">Capability Specs</h2>
  <div class="u-flex u-flex-wrap u-gap-3">
    <?php foreach ($index['specs'] as $s): ?>
      <div class="surface" style="padding:var(--space-4);flex:1;min-width:200px">
        <h3 class="fw6 u-mb-1"><?= htmlspecialchars($s['capability']) ?></h3>
        <a href="<?= htmlspecialchars($s['path']) ?>" class="text-xs" style="color:var(--text-tertiary)">
          <?= htmlspecialchars($s['path']) ?>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Changes -->
<section>
  <h2 class="u-mb-3" style="border-bottom:1px solid var(--border);padding-bottom:var(--space-3)">
    Changes
    <span class="text-xs" style="color:var(--text-tertiary)"><?= count($index['changes']) ?> total</span>
  </h2>

  <?php if (empty($index['changes'])): ?>
    <p class="text-tertiary">No changes yet.</p>
  <?php endif; ?>

  <?php foreach ($index['changes'] as $ch): ?>
    <article class="surface u-mb-4" style="padding:var(--space-5)">
      <!-- Header -->
      <div class="u-flex u-flex-between u-mb-3">
        <div>
          <h3 class="fw6 u-mb-1"><?= htmlspecialchars($ch['name']) ?></h3>
          <div class="text-xs" style="color:var(--text-tertiary)">
            <?= htmlspecialchars($ch['created'] ?? 'no date') ?>
            <?php if ($ch['schema']): ?>
              · <span style="color:var(--text-secondary)"><?= htmlspecialchars($ch['schema']) ?></span>
            <?php endif; ?>
          </div>
        </div>
        <?php
        $statusColor = match ($ch['status']) {
            'done'        => 'var(--success)',
            'in-progress' => 'var(--warning)',
            'planned'     => 'var(--text-tertiary)',
        };
        ?>
        <span class="text-xs" style="color:<?= $statusColor ?>;border-bottom:1px solid <?= $statusColor ?>;padding-bottom:2px">
          <?= htmlspecialchars($ch['status']) ?>
        </span>
      </div>

      <!-- Artifact navigation: click to expand inline -->
      <div class="u-flex u-flex-wrap u-gap-2 u-mb-3">
        <?php if ($ch['proposal']): ?>
          <button type="button"
             hx-get="/api/openspecs?artifact=proposal&change=<?= urlencode($ch['slug']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="filter-chip">
            proposal
          </button>
        <?php endif; ?>
        <?php if ($ch['design']): ?>
          <button type="button"
             hx-get="/api/openspecs?artifact=design&change=<?= urlencode($ch['slug']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="filter-chip">
            design
          </button>
        <?php endif; ?>
        <?php if ($ch['tasks']): ?>
          <button type="button"
             hx-get="/api/openspecs?artifact=tasks&change=<?= urlencode($ch['slug']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="filter-chip">
            tasks
          </button>
        <?php endif; ?>
        <?php foreach ($ch['specs'] as $sp): ?>
          <button type="button"
             hx-get="/api/openspecs?artifact=spec&change=<?= urlencode($ch['slug']) ?>&cap=<?= urlencode($sp['capability']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="filter-chip filter-chip--active">
            spec: <?= htmlspecialchars($sp['capability']) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <!-- Artifact content target -->
      <div id="artifacts-<?= md5($ch['slug']) ?>" style="border-top:1px solid var(--border);padding-top:var(--space-4)">
        <p class="text-xs" style="color:var(--text-tertiary)">Click an artifact above to read it.</p>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
