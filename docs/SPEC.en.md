[Türkçe](SPEC.md) · [English](SPEC.en.md) · [Deutsch](SPEC.de.md)

# v0.33.3 compatibility

The root `VERSION` file is authoritative. Share manual test results and obtain explicit approval for this version before publishing.

CI checks dependencies and all Git history. An annotated tag on main produces a source ZIP, SHA-256 and changelog notes. Keep the contact address in README and SECURITY only. Preserve old tags and commits. No schema, access or hosting changes.

[REQUIREMENTS](REQUIREMENTS.md) · [TRACEABILITY](TRACEABILITY.md)

Release checkout uses the event commit. The annotated tag, HEAD and origin/main must resolve to the same commit. CI rehearses packaging in a temporary repository without publishing.

Centralize TR/EN/DE catalogs and CSS variables. Check placeholders, offline language selection and PHP code in CI. Keep inventory values unchanged. Replicate only verified encrypted inventory backups when explicitly configured.

## Fixed web root

Keep the application directly in the domain directory across updates without a version subdirectory. Expose only public_html/ to the web. Mirror public/ into public_html/ including hidden files and built assets, using deploy/public_html/index.php as the sole replacement for index.php. Preserve .env and storage/ contents and permissions. Keep archives and backups outside the domain directory.
