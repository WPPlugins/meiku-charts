/** Prepared site example data and engine-generated HTML snapshots. No rendering code. */
window.meikuChartsExamples = [
	{ id: 'column', attributes: {
		spec: '\n    {\n      "type": "column",\n      "theme": "editorial",\n      "title": "Signups by channel",\n      "source": "Product analytics, last week",\n      "options": {\n        "variant": "auto"\n      },\n      "data": {\n        "labels"' +
			': [\n          "Search",\n          "Social",\n          "Email",\n          "Direct",\n          "Referral"\n        ],\n        "series": [\n          {\n            "name": "Signups",\n            "values": [\n              132,\n         ' +
			'     87,\n              64,\n              51,\n              33\n            ]\n          }\n        ]\n      }\n    }\n  ',
		fallback: '<table style="min-width:640px">\n<caption>Signups by channel — Product analytics, last week</caption>\n<thead><tr><th scope="col">Item</th><th scope="col">Signups</th></tr></thead>\n<tbody><tr><th scope="row">Search</th><td>132</td><' +
			'/tr>\n<tr><th scope="row">Social</th><td>87</td></tr>\n<tr><th scope="row">Email</th><td>64</td></tr>\n<tr><th scope="row">Direct</th><td>51</td></tr>\n<tr><th scope="row">Referral</th><td>33</td></tr></tbody>\n</table>',
		license: '',
	} },
	{ id: 'table', attributes: {
		spec: '\n    {\n      "type": "table",\n      "theme": "editorial",\n      "title": "Forum engines: what you are buying",\n      "source": "Article check, 24 August 2026 — monthly fees are known for three engines only",\n      "options": {\n   ' +
			'     "variant": "auto",\n        "sort": {\n          "column": 0,\n          "dir": "asc"\n        },\n        "sticky": true,\n        "search": true\n      },\n      "data": {\n        "labels": [\n          "Discourse",\n          "Flaru' +
			'm",\n          "Vanilla",\n          "vBulletin",\n          "phpBB",\n          "MyBB",\n          "NodeBB",\n          "XenForo",\n          "Invision"\n        ],\n        "series": [],\n        "columns": [\n          {\n            "name' +
			'": "Product",\n            "kind": "text"\n          },\n          {\n            "name": "Licence",\n            "kind": "text"\n          },\n          {\n            "name": "Licence cost",\n            "kind": "status"\n          },\n   ' +
			'       {\n            "name": "Monthly, this profile",\n            "kind": "number",\n            "format": "currency:USD"\n          },\n          {\n            "name": "What still lands on the team",\n            "kind": "note"\n     ' +
			'     }\n        ],\n        "rows": [\n          [\n            {\n              "kind": "text",\n              "text": "Discourse"\n            },\n            {\n              "kind": "text",\n              "text": "GPL 2.0 or later"\n    ' +
			'        },\n            {\n              "kind": "status",\n              "status": "yes",\n              "label": "None"\n            },\n            {\n              "kind": "number",\n              "value": 100\n            },\n         ' +
			'   {\n              "kind": "note",\n              "text": "Server and an SMTP mail service",\n              "noteKind": "note"\n            }\n          ],\n          [\n            {\n              "kind": "text",\n              "text": ' +
			'"Flarum"\n            },\n            {\n              "kind": "text",\n              "text": "MIT"\n            },\n            {\n              "kind": "status",\n              "status": "yes",\n              "label": "None"\n            ' +
			'},\n            {\n              "kind": "empty"\n            },\n            {\n              "kind": "note",\n              "text": "Server, updates, moderation",\n              "noteKind": "note"\n            }\n          ],\n          [' +
			'\n            {\n              "kind": "text",\n              "text": "Vanilla"\n            },\n            {\n              "kind": "text",\n              "text": "gpl-2.0-only"\n            },\n            {\n              "kind": "statu' +
			's",\n              "status": "yes",\n              "label": "None",\n              "note": "The owner announced updates to the open-source version would stop from 1 January 2025"\n            },\n            {\n              "kind": "em' +
			'pty"\n            },\n            {\n              "kind": "note",\n              "text": "Updates stop from 1 January 2025",\n              "noteKind": "warn"\n            }\n          ],\n          [\n            {\n              "kind": ' +
			'"text",\n              "text": "vBulletin"\n            },\n            {\n              "kind": "text",\n              "text": "Commercial"\n            },\n            {\n              "kind": "status",\n              "status": "no",\n   ' +
			'           "label": "Paid"\n            },\n            {\n              "kind": "number",\n              "value": 399\n            },\n            {\n              "kind": "note",\n              "text": "Server, updates, moderation",\n   ' +
			'           "noteKind": "note"\n            }\n          ],\n          [\n            {\n              "kind": "text",\n              "text": "phpBB"\n            },\n            {\n              "kind": "text",\n              "text": "GPL 2' +
			'.0"\n            },\n            {\n              "kind": "status",\n              "status": "yes",\n              "label": "None"\n            },\n            {\n              "kind": "empty"\n            },\n            {\n              "k' +
			'ind": "note",\n              "text": "Server, updates, moderation",\n              "noteKind": "note"\n            }\n          ],\n          [\n            {\n              "kind": "text",\n              "text": "MyBB"\n            },\n   ' +
			'         {\n              "kind": "text",\n              "text": "LGPL 3.0"\n            },\n            {\n              "kind": "status",\n              "status": "yes",\n              "label": "None"\n            },\n            {\n     ' +
			'         "kind": "empty"\n            },\n            {\n              "kind": "note",\n              "text": "Server, updates, moderation",\n              "noteKind": "note"\n            }\n          ],\n          [\n            {\n       ' +
			'       "kind": "text",\n              "text": "NodeBB"\n            },\n            {\n              "kind": "text",\n              "text": "GPL 3.0"\n            },\n            {\n              "kind": "status",\n              "status": ' +
			'"yes",\n              "label": "None"\n            },\n            {\n              "kind": "empty"\n            },\n            {\n              "kind": "note",\n              "text": "Server, updates, moderation",\n              "noteKin' +
			'd": "note"\n            }\n          ],\n          [\n            {\n              "kind": "text",\n              "text": "XenForo"\n            },\n            {\n              "kind": "text",\n              "text": "Commercial"\n          ' +
			'  },\n            {\n              "kind": "status",\n              "status": "no",\n              "label": "Paid"\n            },\n            {\n              "kind": "number",\n              "value": 199\n            },\n            {\n  ' +
			'            "kind": "note",\n              "text": "Server, updates, moderation",\n              "noteKind": "note"\n            }\n          ],\n          [\n            {\n              "kind": "text",\n              "text": "Invision"\n' +
			'            },\n            {\n              "kind": "text",\n              "text": "Commercial"\n            },\n            {\n              "kind": "status",\n              "status": "no",\n              "label": "Paid"\n            },\n' +
			'            {\n              "kind": "number",\n              "value": 299\n            },\n            {\n              "kind": "note",\n              "text": "Server, updates, moderation",\n              "noteKind": "note"\n            ' +
			'}\n          ]\n        ]\n      }\n    }\n  ',
		fallback: '<table style="min-width:640px">\n<caption>Forum engines: what you are buying — Article check, 24 August 2026 — monthly fees are known for three engines only</caption>\n<thead><tr><th scope="col">Product</th><th scope="col">Licence</' +
			'th><th scope="col">Licence cost</th><th scope="col">Monthly, this profile</th><th scope="col">What still lands on the team</th></tr></thead>\n<tbody><tr><th scope="row">Discourse</th><td>GPL 2.0 or later</td><td>None</td><td>$100</' +
			'td><td>Server and an SMTP mail service</td></tr>\n<tr><th scope="row">Flarum</th><td>MIT</td><td>None</td><td>No data</td><td>Server, updates, moderation</td></tr>\n<tr><th scope="row">Vanilla</th><td>gpl-2.0-only</td><td>None — The' +
			' owner announced updates to the open-source version would stop from 1 January 2025</td><td>No data</td><td>Updates stop from 1 January 2025 (warning)</td></tr>\n<tr><th scope="row">vBulletin</th><td>Commercial</td><td>Paid</td><td>' +
			'$399</td><td>Server, updates, moderation</td></tr>\n<tr><th scope="row">phpBB</th><td>GPL 2.0</td><td>None</td><td>No data</td><td>Server, updates, moderation</td></tr>\n<tr><th scope="row">MyBB</th><td>LGPL 3.0</td><td>None</td><td' +
			'>No data</td><td>Server, updates, moderation</td></tr>\n<tr><th scope="row">NodeBB</th><td>GPL 3.0</td><td>None</td><td>No data</td><td>Server, updates, moderation</td></tr>\n<tr><th scope="row">XenForo</th><td>Commercial</td><td>Pa' +
			'id</td><td>$199</td><td>Server, updates, moderation</td></tr>\n<tr><th scope="row">Invision</th><td>Commercial</td><td>Paid</td><td>$299</td><td>Server, updates, moderation</td></tr></tbody>\n</table>',
		license: '',
	} },
	{ id: 'line', attributes: {
		spec: '\n    {\n      "type": "line",\n      "theme": "editorial",\n      "title": "Weekly orders, year over year",\n      "source": "Order system",\n      "options": {\n        "variant": "auto"\n      },\n      "data": {\n        "labels": [\n   ' +
			'       "W1",\n          "W2",\n          "W3",\n          "W4",\n          "W5",\n          "W6",\n          "W7",\n          "W8"\n        ],\n        "series": [\n          {\n            "name": "This year",\n            "values": [\n      ' +
			'        310,\n              340,\n              335,\n              360,\n              392,\n              405,\n              430,\n              452\n            ]\n          },\n          {\n            "name": "Last year",\n            "' +
			'values": [\n              280,\n              275,\n              300,\n              310,\n              305,\n              330,\n              341,\n              350\n            ]\n          }\n        ]\n      }\n    }\n  ',
		fallback: '<table style="min-width:640px">\n<caption>Weekly orders, year over year — Order system</caption>\n<thead><tr><th scope="col">Item</th><th scope="col">This year</th><th scope="col">Last year</th></tr></thead>\n<tbody><tr><th scope="ro' +
			'w">W1</th><td>310</td><td>280</td></tr>\n<tr><th scope="row">W2</th><td>340</td><td>275</td></tr>\n<tr><th scope="row">W3</th><td>335</td><td>300</td></tr>\n<tr><th scope="row">W4</th><td>360</td><td>310</td></tr>\n<tr><th scope="row"' +
			'>W5</th><td>392</td><td>305</td></tr>\n<tr><th scope="row">W6</th><td>405</td><td>330</td></tr>\n<tr><th scope="row">W7</th><td>430</td><td>341</td></tr>\n<tr><th scope="row">W8</th><td>452</td><td>350</td></tr></tbody>\n</table>',
		license: '',
	} },
	...[
		{
			type: 'gauge',
			title: 'Spring fundraiser',
			data: { labels: [ 'Donations' ], series: [ { name: 'Raised', values: [ 72400 ] }, { name: 'Goal', values: [ 85000 ] } ] },
			options: { scale: { min: 0, max: 100000 }, format: 'currency:USD' },
		},
		{
			type: 'radar',
			title: 'Compact SUVs compared',
			data: {
				labels: [ 'Comfort', 'Safety', 'Efficiency', 'Cargo', 'Value' ],
				series: [ { name: 'Model A', values: [ 8, 9, 7, 6, 8 ] }, { name: 'Model B', values: [ 7, 8, 9, 8, 6 ] } ],
			},
			options: { scale: { min: 0, max: 10 } },
		},
		{
			type: 'map',
			title: 'Orders by US state',
			data: {
				labels: [ 'CA', 'CO', 'FL', 'IL', 'NY', 'TX', 'WA' ],
				series: [ { name: 'Orders', values: [ 120, 42, 66, 54, 91, 102, 50 ] } ],
			},
		},
		{
			id: 'world-map',
			type: 'map',
			title: 'Online orders by country',
			source: 'Sample data',
			data: {
				labels: [ 'USA', 'CAN', 'MEX', 'BRA', 'GBR', 'DEU', 'FRA', 'ESP', 'IND', 'JPN', 'AUS', 'ZAF' ],
				series: [ { name: 'Orders', values: [ 940, 310, 180, 260, 420, 390, 300, 210, 280, 230, 160, 90 ] } ],
			},
			options: { region: 'world' },
		},
		{
			type: 'timeline',
			title: 'Product launch roadmap',
			source: 'Sample plan',
			data: {
				events: [
					{ date: '2027-01-11', label: 'Private beta' },
					{ date: '2027-02', end: '2027-03', label: 'Customer interviews' },
					{ date: '2027-04-06', label: 'Public launch' },
					{ date: '2027-06', label: 'Team plan' },
					{ date: '2027-09-14', label: 'Mobile app' },
				],
			},
		},
		{
			type: 'story',
			theme: 'editorial',
			variant: 'auto',
			scroll: true,
			title: 'Monthly signups',
			source: 'Sample data',
			data: { labels: [ 'Jan', 'Feb', 'Mar', 'Apr', 'May' ], series: [ { name: 'Signups', values: [ 120, 180, 260, 310, 410 ] } ] },
			steps: [
				{ view: 'column', tone: 'accent', kicker: 'Overview', say: 'Signups more than *tripled* in five months.',
					more: 'This is a scroll story. As readers move down the post, the chart stays in view and follows each paragraph.' },
				{ view: 'column', tone: 'accent', focus: [ 0 ], kicker: 'The start', say: 'January opened at *120* signups.',
					number: { value: 120, unit: 'signups', caption: 'in January, the first month' } },
				{ view: 'column', tone: 'accent', focus: [ 0, 2 ], kicker: 'The middle', say: 'By March the number had *doubled*.',
					number: { value: 2.2, suffix: '×', decimals: 1, caption: '260 in March against 120 in January' } },
				{ view: 'column', tone: 'good', focus: [ 3, 4 ], kicker: 'The jump', say: 'May added *100*, the biggest month.',
					number: { value: 100, prefix: '+', unit: 'signups', caption: '310 in April to 410 in May' } },
				{ view: 'line', tone: 'good', kicker: 'The change', say: 'From January to May: *+242%*.',
					number: { value: 242, prefix: '+', suffix: '%', caption: '120 to 410 signups a month' },
					more: 'Make your own in the story maker on meikucharts.com: choose By scrolling, then paste the code into a Meiku Chart block.' },
			],
		},
	].map( ( { id, ...spec } ) => ( { id: id || spec.type, attributes: { spec: JSON.stringify( spec ) } } ) ),
];
