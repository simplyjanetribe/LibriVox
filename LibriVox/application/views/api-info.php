<?php defined('BASEPATH') OR exit; ?>
<section class="lv-information api-guide">
<article class="primary-content">
<a href="?blog=all">LibriVox Blog</a>
<h1>API documentation</h1>
<div class="post-content">
<p>Look up audiobooks, individual tracks and authors. The examples below open the live API at <strong>librivox.org</strong> in a new tab.</p>
<blockquote>Start with one book in JSON. The audiobook feed defaults to 50 results and accepts up to 500 per request.</blockquote>
<a href="https://librivox.org/api/feed/audiobooks/?id=52&amp;format=json" target="_blank" rel="noopener noreferrer">Open a sample JSON response ↗</a>
<h2 id="audiobooks">Audiobooks</h2>

<p><code>GET /api/feed/audiobooks</code></p>

<p>Parameters:</p>

<ul>
	<li><code>id</code> — fetches a single record</li>
	<li><code>since</code> — takes a UNIX timestamp; returns only the projects cataloged since that date</li>
	<li><code>author</code> — all projects with matching authors</li>
	<li><code>title</code> — all projects with matching titles</li>
	<li><code>genre</code> — all projects with matching genres</li>
	<li><code>fields</code> — if set, will return ONLY the listed fields</li>
	<li><code>extended</code> — if set to 1, will include certain optional fields (see "List of return fields")</li>
	<li><code>coverart</code> — if set to 1, will include optional fields related to cover-art</li>
	<li><code>limit</code> — will cap the number of results you receive.  Defaults to 50.  Can no longer be set above 500.</li>
	<li><code>offset</code> — if set, will skip this many of the first results, allowing you to access results beyond that limit</li>
	<li><code>format</code> — how the server will format results for you</li>
	<li><code>sort_order</code> — the ordering of results, as sorted by project id.  Either 'asc' (smallest IDs first, the default) or 'desc' (the opposite).</li>
</ul>

<h3>Search and wild-cards</h3>
<p>Note that the title, author & genre may be searched on with ^ as before, to anchor the beginning of the search term.</p>
Example - all books with titles beginning with "best":<br>
<a target="_blank" rel="noopener noreferrer" href="https://librivox.org/api/feed/audiobooks/title/^best">https://librivox.org/api/feed/audiobooks/title/^best</a>

<h3>Parameters and URL formatting</h3>
<p>Parameters do not have to appear in '?param=value' format, but can also appear as paths ('/param/value').</p>
Valid examples:<br>
<a target="_blank" rel="noopener noreferrer" href="https://librivox.org/api/feed/audiobooks/?id=52&format=xml">https://librivox.org/api/feed/audiobooks/?id=52&format=xml</a><br>
or<br>
<a target="_blank" rel="noopener noreferrer" href="https://librivox.org/api/feed/audiobooks/id/52/format/xml">https://librivox.org/api/feed/audiobooks/id/52/format/xml</a><br>

<h3>Large-dataset queries</h3>
<p>
	Note that 'limit' and 'offset' work similarly to those statements in SQL.  If you need more than 500 results, you can send multiple
	requests, using 'offset' to skip the ones you've previously accessed.  If you intend to access a large number of records this way, please be
	considerate, and add a delay between your requests.
</p>
Example - the first three books beginning with "best", and then the next three:<br>
<a target="_blank" rel="noopener noreferrer" href="https://librivox.org/api/feed/audiobooks/title/^best?limit=3">https://librivox.org/api/feed/audiobooks/title/^best?limit=3</a><br>
<a target="_blank" rel="noopener noreferrer" href="https://librivox.org/api/feed/audiobooks/title/^best?limit=3&offset=3">https://librivox.org/api/feed/audiobooks/title/^best?limit=3&offset=3</a></p>

<h3 id="return_formats">Return formats</h3>
<p>The default format is xml, but also currently available are 'json', 'jsonp', 'serialized', and 'php' ('array()' format)</p>
Example:<br>
<a target="_blank" rel="noopener noreferrer" href="https://librivox.org/api/feed/audiobooks/?id=52&format=json">https://librivox.org/api/feed/audiobooks/?id=52&format=json</a>

<h3>Requesting specific fields:</h3>

<p>
	Use either syntax to request specific fields.<br>
	&fields={id,title,authors,url_rss}<br>
	or<br>
	&fields[]=id&fields[]=title&fields[]=authors&fields[]=url_rss
</p>

<p>This supports sub-groups (authors, translators, sections, genres) but not fields within the subgroups (yet)</p>

