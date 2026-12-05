=== Meiku Charts – AI Charts, Graphs & Data Tables ===
Contributors: meikuio
Tags: charts, graphs, tables, ai, data visualization
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.9.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Paste cells or CSV, ask AI, or move existing tables. Publish interactive charts and searchable tables in WordPress.

== Description ==

Paste cells or a CSV, ask AI for a chart in 30 seconds, or move tables you already have. Publish animated charts and searchable tables with Meiku Charts.

Paste code from https://meikucharts.com/chart-maker, drop an HTML, TXT or JSON file, or try an example. Files stay in your browser.
On a published post, choose Edit chart, make your changes, then Send to WordPress. Preview the update and use Undo if needed. All charts and the block editor also open the maker.

Watch the walkthrough:

https://www.youtube.com/watch?v=MXjZvQl3o9Y

= Pick the chart that answers your question =

Choose from 30 chart types and a live table:

Bar, column, lollipop, dumbbell, range, line, area, slope, bump, streamgraph, donut (pie), stacked bar, waffle, treemap, sunburst, dot plot, ridgeline, box plot, scatter, X-Y, waterfall, bullet, big number, heatmap, status matrix, Sankey, gauge, radar, timeline, and maps of the US, the world, Europe, every continent, and regions like the Middle East and the Caribbean.

Tell a story as readers scroll: the chart stays beside your paragraphs and changes step by step.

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
Chart data stays in post content. Migration stores local markers and Undo revision references.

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

Meiku Chart blocks show a static table if the chart script cannot load.

= Can I transform any Custom HTML block? =

Only blocks containing Meiku Charts embeds and their service script, with no
other content. The plugin leaves mixed HTML blocks intact.

= Does it work with caching plugins? =

Charts work on cached pages. If your optimizer delays scripts until a click, exclude https://meikucharts.com/v1/live-chart.js.

= How many charts can I put on a page? =

Each chart’s stored JSON can be up to 512 KB. More visible charts use more memory.

= Can I choose my own colors? =

Set a theme in the maker or JSON, with light, dark, or auto appearance.
Table brand colors and row comparisons need Pro; check the service’s plan details.

= How do I update a chart? =

For live embeds, open the chart in your Meiku Charts library. Changes appear in every linked post. For other charts, open the maker and choose Send to WordPress. From the article, confirm Update post. From the block editor, review the preview and choose Apply, then save the post. You can also paste a new embed with Replace.

= Can I use spreadsheet data without embed code? =

Yes. In the Meiku Chart block, choose Paste from a spreadsheet. Paste cells or upload a CSV and review the preview before inserting it.

= Can I move tables from my existing posts? =

Use Bring your tables to find supported tables. Copy makes drafts. Replace updates the selected posts and lets you undo the changes.

= What stays on my site if I deactivate the plugin? =

Blocks saved with the current version show a static table. Shortcodes appear as text. Open and save older chart posts once while the plugin is active to keep a table in their content.

= Which languages does the plugin use? =

The interface ships in English, German, Spanish, and Russian. WordPress.org language packs can supply newer translations.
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
* Live embeds fetch the latest version from https://lic.meikucharts.com/h/_t/<id>.
  To list where a chart appears, the browser may send its ID and the public page URL
  (without query or fragment) to https://meikucharts.com/api/library/seen once per day per page and chart.
  For stale Google Sheets data it may also send the ID to https://meikucharts.com/api/library/refresh.
  These requests omit cookies and the referrer. Local storage limits repeat reports.
* No external fonts or outbound PHP requests.

Service terms: https://meikucharts.com/terms
Privacy policy: https://meikucharts.com/privacy

The plugin bundles Inter Variable for its own admin controls under the SIL Open Font License 1.1. License: https://rsms.me/inter/#license (the full text is in fonts/OFL.txt).

== Screenshots ==

1. Sort, filter, search, and read the notes in a live table.
2. Review the tables found on your site after activation.
3. Check column types and preview the live table before inserting it.
4. Review tables and preview changes before moving them.
5. Preview the replacement, then undo it from the same wizard.
6. Paste your data and give readers a chart that moves.
7. Preview your chart while you write in WordPress.
8. Edit a chart on your post, then send it back to WordPress.
9. Read a table as compact cards on a phone.
10. Let your chart follow the page into dark mode.
11. Find charts and tables on the left, then preview the one you choose and open its post or Maker.
12. Follow money and other flows with a Sankey diagram.
13. Connections brings together AI setup, Google Sheets guidance and a sample credit preview.
14. Paste, drop a file, or choose one of three examples.
15. Turn one AI answer into two chart blocks.
16. Convert a Custom HTML embed into a Meiku Chart block.

== Changelog ==

= 1.9.0 =
* Timeline, world, Europe, continent and regional maps open in their own makers. Scroll stories work in posts. Three new examples.

= 1.8.2 =
* Gauge, radar and US map charts open in their own makers.

= 1.8.1 =
* Keep a static table with saved chart blocks, stabilize loading, ship German, Spanish, and Russian, and harden migration titles.

= 1.8.0 =
* Find your tables right after activation, and move tables from more table plugins.

= 1.7.0 =
* Split large tables and preserve merged values, formulas and image labels.

= 1.6.0 =
* Preview, copy and replace existing tables. Undo changes in individual posts or a batch.

= 1.5.0 =
* Live embeds stay connected when pasted or converted. Open their source from a post, the block, or All charts.

= 1.4.1 =
* Discover Send to WordPress in Connections, Help, and All charts.
* Open large specs without putting the data in the URL.

= 1.4.0 =
* Edit chart on your post opens it on Meiku Charts; Send to WordPress updates the post, with Undo.
* Faster All charts on large sites.

= 1.3.0 =
* Paste spreadsheet cells, import CSV, update data, and reuse charts from your library.
