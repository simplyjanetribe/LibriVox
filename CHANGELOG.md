# Modernization preview

## Listener experience

- Browse the original catalog data in a responsive interface with day and night themes, alphabetical categories, nested genres, per-status counts and direct download links.
- Preview descriptions on hover, keyboard or tap. Structured cast credits retain reader links and separate production roles.
- Use one compact player across supported internal navigation, with seek, volume, speed, chapter controls, Media Session and locally saved progress.
- Save books and explicitly download individual chapters for offline listening. Added installation instructions, icons, maskable artwork, screenshots and shortcuts.
- Aligned download, Info and Play controls on the home page. Added original footer resources, catalog statistics, public-domain notice, community pages, blog, API reference and social metadata.

## Maintainer changes

The independent preview keeps PHP and CodeIgniter 3. Its distribution lives under LibriVox/. Related upstream proposals in contributions/ are independent of the preview and target the original catalog and theme. No database changes are needed for the preview. Only the optional upstream account editor requires a schema migration.

- application/controllers/Preview.php and application/helpers handle public queries, cached lists, blog excerpts and restricted page rendering.
- application/views contains the page templates, credits, social cards, genre directory and player markup.
- public_html/studio contains the design and browser behavior. navigation.js preserves the player while replacing the header and main content. player.js owns audio, playback controls, synchronization and media metadata. app.js manages the device shelf and downloads. theme.js handles device preference and manual selection. library.js initializes per-page interactions with abortable event handlers.
- manifest.webmanifest, lv-worker.js, shelf.html, app-icons and app-screens provide PWA installation and the offline interface.
- index.php, application/visitor.php and application/profile-editor.php handle staging headers, optional visitor checks and restricted test editing.

The preview provides public browsing, not a production replacement for WordPress, phpBB, the volunteer workflow or the official API server.