<h3 id="fields">Available fields</h3>
<p>* indicates a field that is not included by default.</p>
<ul>
	<li><code>id</code> — the LibriVox ID number for this recording project</li>
	<li><code>title</code> — the title of the work</li>
	<li><code>description</code> — a blurb by the coordinator or reader</li>
	<li><code>url_text_source</code> — a link to the source text for this recording</li>
	<li><code>language</code> — the English display name for the language of the reading (e.g. "English", "French", "Multilingual")</li>
	<li><code>copyright_year</code> — the year of copyright on the specific source text used for this recording</li>
	<li><code>num_sections</code> — the count of separate audio files (often corresponds to chapters)</li>
	<li><code>url_rss</code> — the URL of a feed on the LibriVox web site, where this reading can be accessed as a podcast</li>
	<li><code>url_zip_file</code> — the URL of a .zip file containing the all of the audio files.  Hosted by Archive.org.</li>
	<li><code>url_project</code> — the URL of the working forum thread, if still in progress</li>
	<li><code>url_librivox</code> — the URL of the LibriVox catalog page for this project</li>
	<li><code>url_iarchive*</code> — the URL of the Archive.org page for this project's files.  Included with 'extended=1'</li>
	<li><code>url_other</code> — an object/array of other URLs related to the project, if applicable.  Additional sources or reference materials.</li>
	<li><code>totaltime</code> — formatted total playback time</li>
	<li><code>totaltimesecs</code> — integer total playback time</li>
	<li><code>authors</code> — an object/array with information about each author of the text (pseudo-author "Various" is used for certain projects, such as Collections)</li>
	<li><code>sections*</code> — an object/array with information about each audio file recorded.  Included with 'extended=1'</li>
	<li><code>genres*</code> — an object/array with the names of genres provided for this project.  Included with 'extended=1'</li>
	<li><code>translators*</code> — an object/array with information about each translator of the text (if relevant).  Included with 'extended=1'</li>
	<li><code>coverart_jpg*</code> — the URL of a cover image for this project.  Included with 'coverart=1'</li>
	<li><code>coverart_pdf*</code> — the URL of a printable CD cover insert for this project, with track and runtime information.  Included with 'coverart=1'</li>
	<li><code>coverart_thumbnail*</code> — the URL of a thumbnail version of coverart_jpg.  Included with 'coverart=1'</li>
</ul>


<h2 id="audiotracks">Audio tracks</h2>

<p><code>GET /api/feed/audiotracks</code></p>

<p>Parameters:</p>

<ul>
	<li><code>id</code> — of track itself</li>
	<li><code>project_id</code> — all tracks for project</li>
	<li><code>format</code> — how the server will format results for you (<a href="#return_formats">same as above</a>)</li>
</ul>



<h2 id="authors">Authors</h2>

<p><code>GET /api/feed/authors</code></p>

<p>Parameters:</p>

<ul>
	<li><code>id</code> — of author</li>
	<li><code>last_name</code> — exact match</li>
	<li><code>format</code> — how the server will format results for you (<a href="#return_formats">same as above</a>)</li>
</ul>



<h2 id="dev_notes">Developer notes</h2>

<p>
	Here is a TODO list of what has been requested and/or worked on.  For discussion with other API users, or if you have questions, please
	join us in the <a target="_blank" rel="noopener noreferrer" href="https://forum.librivox.org/viewtopic.php?t=44129">LibriVox API Discussion thread</a> on our forum.  You are welcome
	to discuss, and to make requests, but please be aware that development depends on limited volunteer time, and we also try to avoid breaking
	changes to the existing API.
</p>

<p>	
<ul>
	<li>Dynamic responses - <strike>I'm going to create a paramter to get a standard simple, standard full set of data</strike> ADDED. Use "extended=1"; simple version is default</li>
	<li>Dynamic field selection - <strike>may get added at the end, but hope to all you to specify the exact set of fields or sub-objects (ie, authors, sections) to include in the response</strike> ADDED.
		See "Requesting specific fields" above.</li>
	<li><strike>Separate endpoint for sections (tracks)</strike> ADDED</li>
	<li><strike>Adding info about time & total time ADDED</strike></li>
	<li><strike>Separate endpoint for authors (just to allow for collecting author info - will be fairly simple, not tied to books I don't think)</strike> ADDED</li>
	<li>Response format in csv, OPML & MARC records - originally planned.  We're not sure that useful MARC records can be made with the information in our database.  Thoughts?</li>
	<li><strike>Add cover-art info to the audiobooks API</strike> ADDED</li>
	<li><strike>Add a per-request maxmimum record limit.  This will be a breaking change for some clients, but it has unfortunately
		<a target="_blank" rel="noopener noreferrer" href="https://librivox.org/2026/09/16/librivox-api-update/">become necessary for performance reasons</a>.</strike> ADDED</li>
	<li>Add rate-limiting, particularly on large requests.  As noted in the post linked above, we may add this if necessary.  If we do, clients making frequent requests may receive HTTP status code 429 "Too Many Requests".</li>
	<li>Add author information for individual sections of "Collection" projects.  Perhaps also make that searchable?</li>
</ul>
</p>



</div></article>
<aside class="secondary-content">
<h2>On this page</h2>
<a href="#audiobooks">Audiobooks</a>
<a href="#return_formats">Response formats</a>
<a href="#fields">Available fields</a>
<a href="#audiotracks">Audio tracks</a>
<a href="#authors">Authors</a>
<a href="#dev_notes">Developer notes</a>
<a href="https://librivox.org/api/info" target="_blank" rel="noopener noreferrer">Original API reference ↗</a>
</aside></section>
