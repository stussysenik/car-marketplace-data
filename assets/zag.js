/* Timeless search — zag.js vanilla combobox.
 * Framework-agnostic accessible combobox driving a real <form method="GET">.
 * The search box is the monetized surface: every submit = a real ?q= navigation.
 *
 * Stack: @zag-js/vanilla (VanillaMachine interpreter) + @zag-js/combobox.
 * No Alpine, no htmx here — just a state machine wired to real HTML.
 */
import { VanillaMachine, normalizeProps } from "https://esm.sh/@zag-js/vanilla@1.43.3"
import * as combobox from "https://esm.sh/@zag-js/combobox@1.43.3"

/* Fuzzy subsequence match: every char of `needle` must appear in order in
 * `hay`. Returns a score (lower = tighter match) or null when no match.
 * Case-insensitive. Rewards start-of-word and contiguous runs. */
function fuzzyScore(needle, hay) {
  if (!needle) return 0
  const n = needle.toLowerCase()
  const h = hay.toLowerCase()
  let score = 0
  let hi = 0
  let prev = -1
  let wordBonus = 0
  for (let ni = 0; ni < n.length; ni++) {
    const ch = n[ni]
    let found = -1
    while (hi < h.length) {
      if (h[hi] === ch) { found = hi; break }
      hi++
    }
    if (found === -1) return null
    // gap penalty: distance from previous matched char
    score += (found - prev - 1)
    // word-boundary bonus
    if (found === 0 || /[\s\-_]/.test(h[found - 1])) wordBonus -= 3
    prev = found
    hi = found + 1
  }
  return score + wordBonus + (h.length > 0 ? 0 : 0)
}

function applyProps(el, props) {
  if (!el || !props) return
  for (const [key, value] of Object.entries(props)) {
    if (value === undefined || value === null) continue
    if (key.startsWith("on") && typeof value === "function") {
      // event handlers: store as property so addEventListener isn't doubled
      el[key.toLowerCase()] = value
    } else if (typeof value === "boolean") {
      value ? el.setAttribute(key, "") : el.removeAttribute(key)
    } else if (key === "class" || key === "className") {
      if (value) el.className = value
    } else {
      el.setAttribute(key, value)
    }
  }
}

function renderItems(content, items, api) {
  content.innerHTML = ""
  if (!items.length) {
    const empty = document.createElement("li")
    empty.className = "cbx-empty"
    empty.setAttribute("data-part", "empty")
    empty.textContent = "No matches — press Enter to search"
    content.appendChild(empty)
    return
  }
  for (const item of items) {
    const li = document.createElement("li")
    const itemProps = api.getItemProps({ item })
    li.className = "cbx-item"
    li.setAttribute("data-part", "item")
    li.setAttribute("data-value", itemProps["data-value"])
    li.setAttribute("role", "option")
    li.id = itemProps.id
    li.setAttribute("aria-selected", itemProps["aria-selected"])
    li.setAttribute("data-state", itemProps["data-state"])
    li.setAttribute("data-highlighted", itemProps["data-highlighted"] || "")
    li.textContent = item.label
    if (item.meta) {
      const meta = document.createElement("span")
      meta.className = "cbx-item__meta"
      meta.textContent = item.meta
      li.appendChild(meta)
    }
    li.addEventListener("click", () => api.selectValue(item.value))
    li.addEventListener("mousemove", () => api.setHighlightValue(item.value))
    content.appendChild(li)
  }
}

function updateItemState(content, api) {
  const highlighted = api.highlightedValue
  for (const li of content.querySelectorAll('[data-part="item"]')) {
    const v = li.getAttribute("data-value")
    li.setAttribute("data-highlighted", v === highlighted ? "true" : "")
    li.setAttribute("aria-selected", api.value.includes(v) ? "true" : "false")
  }
}

export function initSearchCombobox(root, { hints }) {
  const form = root.closest("form")
  const hiddenQ = root.querySelector('input[type="hidden"][name="q"]')
  const input = root.querySelector('[data-part="input"]')
  const trigger = root.querySelector('[data-part="trigger"]')
  const positioner = root.querySelector('[data-part="positioner"]')
  const content = root.querySelector('[data-part="content"]')
  if (!input || !form) return

  // Mutable filtered list; collection reads it via getter so it stays reactive.
  let filtered = hints.slice(0, 12)
  const collection = combobox.collection({
    get items() { return filtered },
    itemToValue: (i) => i.value,
    itemToString: (i) => i.label,
  })

  const submit = (value) => {
    const v = (value || input.value).trim()
    if (!hiddenQ) { input.value = v; form.submit(); return }
    hiddenQ.value = v
    input.value = v
    form.requestSubmit ? form.requestSubmit() : form.submit()
  }

  const service = new VanillaMachine(combobox.machine, {
    id: root.id || "timeless-search",
    collection,
    placeholder: "search make, model, engine code…",
    inputBehavior: "autohighlight",
    selectionBehavior: "clear",
    openOnChange: ({ inputValue }) => inputValue.length > 0,
    loopFocus: true,
    onInputValueChange({ inputValue }) {
      const q = (inputValue || "").toLowerCase().trim()
      if (!q) {
        filtered = hints.slice(0, 12)
      } else {
        // fuzzy rank across label + value + meta, keep the top 12
        const ranked = hints
          .map(h => {
            const s1 = fuzzyScore(q, h.label)
            const s2 = fuzzyScore(q, h.value)
            const s3 = fuzzyScore(q, h.meta || "")
            const best = [s1, s2, s3].filter(x => x !== null).reduce((a, b) => Math.min(a, b), Infinity)
            return { h, score: best === Infinity ? null : best }
          })
          .filter(x => x.score !== null)
          .sort((a, b) => a.score - b.score)
          .slice(0, 12)
          .map(x => x.h)
        filtered = ranked.length ? ranked : hints.filter(h =>
          h.label.toLowerCase().includes(q) || h.value.toLowerCase().includes(q)
        ).slice(0, 12)
      }
      render()
    },
    onSelect({ value }) {
      const v = value?.[0] || input.value.trim()
      if (v) submit(v)
    },
    onHighlightChange() {
      updateItemState(content, api)
    },
  })

  service.start()
  const api = combobox.connect(service.service, normalizeProps)

  // Apply static-ish connect props to the DOM parts.
  applyProps(root, api.getRootProps())
  applyProps(input, api.getInputProps())
  applyProps(trigger, api.getTriggerProps())
  applyProps(positioner, api.getPositionerProps())
  applyProps(content, api.getContentProps())

  const render = () => {
    renderItems(content, filtered, api)
    positioner.setAttribute("data-state", api.open ? "open" : "closed")
    positioner.hidden = !api.open
    input.setAttribute("aria-expanded", api.open ? "true" : "false")
    trigger.setAttribute("aria-expanded", api.open ? "true" : "false")
  }

  trigger.addEventListener("click", () => api.setOpen(!api.open))

  // Re-render on any state change (open/close/highlight).
  service.subscribe(() => render())

  // Initial paint.
  render()

  return { api, service, submit }
}

/* Boot: enhance every [data-search-combobox] once DOM is ready. */
function boot() {
  document.querySelectorAll("[data-search-combobox]").forEach(root => {
    const dataset = root.dataset
    let hints = []
    try {
      hints = JSON.parse(dataset.hints || "[]")
    } catch (_) { hints = [] }
    if (!hints.length) return
    initSearchCombobox(root, { hints })
  })
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", boot)
} else {
  boot()
}
