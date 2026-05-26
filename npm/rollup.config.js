import svelte from 'rollup-plugin-svelte';
import commonjs from '@rollup/plugin-commonjs';
import resolve from '@rollup/plugin-node-resolve';
import livereload from 'rollup-plugin-livereload';
import terser from '@rollup/plugin-terser';
import css from 'rollup-plugin-css-only';
import {writeFileSync} from 'fs';
import {less} from 'svelte-preprocess-less';
import json from '@rollup/plugin-json';
import fs from "fs";
import {spawn} from "child_process";

const production = !process.env.ROLLUP_WATCH;

function serve() {
	let server;

	function toExit() {
		if (server) server.kill(0);
	}

	// noinspection JSUnusedGlobalSymbols
	return {
		writeBundle: () => {
			if (server) return;
			server = spawn('npm', ['run', 'start', '--', '--dev'], {
				stdio: ['ignore', 'inherit', 'inherit'],
				shell: true
			});

			process.on('SIGTERM', toExit);
			process.on('exit', toExit);
		}
	};
}

const plugins = [
	json(),
	svelte({
		preprocess: {
			style: less(),
		},

		compilerOptions: {
			// enable run-time checks when not in production
			dev: !production
		},

		onwarn(warning, handler) {
			// e.g., Don't warn on a11y-autofocus
			if (warning['message'].includes('A11y') || warning['message'].includes('Unused CSS selector')) return;

			console.log(warning);

			// let Rollup handle all other warnings normally
			handler(warning)
		}
	}),
	// we'll extract any component CSS out into
	// a separate file - better for performance
	// css({ output: 'bundle.css' }),

	// If you have external dependencies installed from
	// npm, you'll most likely need these plugins. In
	// some cases, you'll need additional configuration -
	// consult the documentation for details:
	// https://github.com/rollup/plugins/tree/master/packages/commonjs
	resolve({
		browser: true,
		dedupe: ['svelte'],
		exportConditions: ['js', 'svelte', 'json'],
		extensions: ['.js', '.svelte', '.json']
	}),

	commonjs(),

	// In dev mode, call `npm run start` once
	// the bundle has been generated
	!production && serve(),

	// Watch the `public` directory and refresh the
	// browser on changes when not in production
	!production && livereload('public'),

	// If we're building for production (npm run build
	// instead of npm run dev), minify
	production && terser()
];

const __svelte = name => {
	let jsDir = `public/${name}/js`;
	let cssDir = `public/${name}/css`;

	if (!fs.existsSync(jsDir)) {
		fs.mkdirSync(jsDir, {recursive: true})
	}

	if (!fs.existsSync(cssDir)) {
		fs.mkdirSync(cssDir, {recursive: true})
	}

	return {
		input: `src/${name}/main.js`,
		output: [{
			sourcemap: !production,
			format: 'es',
			name: 'app',
			dir: jsDir,
			chunkFileNames: 'assets/[name]-[hash].js'
		}],
		preserveEntrySignatures: false,
		plugins: [
			...plugins,
			css({
				output(styles) {
					writeFileSync(`${cssDir}/main.css`, styles)
				}
			})
		],
		watch: {
			clearScreen: false
		}
	}
}

export default [
	__svelte('categories'),
	__svelte('manufacturers'),
	__svelte('stores'),
];
