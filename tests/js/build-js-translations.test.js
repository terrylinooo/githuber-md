/**
 * JavaScript translations of the editor (docs/architecture.md 7.8).
 */
import { describe, expect, it } from 'vitest';
import gettextParser from 'gettext-parser';

import { jedData } from '../../bin/build-js-translations.mjs';

const PO = `msgid ""
msgstr ""
"Plural-Forms: nplurals=1; plural=0;\\n"
"PO-Revision-Date: 2026-11-27 10:00+0000\\n"

#: resources/js/editor/toolbar.js:80
msgid "Bold"
msgstr "粗體"

#: src/legacy/Controllers/Setting.php:10
msgid "Settings"
msgstr "設定"

#: src/views/a.php:1 resources/js/editor/index.js:5
msgid "Both"
msgstr "兩者"

#: resources/js/editor/index.js:9
msgid "Untranslated"
msgstr ""

#: resources/js/editor/toolbar.js:90
msgctxt "verb"
msgid "Save"
msgstr "儲存"

#: resources/js/editor/index.js:12
msgid "%d file"
msgid_plural "%d files"
msgstr[0] "%d 個檔案"
`;

describe( 'jedData', () => {
	const data = jedData( gettextParser.po.parse( PO ), 'zh_TW' );
	const messages = data.locale_data.messages;

	it( 'has the Jed header WordPress expects', () => {
		expect( data.domain ).toBe( 'messages' );
		expect( data[ 'translation-revision-date' ] ).toBe(
			'2026-11-27 10:00+0000'
		);
		expect( messages[ '' ] ).toEqual( {
			domain: 'messages',
			lang: 'zh_TW',
			'plural-forms': 'nplurals=1; plural=0;',
		} );
	} );

	it( 'keeps only translated entries used under resources/js/', () => {
		expect( Object.keys( messages ).sort() ).toEqual(
			[ '', '%d file', 'Bold', 'Both', 'verb\u0004Save' ].sort()
		);
		expect( messages.Bold ).toEqual( [ '粗體' ] );
		expect( messages[ 'verb\u0004Save' ] ).toEqual( [ '儲存' ] );
		expect( messages[ '%d file' ] ).toEqual( [ '%d 個檔案' ] );
	} );
} );
