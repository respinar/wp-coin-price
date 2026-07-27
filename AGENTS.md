# AGENTS.md

# Coin Price Table UI/UX Design Guidelines

This document defines the design principles for the Coin Price Table used on arsincoin.com. The goal is to create a modern, premium financial interface that feels closer to TradingView, Binance, or modern banking applications than a traditional HTML table.

---

# Design Philosophy

## Priorities

1. Readability
2. Trust
3. Simplicity
4. Performance
5. Responsiveness

The interface should emphasize data instead of decoration. Colors, shadows, and animations should support the content rather than compete with it.

---

# Visual Identity

## Style

- Clean
- Premium
- Minimal
- Financial
- Modern

Avoid:

- heavy gradients
- thick borders
- glossy buttons
- unnecessary animations
- skeuomorphic effects

---

# Color Palette

Use mostly neutral colors.

Gold is an accent, **not** the primary interface color.

Recommended palette:

| Purpose | Color |
|----------|---------|
| Background | #F8FAFC |
| Card | #FFFFFF |
| Text | #0F172A |
| Secondary text | #64748B |
| Border | #E5E7EB |
| Success | #16A34A |
| Success background | #DCFCE7 |
| Danger | #DC2626 |
| Danger background | #FEE2E2 |
| Action Blue | #2563EB |
| Gold Accent | #D4AF37 |

Gold should only appear in:

- active states
- selected buttons
- highlighted controls
- subtle decorative elements

---

# Layout

Desktop uses a table.

Mobile uses cards.

Never force horizontal scrolling on phones.

---

# Desktop

Rows should look like floating cards instead of spreadsheet rows.

Recommended:

- white background
- 18–22px radius
- soft shadow
- generous spacing

Avoid:

- dense tables
- visible cell borders

---

# Mobile

Each coin becomes an independent card.

Example:

┌─────────────────────────┐
│ 🪙 امامی                │
├─────────────────────────┤
│ Buy      185,000,000    │
│ Sell     189,000,000    │
│ ▲ +2.8%        📈       │
└─────────────────────────┘

This is easier to scan than a compressed table.

---

# Typography

Hierarchy is critical.

Coin Name

- 18px
- 700 weight

Price

- 17px
- 800 weight

Currency

- 13px
- muted

Metadata

- small
- gray
- visually secondary

---

# Images

Coin images should be

- circular
- centered
- light gold background
- subtle gold border

Hover may slightly enlarge the image.

---

# Price Changes

Never display percentage as plain text.

Instead use rounded badges.

Positive

- green background
- green text
- upward arrow

Negative

- red background
- red text
- downward arrow

---

# Chart Button

Chart button should be a rounded square.

States:

Default

- light gray

Hover

- blue

Expanded

- gold

This immediately communicates state.

---

# Chart

The expanded chart should appear inside a soft card.

Recommended:

- rounded corners
- light background
- padding
- fade animation

Avoid:

- sharp borders
- full-width harsh containers

---

# Period Selector

Use pill buttons.

24h

Week

Month

Year

Inactive

- gray

Hover

- slightly darker gray

Active

- gold gradient

---

# Shadows

Use subtle shadows.

Avoid dramatic elevation.

Recommended:

Small

0 2px 8px rgba(0,0,0,.05)

Hover

0 12px 32px rgba(0,0,0,.08)

---

# Spacing

Prefer whitespace over borders.

Recommended spacing:

Card padding

18–24px

Gap between rows

12–16px

Section spacing

24–40px

---

# Animations

Animations should communicate interaction.

Recommended:

- hover lift
- fade in
- expand/collapse
- button transition

Duration

200–300ms

Avoid:

- bouncing
- elastic effects
- flashy motion

---

# Hover

Hover should:

- slightly lift card
- increase shadow
- slightly enlarge coin image
- highlight chart button

Nothing else.

---

# Accessibility

Always provide:

- keyboard focus styles
- sufficient color contrast
- screen-reader labels
- visible focus ring

Never rely only on color.

---

# Responsive Strategy

Desktop

Table layout.

Tablet

Compact table.

Mobile

Cards.

Do not rely on horizontal scrolling.

---

# HTML Recommendations

Instead of

```html
<tr>...</tr>
<tr class="coin-price-table__chart-row">...</tr>
```

Prefer

```html
<tbody class="coin-price-item">

<tr class="coin-price-row">
...
</tr>

<tr class="coin-price-table__chart-row">
...
</tr>

</tbody>
```

Advantages:

- cleaner CSS
- easier animations
- simpler JavaScript
- better expand/collapse logic
- future-proof for filtering and sorting

---

# JavaScript Guidelines

Use progressive enhancement.

The table should remain usable without JavaScript.

JavaScript should only enhance:

- chart loading
- expand/collapse
- animations
- AJAX updates

---

# Performance

Prefer:

- CSS transitions
- GPU-friendly transforms
- opacity animations

Avoid:

- layout thrashing
- expensive box shadows
- unnecessary DOM manipulation

---

# Future Features

Possible enhancements:

- sticky table header
- live price updates
- price flash animation
- search
- filtering
- sorting
- favorites
- compare coins
- sparkline charts
- dark mode toggle

Design should allow these without structural changes.

---

# Inspiration

The UI should resemble modern financial platforms rather than traditional admin tables.

Recommended references:

- TradingView
- Binance
- Stripe Dashboard
- Linear
- Vercel Dashboard
- Apple Wallet
- Modern banking applications

---

# Summary

The Coin Price Table should feel like a premium financial product.

The emphasis should always be:

- clarity over decoration
- whitespace over borders
- subtle motion over flashy animation
- typography over excessive color
- trust over visual noise
- performance over complexity

Every design decision should make price comparison faster and easier while reinforcing the credibility of the platform.
