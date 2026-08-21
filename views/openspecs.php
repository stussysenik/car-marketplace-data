<?php
/**
 * OpenSpec browser: lists specs + changes, renders artifact markdown.
 *
 * Shows everything by default; clicking a change expands its artifacts
 * (proposal, design, tasks, specs) inline via htmx.
 */
ob_start();
?>

<section class="mb5">
  <h1 class="f1 fw7 mb2">OpenSpec</h1>
  <p class="f4 gray measure-wide">
    Specs and changes — the product's decision log. Every capability spec
    and every change proposal, design, and task list, browsable.
  </p>
</section>

<!-- Specs -->
<?php if (!empty($index['specs'])): ?>
<section class="mb5">
  <h2 class="f3 fw7 mb3 bb b--dark-gray pb2">Capability Specs</h2>
  <div class="flex flex-wrap gap3">
    <?php foreach ($index['specs'] as $s): ?>
      <div class="bg-white-05 br3 pa4 w-100">
        <h3 class="f4 fw7 accent-color mb2"><?= htmlspecialchars($s['capability']) ?></h3>
        <a href="<?= htmlspecialchars($s['path']) ?>" class="link silver f6 hover-white">
          <?= htmlspecialchars($s['path']) ?>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Changes -->
<section>
  <h2 class="f3 fw7 mb3 bb b--dark-gray pb2">
    Changes
    <span class="f6 gray ml2"><?= count($index['changes']) ?> total</span>
  </h2>

  <?php if (empty($index['changes'])): ?>
    <p class="gray">No changes yet. Start one with <code class="bg-white-10 ph2 pv1 br2">/opsx:new</code>.</p>
  <?php endif; ?>

  <?php foreach ($index['changes'] as $ch): ?>
    <article class="bg-white-05 br3 pa4 mb4">
      <!-- Header -->
      <div class="flex items-center justify-between mb3">
        <div>
          <h3 class="f3 fw7 near-white"><?= htmlspecialchars($ch['name']) ?></h3>
          <div class="f6 gray mt1">
            <?= htmlspecialchars($ch['created'] ?? 'no date') ?>
            <?php if ($ch['schema']): ?>
              · <span class="silver"><?= htmlspecialchars($ch['schema']) ?></span>
            <?php endif; ?>
          </div>
        </div>
        <?php
        $statusClass = match ($ch['status']) {
            'done'        => 'accent-color',
            'in-progress' => 'yellow',
            'planned'     => 'gray',
        };
        ?>
        <span class="f6 <?= $statusClass ?> bb b--<?= $statusClass ?> pb1">
          <?= htmlspecialchars($ch['status']) ?>
        </span>
      </div>

      <!-- Artifact navigation: click to expand inline -->
      <div class="flex flex-wrap gap3 mb3">
        <?php if ($ch['proposal']): ?>
          <a href="#"
             hx-get="/api/openspecs?artifact=proposal&change=<?= urlencode($ch['slug']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="link f6 ba b--dark-gray br2 ph2 pv1 hover-bg-white-10">
            proposal
          </a>
        <?php endif; ?>
        <?php if ($ch['design']): ?>
          <a href="#"
             hx-get="/api/openspecs?artifact=design&change=<?= urlencode($ch['slug']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="link f6 ba b--dark-gray br2 ph2 pv1 hover-bg-white-10">
            design
          </a>
        <?php endif; ?>
        <?php if ($ch['tasks']): ?>
          <a href="#"
             hx-get="/api/openspecs?artifact=tasks&change=<?= urlencode($ch['slug']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="link f6 ba b--dark-gray br2 ph2 pv1 hover-bg-white-10">
            tasks
          </a>
        <?php endif; ?>
        <?php foreach ($ch['specs'] as $sp): ?>
          <a href="#"
             hx-get="/api/openspecs?artifact=spec&change=<?= urlencode($ch['slug']) ?>&cap=<?= urlencode($sp['capability']) ?>"
             hx-target="#artifacts-<?= md5($ch['slug']) ?>"
             hx-swap="innerHTML"
             class="link f6 ba b--accent br2 ph2 pv1 hover-bg-white-10 accent-color">
            spec: <?= htmlspecialchars($sp['capability']) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Artifact content target -->
      <div id="artifacts-<?= md5($ch['slug']) ?>" class="pt3 bt b--dark-gray">
        <p class="f6 gray">Click an artifact above to read it.</p>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
