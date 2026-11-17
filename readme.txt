=== Meiku Charts – Animated Charts & Live Tables ===
Contributors: meikuio
Tags: charts, graphs, tables, data visualization, block
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ask ChatGPT or Claude for a chart, paste the answer, and publish animated charts or live tables in WordPress.

== Description ==

Meiku Charts puts animated charts and live tables into your posts without drawing a thing. Ask ChatGPT or Claude to chart your numbers, then paste the answer into a Meiku Chart block. You see the finished chart in the editor right away.

Readers hover a bar to see its value, sort a table by any column, search it, or press "Chart this column" to turn the numbers into a picture.

No AI assistant? Paste embed code from https://meikucharts.com/chart-maker, drop an HTML, TXT or JSON file onto the block, or start from a ready example. Files never leave your browser.

Watch the 70-second walkthrough:

https://www.youtube.com/watch?v=MXjZvQl3o9Y

= Pick the chart that answers your question =

There are 26 chart types and a live table, grouped by question:

* Compare amounts with bars, columns, lollipops, dumbbells, or ranges.
* Follow change with lines, areas, slopes, bump charts, or streamgraphs.
* Show shares with donuts, stacked charts, waffles, treemaps, or sunbursts.
* Find patterns with dot plots, ridgelines, box plots, scatter plots, or X-Y charts.
* Check results with waterfalls, bullets, or big numbers.
* Keep a grid with heatmaps, status matrices, or live tables.
* Follow flows with Sankey diagrams.

See every type with real data: https://meikucharts.com/examples.

= Tables people actually use =

Readers sort, filter, search, and turn pages. Numbers get a quiet bar behind them, so the biggest value stands out. On phones it scrolls with the first column pinned.

= Works with your AI assistant =

The quickest way is chat and paste:

1. Find "Meiku Charts" in ChatGPT's apps or Claude's connectors and press Connect.
2. Ask for a chart or live table from your data, with the embed code.
3. Paste the answer into a Meiku Chart block. Several charts become several blocks.

Your assistant can also add charts to WordPress itself:

1. Use WordPress 6.9+ with this plugin and the official MCP Adapter active, or WordPress.com's official connector where available.
2. Connect your assistant to WordPress with an account that can edit the post.
3. Ask it to add charts to a post and say where. Review before publishing.

Other MCP clients can use https://meikucharts.com/mcp. Meiku Charts → Settings has prompts to copy and shows whether your site is ready. AI access depends on your provider. Adapter setup: https://developer.wordpress.org/news/2026/02/from-abilities-to-ai-agents-introducing-the-wordpress-mcp-adapter/

Charts, tables, and AI together (88 seconds):

https://www.youtube.com/watch?v=BoUMw6UJnoU

= All charts in one place =

Meiku Charts → All charts lists every chart and table on your site, with a live preview and the posts where it appears. Search, filter, and jump to the block to edit it.

= Fits the way WordPress works =

Charts follow your theme's light or dark mode. Charts and tables work with a keyboard and screen readers, and respect reduced motion.

The script loads only on pages with charts, in the block editor, and in the chart library. Chart data stays in your post content. The plugin stores no settings or metadata.

= Free and Pro =

Free charts carry a small Meiku Charts credit. Pro removes it across your whole site automatically, with no license field in WordPress. See https://meikucharts.com/pricing.

== Installation ==

1. Install and activate Meiku Charts.
2. Add a Meiku Chart block to a post or page.
3. Paste embed code, an AI answer, or chart JSON, then press Add chart. Or press Try an example.

== Frequently Asked Questions ==

= Do I need to install anything for ChatGPT or Claude? =

For chat and paste, connect Meiku Charts in your AI app. Your WordPress site
only needs this plugin, with no MCP Adapter or Abilities API for pasting.

= Can my AI assistant add charts straight into my posts? =

Yes, with an authenticated WordPress connection and permission to edit the post.
The official MCP Adapter exposes chart-block to prepare markup and add-chart to
insert charts at the start, end, or after matching paragraph text. Repeating an
insertion adds the charts again. Review before publishing.

= Which WordPress version do the AI abilities need? =

WordPress 6.9+ includes the Abilities API. On 6.5–6.8, this plugin skips ability
registration; blocks, pasting, and shortcodes still work. The official MCP Adapter
is separate; this plugin does not install or activate it.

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

Select the block, press Replace, and paste the new code or JSON. Cancel restores
the current chart. Changes in the maker do not update an embed you already copied.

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

Meiku Charts is provided by Hirsch Atelier Online Seller. The browser loads
its rendering service on pages with charts, in the block editor, and in the
chart library when it has results.

* The browser loads https://meikucharts.com/v1/live-chart.js and additional /v1/
  modules as needed: interaction, live tables, table tools, comparison, stories,
  video export, chart families, language packs, and license checks.
* On public domains, the script can request https://lic.meikucharts.com/h/<host>
  for the page hostname and up to four parent domains, to check a site-wide pass.
* With a license attribute and no applicable site pass, it may request
  https://meikucharts.com/v1/license?k=<public-site-key>&h=<host>.
* License requests omit cookies and the referrer. Service requests expose the
  visitor's IP address and browser request headers as ordinary web requests do.
  The script and module requests follow the page's browser referrer policy.
* localStorage can hold a signed site pass or a no-pass marker (one hour) under
  mk:s:<host>, and a signed key verdict under mk:v:<key>:<host>. Valid verdicts
  are refreshed after a day and expire as specified by the service.
* Chart JSON and table data are not uploaded by the rendering script. The script
  loads no external fonts. The plugin makes no outbound PHP requests.

Service terms: https://meikucharts.com/terms
Privacy policy: https://meikucharts.com/privacy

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
14. Find three setup steps, plan details, and service disclosures in Settings.
15. All charts shows live previews and where each chart or table is used.
16. On a phone, each chart has a card with its preview, locations, and edit actions.

== Changelog ==

= 1.0.0 =

* Initial release: paste block, live preview, HTML transformation, and shortcode.
* Preserve fallback tables and chart data for roles without unfiltered HTML.
