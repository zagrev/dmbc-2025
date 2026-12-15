'use strict';

const assert = require( 'node:assert/strict' );
const { execFileSync, spawnSync } = require( 'node:child_process' );
const fs = require( 'node:fs' );
const os = require( 'node:os' );
const path = require( 'node:path' );
const test = require( 'node:test' );

const script = path.join( __dirname, '..', 'scripts', 'update-changelog.js' );

function fixture( t ) {
	const dir = fs.mkdtempSync( path.join( os.tmpdir(), 'dmbc-changelog-' ) );
	t.after( () => fs.rmSync( dir, { recursive: true, force: true } ) );
	const git = ( ...args ) => execFileSync( 'git', args, { cwd: dir, encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'pipe' ] } ).trim();
	git( 'init', '-b', 'main' );
	git( 'config', 'user.name', 'Test Contributor' );
	git( 'config', 'user.email', 'test@example.test' );
	const commit = ( message ) => {
		git( 'commit', '--allow-empty', '-m', message );
		return git( 'rev-parse', '--short', 'HEAD' );
	};
	const generate = ( tag = 'v1.0.2', main = 'refs/heads/main' ) => spawnSync(
		process.execPath,
		[ script, tag, main ],
		{ cwd: dir, encoding: 'utf8' }
	);
	return { dir, git, commit, generate };
}

test( 'groups main-branch commits under reachable release tags', ( t ) => {
	const { git, commit, generate } = fixture( t );
	const initial = commit( 'initial theme' );
	git( 'tag', 'v1.0.1' );
	const change = commit( 'improve navigation' );
	const release = commit( 'chore: release v1.0.2' );
	git( 'tag', 'v1.0.2' );
	const later = commit( 'next change' );
	git( 'checkout', '-b', 'unmerged', 'v1.0.1' );
	commit( 'unmerged change' );
	git( 'tag', 'v9.0.0' );
	git( 'checkout', 'main' );

	const result = generate();
	assert.equal( result.status, 0, result.stderr );
	assert.match( result.stdout, new RegExp( `## Unreleased\\n\\n- ${later} next change` ) );
	assert.match( result.stdout, new RegExp( `## 1\\.0\\.2 - \\d{4}-\\d{2}-\\d{2}\\n\\n- ${release} chore: release v1\\.0\\.2\\n- ${change} improve navigation` ) );
	assert.match( result.stdout, new RegExp( `## 1\\.0\\.1 - \\d{4}-\\d{2}-\\d{2}\\n\\n- ${initial} initial theme` ) );
	assert.doesNotMatch( result.stdout, /unmerged change|9\.0\.0/ );
	assert.notEqual( generate( 'v9.0.0' ).status, 0 );
} );

test( 'ignores automation commits so repeated release runs are idempotent', ( t ) => {
	const { git, commit, generate } = fixture( t );
	commit( 'initial release' );
	git( 'tag', 'v1.0.2' );
	const before = generate();
	assert.equal( before.status, 0, before.stderr );
	git( 'config', 'user.name', 'github-actions[bot]' );
	commit( 'chore: update changelog for v1.0.2' );
	const after = generate();
	assert.equal( after.status, 0, after.stderr );
	assert.equal( after.stdout, before.stdout );
} );

test( 'rejects invalid tags and release tags absent from main', ( t ) => {
	const { git, commit, generate } = fixture( t );
	commit( 'initial release' );
	git( 'tag', 'v1.0.1' );
	assert.match( generate( 'v1.0.2' ).stderr, /not reachable/ );
	assert.match( generate( 'latest' ).stderr, /vMAJOR\.MINOR\.PATCH/ );
} );

test( 'supports two-part releases and ignores their automation commits', ( t ) => {
	const { git, commit, generate } = fixture( t );
	commit( 'initial release' );
	git( 'tag', 'v1.0.10' );
	const change = commit( 'update theme presentation' );
	git( 'tag', 'v1.2' );
	const before = generate( 'v1.2' );
	assert.equal( before.status, 0, before.stderr );
	assert.match( before.stdout, new RegExp( `## 1\\.2 - \\d{4}-\\d{2}-\\d{2}\\n\\n- ${change} update theme presentation` ) );
	assert.match( before.stdout, /## 1\.0\.10 -/ );
	git( 'config', 'user.name', 'github-actions[bot]' );
	commit( 'chore: update changelog for v1.2' );
	const after = generate( 'v1.2' );
	assert.equal( after.status, 0, after.stderr );
	assert.equal( after.stdout, before.stdout );
} );

test( 'rejects version tags whose ancestry is out of order', ( t ) => {
	const { git, commit, generate } = fixture( t );
	commit( 'first' );
	git( 'tag', 'v1.0.2' );
	commit( 'second' );
	git( 'tag', 'v1.0.1' );
	const result = generate();
	assert.notEqual( result.status, 0 );
	assert.match( result.stderr, /not in chronological ancestry order/ );
} );
