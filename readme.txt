=== Meiku Charts – AI Charts, Graphs & Data Tables ===
Contributors: meikuio
Tags: charts, graphs, tables, ai, data visualization
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bar, line and pie charts, graphs and live data tables. Ask ChatGPT or Claude for a chart, paste the answer; readers sort and filter it.

== Description ==

Meiku Charts (MeikuCharts) makes animated charts, graphs and live tables. Ask ChatGPT or Claude to chart your data, then paste the answer into a Meiku Chart block.

Readers hover to see values, sort and search tables, or press "Chart this column".

Paste code from https://meikucharts.com/chart-maker, drop an HTML, TXT or JSON file, or try an example. Files stay in your browser.
On a published post, choose Edit chart, make your changes, then Send to WordPress. Preview the update and use Undo if needed. All charts and the block editor also open the maker.

Watch the walkthrough:

https://www.youtube.com/watch?v=MXjZvQl3o9Y

= Pick the chart that answers your question =

Choose from 26 chart types and a live table:

* Compare with bar charts, column charts, lollipops, dumbbells, or range charts.
* Follow change with line graphs, area charts, slope charts, bump charts, or streamgraphs.
* Show shares with donut (pie) charts, stacked bars, waffle charts, treemaps, or sunbursts.
* Find patterns with dot plots, ridgelines, box plots, scatter plots, or X-Y graphs.
* Check results with waterfall charts, bullet charts, or big numbers.
* Use grids with heatmaps, status matrices, or live data tables.
* Follow flows with Sankey diagrams.

Browse examples: https://meikucharts.com/examples.

= Tables people actually use =

Readers sort, filter, search, and turn pages. Bars highlight larger numbers. On phones, the first column stays pinned.

= Works with your AI assistant =

The quickest way is chat and paste:

1. Find "Meiku Charts" in ChatGPT's apps or Claude's connectors and press Connect.
2. Ask for a chart or live table from your data, with the embed code.
3. Paste the answer into a Meiku Chart block. Several charts become several blocks.

Your assistant can also add charts to WordPress itself:

1. Use WordPress 6.9+ with this plugin and the official MCP Adapter active, or WordPress.com's official connector where available.
2. Connect your assistant to WordPress with an account that can edit the post.
3. Ask it to add charts to a post and say where. Review before publishing.

For other AI apps use https://meikucharts.com/mcp. Find setup status and sample prompts under Connections. Adapter guide: https://learn.wordpress.org/lesson/the-mcp-adapter/

= Read and update charts with AI =

Read and update charts in blocks, shortcodes, or pasted HTML.
The MCP Adapter lists charts, reads their data, and replaces one chart with your editing permissions.
Updates check the post version. Repeating an update adds no copies.
Edit shared synced patterns in WordPress.

Charts, tables and AI in 88 seconds:

https://www.youtube.com/watch?v=BoUMw6UJnoU

= All charts in one place =

Meiku Charts → All charts has live previews, search, filters, and links to edit each placement.

= Fits the way WordPress works =

Charts follow your theme's light or dark mode. Charts and tables work with a keyboard and screen readers, and respect reduced motion.

The script loads on pages with charts, in the block editor and chart library.
Chart data stays in post content. The plugin stores no settings or metadata.

= Free and Pro =

Free charts carry a small Meiku Charts credit. Pro removes it across your whole site automatically, with no license field in WordPress. See https://meikucharts.com/pricing.

== Installation ==

1. Install and activate Meiku Charts.
2. Add a Meiku Chart block to a post or page.
3. Paste embed code, an AI answer, or chart JSON, then press Add chart. Or press Try an example.

== Frequently Asked Questions ==

= Is MeikuCharts the same plugin? =

Yes. Meiku Charts is sometimes written as one word, MeikuCharts, after its site meikucharts.com.

= Do I need to install anything for ChatGPT or Claude? =

For chat and paste, connect Meiku Charts in your AI app. Your WordPress site
only needs this plugin, with no MCP Adapter or Abilities API for pasting.

= Can my AI assistant add charts straight into my posts? =

Yes, with an authenticated WordPress connection and permission to edit the post.
The MCP Adapter offers chart-block for markup and add-chart for insertion at the
start, end, or after a paragraph. Repeating insertion adds copies. Review before publishing.

Use list-charts to find placements, get-chart to read one, and replace-chart to
update it. Reads mark large data previews as samples.

= Which WordPress version do the AI abilities need? =

WordPress 6.9+ includes the Abilities API. On 6.5–6.8, blocks, pasting, and
shortcodes work. Install and activate the MCP Adapter separately for AI actions.

= How do I find all my charts? =

Open Meiku Charts → All charts. The list includes synced patterns and uses your
existing WordPress editing permissions.

= Can I use the classic editor or a page builder? =

Use [meiku_chart]…[/meiku_chart] in the classic editor or a shortcode widget.
Paste HTML in text mode or use JSON if your role strips script tags.

= Do I need an account? =

Free makers and embeds need no account. Pro needs an active plan with your site
added. AI providers have their own account requirements.

= Where does my chart data go? =

Chart JSON stays in post content and renders in visitors’ browsers.
See External services for the script and license requests.

= What happens without JavaScript? =

Maker embed code includes a fallback table for readers without JavaScript.
The plugin preserves that table. Pasting raw JSON adds no fallback table.

= Can I transform any Custom HTML block? =

