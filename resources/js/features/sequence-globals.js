/**
 * The sequence diagram library is a UMD file that reads `Raphael` and `_` as
 * globals. This module, imported before it, provides them. An existing `_`
 * (WordPress's underscore) is kept.
 */
import Raphael from 'raphael';
import underscore from 'underscore';

window.Raphael = Raphael;

if ( ! window._ ) {
	window._ = underscore;
}
