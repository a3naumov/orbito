---
name: react-component-structure
description: Create React components in TypeScript or reorganize existing ones into component folders with consistent filenames, colocated styles, and private helpers. Use when adding a component or moving its files across ownership boundaries.
---

# React component structure

Find the narrowest existing owner for the component. Use that owner's `components` directory and an existing family if it matches the component's purpose. Give the component a kebab-case directory and a matching TSX filename.

```text
components/status-indicator/
├── index.ts
├── status-indicator.tsx
└── styles.css
```

- Keep one component per TSX file. Export the component and any public types through `index.ts`. Import across component boundaries through the destination's entry point where the project uses barrels.
- Place component-owned CSS in `styles.css` and import it from the TSX file. Use `styles.module.css` when the project uses CSS Modules. Create a stylesheet when the component needs its own rules. Keep its responsive rules with its base styles.
- Keep helpers, constants, and types used by one component in its directory. Name private files for their purpose. Put contracts shared by multiple components and fixture data in the owning module's existing directories for those roles.
- Keep layout and placement-specific overrides with the composing page or parent component. Shared theme tokens and resets belong in the theme.

When moving existing files, preserve the rendered markup, public API, and CSS cascade. Check the rendered component at affected viewport widths after splitting styles, and run the project's relevant formatting and build checks.