Only blocks containing Meiku Charts embeds and their service script, with no
other content. The plugin leaves mixed HTML blocks intact.

= Does it work with caching plugins? =

Charts work on cached pages. The plugin supplies WP Rocket’s script-delay
exclusion. For other optimizers, exclude https://meikucharts.com/v1/live-chart.js
from delays until a click.

= How many charts can I put on a page? =

Each chart’s stored JSON can be up to 512 KB. More visible charts use more memory.

= Can I choose my own colors? =

Set a theme in the maker or JSON, with light, dark, or auto appearance.
Table brand colors and row comparisons need Pro; check the service’s plan details.

= How do I update a chart? =

Open the maker from the chart and choose Send to WordPress. From the article, confirm Update post. From the block editor, review the preview and choose Apply, then save the post. You can also paste a new embed with Replace.

= What happens if I deactivate the plugin? =

Chart blocks stop displaying, but their JSON stays in post content.
Shortcodes can appear as text. Reactivate the plugin to display those charts again.

= Which languages does the plugin use? =

The interface ships in English and can use WordPress.org language packs.
Chart titles, labels, and source text stay as written.

= Does it work on multisite? =

Activate per site or across your network. Pro domain coverage follows your plan.

= Does the plugin run its own chart service? =

The external Meiku Charts service renders interactive charts in the browser.
See External services for the requests it makes.

= How can I get help? =

Read https://meikucharts.com/docs or email support@meikucharts.com with your
WordPress version and a sample embed with public data.

== External services ==

Hirsch Atelier Online Seller provides Meiku Charts. The browser loads its service
on pages with charts, in the block editor, and in library results.

* It loads https://meikucharts.com/v1/live-chart.js and /v1/ modules for interaction,
  tables, comparison, stories, export, chart families, languages, and licensing.
* On public domains, https://lic.meikucharts.com/h/<host> checks a site pass for
  the hostname and up to four parent domains.
* With a license attribute and no applicable site pass, it may request
  https://meikucharts.com/v1/license?k=<public-site-key>&h=<host>.
* License requests omit cookies and the referrer. Requests expose IP addresses
  and browser headers. Scripts and modules follow the page's referrer policy.
* localStorage can hold a signed site pass or a no-pass marker (one hour) under
  mk:s:<host>, and a signed key verdict under mk:v:<key>:<host>. Valid verdicts
  are refreshed after a day and expire as specified by the service.
* Chart data stays in the browser. No external fonts or outbound PHP requests.

Service terms: https://meikucharts.com/terms
Privacy policy: https://meikucharts.com/privacy

The plugin bundles Inter Variable for its own admin controls under the SIL Open Font License 1.1. License: https://rsms.me/inter/#license (the full text is in fonts/OFL.txt).

== Screenshots ==

1. Paste your data and give readers a chart that moves.
2. Choose a shape for flows, structure, or change over time.
3. Keep every value while you change the view.
4. Follow money and other flows with a Sankey diagram.
5. Sort, filter, search, and read the notes in a live table.
6. Start with examples for 26 chart types and a live table.
7. Paste, drop a file, or choose one of three examples.
8. Preview your chart while you write in WordPress.
9. Filter a published table with status chips and search.
10. Turn one AI answer into two chart blocks.
11. Let your chart follow the page into dark mode.
12. Read a table as compact cards on a phone.
13. Convert a Custom HTML embed into a Meiku Chart block.
14. Connections brings together AI setup, Google Sheets guidance and a sample credit preview.
15. Find charts and tables on the left, then preview the one you choose and open its post or Maker.
16. On a phone, open a chart or table for a full preview and return to the same list.
17. Check column types and preview the live table before inserting it.
18. Edit a chart on your post, then send it back to WordPress.

== Changelog ==

= 1.4.1 =
* Discover Send to WordPress in Connections, Help, and All charts.
* Open large specs without putting the data in the URL.

= 1.4.0 =
* Edit chart on your post opens it on Meiku Charts; Send to WordPress updates the post, with Undo.
* Faster All charts on large sites.

= 1.3.0 =
* Paste spreadsheet cells or drop a CSV file into the block. Check column types and fix rows before inserting a live table.
* Update data in a table or a column-based chart while keeping its styling and site key.
* Copy an existing chart or table from the library, or insert its shared WordPress pattern.
* Preview vertical column lines in the table block sidebar when the Meiku Charts renderer supports them.
* Find charts faster in All charts: newest first, search as you type, and a quicker library on large sites.

= 1.2.0 =
* Browse charts and tables beside a live preview in the redesigned library.
* Check AI setup, explore Google Sheets options, and preview credits on Connections.
* Preview a replacement before it changes your block, or open the original in its Maker.
* Copy embed code with its site key and fallback table when present.

= 1.1.2 =
* Open a chart or table in its Meiku Charts maker from the block sidebar, or connect Claude or ChatGPT to edit it.

= 1.1.1 =
* Charts pasted as HTML now preview and work with AI. Convert one to a block and Undo.

= 1.1.0 =

* Ask your connected assistant to find charts in a post, read their data, and update one in place.
* Follow two setup paths with result previews, clearer connection status, and prompts to copy.
* Find AI setup help in the empty chart block and its sidebar.

= 1.0.0 =

* Initial release: paste block, live preview, HTML transformation, and shortcode.
* Preserve fallback tables and chart data for roles without unfiltered HTML.
