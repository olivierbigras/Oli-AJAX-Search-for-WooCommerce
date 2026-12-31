/**
 * Loads the real frontend highlight() and checks entity-safe markup.
 */

var fs = require('fs');
var path = require('path');
var src = fs.readFileSync(path.join(__dirname, '../../assets/js/frontend.js'), 'utf8');

function extract(name) {
	var start = src.indexOf('function ' + name + '(');
	if (start === -1) {
		throw new Error('missing ' + name);
	}
	var i = src.indexOf('{', start);
	var depth = 0;
	for (; i < src.length; i++) {
		if (src[i] === '{') {
			depth++;
		} else if (src[i] === '}') {
			depth--;
			if (depth === 0) {
				return src.slice(start, i + 1);
			}
		}
	}
	throw new Error('unclosed ' + name);
}

eval(extract('escapeHtml'));
eval(extract('highlight'));

function fail(message) {
	console.log('FAIL ' + message);
	process.exit(1);
}

var decoded = '<img src=x onerror=alert(1)>';
var painted = highlight(decoded, 'img');
if (painted.indexOf('<img') !== -1) {
	fail('raw tag leaked');
}
if (painted.indexOf('&lt;') === -1 || painted.indexOf('onerror') === -1) {
	fail('decoded title was not kept as text');
}
if (painted.indexOf('<mark class="oli-as-highlight">img</mark>') === -1) {
	fail('highlight markup missing');
}

var ltTitle = highlight('Bolt & Co', 'lt');
if (ltTitle.indexOf('<mark class="oli-as-highlight">lt</mark>') === -1) {
	fail('lt should highlight raw letters');
}
if (ltTitle.indexOf('&amp;') === -1) {
	fail('ampersand was not escaped');
}
if (ltTitle.indexOf('&lt;') !== -1) {
	fail('lt query split an entity');
}

var ampTitle = highlight('Salt & Pepper', 'amp');
if (ampTitle.indexOf('<mark') !== -1) {
	fail('amp matched inside an escaped entity');
}
if (ampTitle !== 'Salt &amp; Pepper') {
	fail('amp title was not escaped as a whole: ' + ampTitle);
}

var mixed = highlight('Ab & B < C', 'ab');
if (mixed.indexOf('&amp;') === -1 || mixed.indexOf('&lt;') === -1) {
	fail('title with & or < was not escaped');
}
if (mixed.indexOf('<mark class="oli-as-highlight">Ab</mark>') === -1) {
	fail('raw Ab was not highlighted');
}

if (src.indexOf('var escaped = escapeHtml(text);') !== -1) {
	fail('highlight still escapes before matching');
}

console.log('PASS');
