---
name: phpdoc-and-docs-sync
description: Load when adding, renaming, changing the signature or default of, or deleting a public class, method, enum case or exception, or when editing PHPDoc, README.md or docs/. Enforces the code-and-docs sync rule.
---

# PHPDoc and docs sync

## Mandatory sync rule

Update `README.md` and the matching guide in `docs/` in the **same change** as any public API or default-value change. A code change with stale documentation is incomplete.

"Public API" means: class, interface, trait, enum case, exception, method name, parameter name/type/default, or return type.

## PHPDoc standard

- Document every public class and method.
- Include `@param` for every parameter (type + meaning), `@return` unless the method returns `void`, and `@throws` for every exception the method can actually throw, using the real class name.
- Keep annotations truthful: when validation moves to a validator, the `@throws` belongs where the exception is actually thrown.

## `@example` requirement

Add an `@example` tag for query options that render to a Typesense parameter, showing `input => output`:

```
@example
  $query->groupLimit(3) => ['group_limit' => 3]
```

## Docs build

- `docs/` and `README.md` are the editable source.
- Regenerate the PHP reference with `composer docs:api` (phpDocumentor).
- Render the Markdown guides to HTML with `composer docs:build` (PHP, no Node.js).
- Check internal links with `composer docs:check`.

## Safe examples

Use placeholders only: `YOUR_API_KEY`, `localhost`, `products`, `users`. Never put real credentials, tokens or private hosts in docs, PHPDoc or commit messages.

## Pre-completion checklist

- [ ] Public class/method/enum case/exception added, renamed, removed or changed? `README.md` and `docs/` updated.
- [ ] Default value changed? The docs mention the new default.
- [ ] Every `@throws` matches an exception that can really be thrown.
- [ ] `@example` present for query options.
- [ ] No real credentials in any example.
