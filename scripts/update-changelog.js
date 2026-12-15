'use strict';

const { execFileSync } = require( 'node:child_process' );

function git( ...args ) {
	return execFileSync( 'git', args, { encoding: 'utf8' } ).trimEnd();
}

function commits( range ) {
	const output = git( 'log', '--topo-order', '--format=%h%x00%an%x00%s', range );
	if ( ! output ) {
		return [];
	}

	return output.split( '\n' ).map( ( line ) => {
		const [ hash, author, subject ] = line.split( '\0' );
		return { hash, author, subject };
	} ).filter( ( commit ) => ! (
		commit.author === 'github-actions[bot]' &&
		/^chore: update changelog for v\d+\.\d+(?:\.\d+)?$/.test( commit.subject )
	) ).map( ( commit ) => `- ${commit.hash} ${commit.subject}` );
}

function isAncestor( ancestor, descendant ) {
	try {
		execFileSync( 'git', [ 'merge-base', '--is-ancestor', ancestor, descendant ], { stdio: 'ignore' } );
		return true;
	} catch ( error ) {
		if ( error.status === 1 ) {
			return false;
		}
		throw error;
	}
}

function generate( releaseTag, mainRef ) {
	if ( ! /^v\d+\.\d+(?:\.\d+)?$/.test( releaseTag ) ) {
		throw new Error( 'Release tag must have the form vMAJOR.MINOR or vMAJOR.MINOR.PATCH.' );
	}

	const tags = git( 'tag', '--list', '--merged', mainRef, '--sort=-version:refname' )
		.split( '\n' )
		.filter( ( tag ) => /^v\d+\.\d+(?:\.\d+)?$/.test( tag ) );
	if ( ! tags.includes( releaseTag ) ) {
		throw new Error( `Release tag ${releaseTag} is not reachable from ${mainRef}.` );
	}

	for ( let i = 0; i < tags.length - 1; i++ ) {
		if ( ! isAncestor( tags[ i + 1 ], tags[ i ] ) ) {
			throw new Error( `Release tags ${tags[ i + 1 ]} and ${tags[ i ]} are not in chronological ancestry order.` );
		}
	}

	const section = ( heading, entries ) => heading + ( entries.length ? `\n\n${entries.join( '\n' )}` : '' );
	const sections = [ '# Changelog', section( '## Unreleased', commits( `${tags[ 0 ]}..${mainRef}` ) ) ];
	tags.forEach( ( tag, index ) => {
		const date = git( 'show', '-s', '--format=%cs', `${tag}^{commit}` );
		const range = index + 1 < tags.length ? `${tags[ index + 1 ]}..${tag}` : tag;
		sections.push( section( `## ${tag.slice( 1 )} - ${date}`, commits( range ) ) );
	} );

	return sections.join( '\n\n' ) + '\n';
}

try {
	if ( process.argv.length !== 4 ) {
		throw new Error( 'Usage: node update-changelog.js <release-tag> <main-ref>' );
	}
	process.stdout.write( generate( process.argv[ 2 ], process.argv[ 3 ] ) );
} catch ( error ) {
	console.error( `Unable to update changelog: ${error.message}` );
	process.exitCode = 1;
}
