# Review notes

The catalog tests ran on PHP 8.1 with a scrubbed database. The combined working copy passed 75 tests and 452 assertions. Browser checks simulated audio play and confirmed next chapter selection in the existing template and the separate demo. Test real streaming, unsupported formats, pause, playback errors, keyboard and mobile controls before merging.

## Independent demonstration

- The preview sends a content security policy, prevents MIME sniffing and requests that crawlers leave staging out of indexes. A named crawler filter is limited to matching stated user agents. Neither crawler rules nor hiding a URL restrict access to people.
- Optional Turnstile verification and optional StopForumSpam IP lookups are hosting choices. Both are disabled by default. Review third-party data disclosure, exceptions, availability and accessibility before enabling. No live service verification is claimed.
- WordPress pages come from a fixed public feed. The demonstration reconstructs permitted tags and links, excluding active scripts, forms and embeds. Official pages remain available for interactions. This requires no WordPress admin credentials.
- The demo worker caches selected static files within the catalog path. Downloaded chapters require user action and are stored in IndexedDB. Bookmarks and progress stay in browser storage. Other scripts sharing an origin may access that storage. Use a dedicated origin for a production deployment. Review storage quotas and shared device privacy.
- A five-minute server cache is limited to fixed public queries for common lists. Search strings and private profiles stay out of it. Inline summaries increase initial HTML slightly and require no extra hover request. The app can use additional data for installation assets and saved audio.
- The proposed account profile patch uses the signed-in catalog identity. Review migration, account authorization, image handling, moderation and removal before release.

These changes do not upgrade CodeIgniter, WordPress or phpBB. This is a design and engineering proposal, not a security audit. Report any sensitive findings privately through the project's preferred channel.

