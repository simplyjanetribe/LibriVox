# Contributing to the preview

Please use a scrubbed catalog and keep credentials and private data outside version control. Include the route, expected behavior, browser, screen size and relevant tests with each change. Never attach live account data, private profile codes or database dumps.

For integration with LibriVox, discuss the proposal with the maintainers first. See [the original contribution guide](https://github.com/LibriVox/librivox-catalog/blob/master/CONTRIBUTING.md). Start with a small change such as the chapter player or deployment URL fix. Apply each patch to its own clean checkout, verify the current branch and review any migration separately. Do not copy the preview over a production site.

The two player implementations serve different reviews. The small upstream patch adds a basic player to the original PHP template. Persistent navigation, the unified player, shelf and responsive design are demonstrated together in the preview directory. Port these incrementally after reviewing routing, sessions, cache scope, accessibility and deployment settings. Test the WordPress theme with its real sidebar and plugins.

Use [the testing checklist](TESTING.md) and record measurements with the same database and hosting conditions. A change to an asset cached by the service worker needs a new cache identifier. Update the version in the PHP and shelf templates and keep the worker asset version check synchronized.

