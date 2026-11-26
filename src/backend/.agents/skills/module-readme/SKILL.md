---
name: module-readme
description: Write or update README.md files for backend modules. Use when documenting why a module exists, what it provides, and how another module or application uses it.
---

# Write a module README

Write a concise English `README.md` at the module root. Read the module manifest, public contracts, and a real consumer when available. Inspect routes, providers, configuration, and migrations when they affect setup or usage.

## Required template

Copy the template to the module root as `README.md` and replace its placeholders. Keep all four section headings, their order, and their content formats. Add list items within the existing sections as needed. [README template](assets/README.template.md)

List current capabilities and relevant defaults. Explain the host application's dependency workflow, automatic registration, and any configuration that consumers supply. Verify package names, paths, signatures, defaults, and examples against the current source.
