'use strict';

/**
 * Replays the frontend escape/highlight helpers against a decoded XSS title.
 */

function escapeHtml(value) {
	return String(value)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;');
}

function escapeRegExp(value) {
	return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function highlight(text, query) {
	var escaped = escapeHtml(text);
	if (!query) {
		return escaped;
	}
	var tokens = String(query)
		.toLowerCase()
		.split(/\s+/)
		.filter(function (token) {
			return token.length >= 2;
		});
	tokens.forEach(function (token) {
		var re = new RegExp('(' + escapeRegExp(token) + ')', 'ig');
		escaped = escaped.replace(re, '<mark class="oli-as-highlight">$1</mark>');
	});
	return escaped;
}

var decoded = '<img src=x onerror=alert(1)>';
var painted = highlight(decoded, 'img');

if (painted.indexOf('<img') !== -1) {
	console.log('FAIL raw tag leaked');
	process.exit(1);
}
if (painted.indexOf('&lt;') === -1 || painted.indexOf('onerror') === -1) {
	console.log('FAIL decoded title was not kept as text');
	process.exit(1);
}
if (painted.indexOf('<mark class="oli-as-highlight">') === -1) {
	console.log('FAIL highlight markup missing');
	process.exit(1);
}

var fs = require('fs');
var path = require('path');
var src = fs.readFileSync(path.join(__dirname, '../../assets/js/frontend.js'), 'utf8');
if (src.indexOf('function highlight(text, query)') === -1 || src.indexOf('var escaped = escapeHtml(text);') === -1) {
	console.log('FAIL frontend highlight no longer escapes first');
	process.exit(1);
}
if (src.indexOf('innerHTML = highlight(') !== -1) {
	console.log('FAIL highlight assigned without wrapper');
	process.exit(1);
}

console.log('PASS');
