/**
 * What the editor inserts when the user picks something in the media modal.
 *
 * Contract carried over from the 1.x Editor.md integration (pinned against
 * it until P4b); the editor must pass these cases.
 */
export const markdownModeCases = [
	{
		name: 'image',
		html: '<img src="https://example.org/a.png" alt="Alt text" class="alignnone size-full wp-image-1" width="10" height="10" />',
		expected: '![Alt text](https://example.org/a.png)',
	},
	{
		name: 'image linked to its file',
		html: '<a href="https://example.org/a-full.png"><img src="https://example.org/a.png" alt="Alt" /></a>',
		expected:
			'[![Alt](https://example.org/a.png)](https://example.org/a-full.png)',
	},
	{
		name: 'gallery shortcode',
		html: '[gallery ids="1,2,3"]',
		expected: '[gallery ids="1,2,3"]',
	},
	{
		name: 'file link',
		html: '<a href="https://example.org/doc.pdf">Doc title</a>',
		expected: '[Doc title](https://example.org/doc.pdf "Doc title")',
	},
];

export const htmlModeCases = [
	{
		name: 'image',
		html: '<img src="https://example.org/a.png" alt="Alt" />',
		expected: '<img src="https://example.org/a.png" alt="Alt" />',
	},
	{
		name: 'file link',
		html: '<a href="https://example.org/doc.pdf">Doc</a>',
		expected: '<a href="https://example.org/doc.pdf">Doc</a>',
	},
];
