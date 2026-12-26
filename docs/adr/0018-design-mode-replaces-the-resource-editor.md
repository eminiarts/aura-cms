# Design Mode replaces the Resource Editor

The Resource Editor and Design Mode serve the same person, a developer on a local machine. The editor rewrote PHP classes with regular expressions, refused resources with closures, and ADR 0004 already ruled out investing in it. In Design Mode the developer clicks an element, describes the change, and a coding agent edits the resource class, the view or the theme. So the editor is removed.

## Consequences

- Design Mode is for local development only. The integration lives in `eminiarts/aura-ai` and works with `eminiarts/t3-design-mode`. Aura core only renders `data-aura-resource`, `data-aura-page` and `data-aura-field`.
- Without an agent, a developer uses `aura:resource` and edits the PHP class.
- ADR 0008 keeps released core features free, so both packages have to be public before the stable 1.0 tag.
