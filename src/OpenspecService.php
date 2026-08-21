<?php
/**
 * OpenSpec artifact browser.
 *
 * Reads the openspec/ directory (specs + changes) and exposes it as structured
 * data. Pure functions over the filesystem — no mutation, no hidden state.
 *
 * Layout:
 *   openspec/
 *     specs/             ← capability specs (free-form markdown)
 *     changes/<name>/    ← each change:
 *       .openspec.yaml   ← schema + created
 *       proposal.md
 *       design.md
 *       tasks.md
 *       specs/<cap>/spec.md
 */

function openspec_dir(): string
{
    return realpath(__DIR__ . '/../openspec') ?: __DIR__ . '/../openspec';
}

/**
 * Scan the openspec tree and return everything needed to render the browser.
 */
function openspec_index(): array
{
    return [
        'specs'   => openspec_list_specs(),
        'changes' => openspec_list_changes(),
    ];
}

// --- specs/ ------------------------------------------------------------

function openspec_list_specs(): array
{
    $dir = openspec_dir() . '/specs';
    if (!is_dir($dir)) return [];

    $specs = [];
    foreach (glob($dir . '/*/spec.md') ?: [] as $path) {
        $cap = basename(dirname($path));
        $specs[] = [
            'capability' => $cap,
            'path'       => '/openspec/specs/' . $cap . '/spec.md',
            'content'    => file_get_contents($path) ?: '',
        ];
    }
    return $specs;
}

// --- changes/ -----------------------------------------------------------

function openspec_list_changes(): array
{
    $dir = openspec_dir() . '/changes';
    if (!is_dir($dir)) return [];

    $changes = [];
    foreach (glob($dir . '/*', GLOB_ONLYDIR) ?: [] as $cdir) {
        $name = basename($cdir);
        if ($name === 'archive') continue; // archived changes live here, not active
        $changes[] = openspec_load_change($name, $cdir);
    }
    // newest first by created date
    usort($changes, fn($a, $b) => ($b['created'] ?? '') <=> ($a['created'] ?? ''));
    return $changes;
}

function openspec_load_change(string $name, string $dir): array
{
    $yaml = openspec_parse_yaml($dir . '/.openspec.yaml');

    $change = [
        'name'      => $name,
        'slug'      => $name,
        'created'   => $yaml['created'] ?? null,
        'schema'    => $yaml['schema'] ?? null,
        'status'    => openspec_change_status($dir),
        'proposal'  => openspec_read($dir . '/proposal.md'),
        'design'    => openspec_read($dir . '/design.md'),
        'tasks'     => openspec_read($dir . '/tasks.md'),
        'specs'     => [],
    ];

    // capability specs inside this change
    $specsDir = $dir . '/specs';
    if (is_dir($specsDir)) {
        foreach (glob($specsDir . '/*/spec.md') ?: [] as $path) {
            $cap = basename(dirname($path));
            $change['specs'][] = [
                'capability' => $cap,
                'path'       => str_replace(openspec_dir(), '/openspec', $path),
                'content'    => file_get_contents($path) ?: '',
            ];
        }
    }

    return $change;
}

/**
 * Derive change status from tasks.md checkbox state.
 * done = all checked, in-progress = some checked, planned = none checked.
 */
function openspec_change_status(string $dir): string
{
    $tasks = openspec_read($dir . '/tasks.md');
    if ($tasks === null) return 'planned';

    $total = preg_match_all('/^- \[[ x]\]/m', $tasks, $m);
    if ($total === 0) return 'planned';

    $done = preg_match_all('/^- \[x\]/m', $tasks, $m);
    if ($done === $total) return 'done';
    if ($done > 0) return 'in-progress';
    return 'planned';
}

// --- helpers ------------------------------------------------------------

function openspec_read(string $path): ?string
{
    if (!is_file($path)) return null;
    $content = file_get_contents($path);
    return $content !== false ? $content : null;
}

/**
 * Minimal YAML parser: only handles the flat `key: value` lines we use in
 * .openspec.yaml (schema, created). No nested structures needed.
 */
function openspec_parse_yaml(string $path): array
{
    $raw = openspec_read($path);
    if ($raw === null) return [];

    $out = [];
    foreach (explode("\n", $raw) as $line) {
        if (preg_match('/^(\w[\w\-]*)\s*:\s*(.+)$/', trim($line), $m)) {
            $out[$m[1]] = trim($m[2]);
        }
    }
    return $out;
}
