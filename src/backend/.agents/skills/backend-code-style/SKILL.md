---
name: backend-code-style
description: Apply PHP code style when writing, editing, or reviewing backend service code. Covers class and property modifiers, block and constructor layout, named arguments for project-owned calls, and PHPDoc formatting.
---

# Backend PHP code style

- Default to `final readonly class`. Keep each modifier the class can support. Use `readonly` on individual properties that are assigned once when the class needs mutable state. Use `final` to prevent property redeclaration in subclasses where PHP permits it. Respect PHP and framework inheritance requirements.
- Expand class and control structure bodies across multiple lines, including empty bodies. Put class braces on separate lines. Use braces for control structures such as `if`, `foreach`, and `while`, and put body statements on their own lines, including single-statement bodies.

  ```php
  final readonly class ListProjectsQuery
  {
  }
  ```

- Write constructor bodies in full, even when empty. Put each constructor parameter on its own line with a trailing comma, including when there is a single parameter. Close a multiline parameter list with `) {` and put the closing brace on its own line.

  ```php
  public function __construct(
      private ProjectRepository $projects,
  ) {
  }
  ```

- Use named arguments for every argument passed to a function, method, or constructor defined in project-owned code, including calls with a single argument. Use the parameter name declared in the signature. PHP built-ins and third-party APIs follow their own conventions, including inherited methods declared by a dependency.

  ```php
  if (!$this->projects->delete(id: $command->id)) {
      throw new ProjectNotFound();
  }
  ```

- Format every PHPDoc block across multiple lines, including single annotations. Put the opening and closing markers on their own lines.

  ```php
  /**
   * @return array{id: string, name: string}
   */
  ```
