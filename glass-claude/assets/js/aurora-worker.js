/**
 * Aurora background, drawn off the main thread.
 *
 * motion.js hands this worker a canvas. Creating the WebGL context, compiling
 * the shader and drawing every frame all happen here, so none of it can delay
 * the page: on the main thread the same setup measured 50ms warm and up to
 * 400ms with a cold graphics process.
 *
 * Messages in:  { canvas, width, height, still } to start, then any of
 *               { width, height }, { base, dark }, { pointer: [x, y] }, { visible }
 * Messages out: 'ready' after the first frame, 'unsupported' if it cannot run.
 */

const FRAGMENT = `
	precision highp float;
	uniform vec2 uSize;
	uniform float uTime;
	uniform vec2 uPointer;
	uniform vec3 uBase;
	uniform vec3 uColorA;
	uniform vec3 uColorB;
	uniform float uStrength;

	float hash( vec2 p ) {
		return fract( sin( dot( p, vec2( 127.1, 311.7 ) ) ) * 43758.5453 );
	}
	float noise( vec2 p ) {
		vec2 i = floor( p ), f = fract( p );
		f = f * f * ( 3.0 - 2.0 * f );
		return mix(
			mix( hash( i ), hash( i + vec2( 1.0, 0.0 ) ), f.x ),
			mix( hash( i + vec2( 0.0, 1.0 ) ), hash( i + vec2( 1.0, 1.0 ) ), f.x ),
			f.y
		);
	}
	float fbm( vec2 p ) {
		float value = 0.0, weight = 0.5;
		for ( int i = 0; i < 4; i++ ) {
			value += weight * noise( p );
			p = p * 2.03 + 17.0;
			weight *= 0.5;
		}
		return value;
	}
	void main() {
		float aspect = uSize.x / uSize.y;
		vec2 p = gl_FragCoord.xy / uSize;
		p.x *= aspect;

		// Warp the noise by itself so it flows instead of sliding.
		vec2 warp = vec2( fbm( p * 1.2 + uTime * 0.05 ), fbm( p * 1.2 - uTime * 0.04 + 5.2 ) );
		float a = fbm( p * 1.5 + warp * 1.8 + uTime * 0.03 );
		float b = fbm( p * 1.1 - warp * 1.4 - uTime * 0.025 + 9.1 );

		float d = distance( p, vec2( uPointer.x * aspect, uPointer.y ) );
		float nearPointer = exp( -d * d * 5.0 );

		vec3 color = uBase;
		color = mix( color, uColorA, ( smoothstep( 0.4, 0.85, a ) + nearPointer * 0.35 ) * uStrength );
		color = mix( color, uColorB, smoothstep( 0.45, 0.9, b ) * uStrength );
		// A little grain hides banding in the dark gradients.
		color += ( hash( gl_FragCoord.xy + uTime ) - 0.5 ) / 128.0;
		gl_FragColor = vec4( color, 1.0 );
	}
`;

let gl = null;
let uniforms = null;
let running = false;
let still = false;
let visible = true;
let target = [ 0.7, 0.6 ];
let pointer = [ 0.7, 0.6 ];

function start( canvas ) {
	// failIfMajorPerformanceCaveat: no context when the browser would draw
	// WebGL on the CPU. The page keeps its CSS glow blobs instead.
	gl = canvas.getContext( 'webgl', {
		antialias: false,
		alpha: false,
		powerPreference: 'low-power',
		failIfMajorPerformanceCaveat: true,
	} );
	if ( ! gl ) {
		return false;
	}

	const compile = ( type, source ) => {
		const shader = gl.createShader( type );
		gl.shaderSource( shader, source );
		gl.compileShader( shader );
		return shader;
	};
	const program = gl.createProgram();
	gl.attachShader( program, compile( gl.VERTEX_SHADER, 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}' ) );
	gl.attachShader( program, compile( gl.FRAGMENT_SHADER, FRAGMENT ) );
	gl.bindAttribLocation( program, 0, 'p' );
	gl.linkProgram( program );
	if ( ! gl.getProgramParameter( program, gl.LINK_STATUS ) ) {
		return false;
	}
	gl.useProgram( program );

	// One triangle that covers the screen.
	gl.bindBuffer( gl.ARRAY_BUFFER, gl.createBuffer() );
	gl.bufferData( gl.ARRAY_BUFFER, new Float32Array( [ -1, -1, 3, -1, -1, 3 ] ), gl.STATIC_DRAW );
	gl.enableVertexAttribArray( 0 );
	gl.vertexAttribPointer( 0, 2, gl.FLOAT, false, 0, 0 );

	uniforms = {};
	[ 'uSize', 'uTime', 'uPointer', 'uBase', 'uColorA', 'uColorB', 'uStrength' ].forEach( ( name ) => {
		uniforms[ name ] = gl.getUniformLocation( program, name );
	} );
	return true;
}

function resize( width, height ) {
	gl.canvas.width = width;
	gl.canvas.height = height;
	gl.viewport( 0, 0, width, height );
	gl.uniform2f( uniforms.uSize, width, height );
}

// The palette for a theme. The colours cross-fade when the theme is switched,
// at the pace the rest of the page changes colour (0.3s in custom.css).
const FADE = 300;
let palette = null;
let fade = null;

function paletteFor( base, dark ) {
	return dark
		? { base, a: [ 0.2, 0.75, 0.9 ], b: [ 0.62, 0.2, 0.85 ], strength: 0.42 }
		: { base, a: [ 0.45, 0.85, 1.0 ], b: [ 0.85, 0.6, 1.0 ], strength: 0.5 };
}

function applyPalette( p ) {
	palette = p;
	gl.uniform3f( uniforms.uBase, p.base[ 0 ], p.base[ 1 ], p.base[ 2 ] );
	gl.uniform3f( uniforms.uColorA, p.a[ 0 ], p.a[ 1 ], p.a[ 2 ] );
	gl.uniform3f( uniforms.uColorB, p.b[ 0 ], p.b[ 1 ], p.b[ 2 ] );
	gl.uniform1f( uniforms.uStrength, p.strength );
}

function setTheme( base, dark ) {
	const to = paletteFor( base, dark );
	if ( ! palette || still ) {
		applyPalette( to );
		return;
	}
	fade = { from: palette, to, start: null };
}

function stepFade( now ) {
	fade.start ??= now;
	const t = Math.min( 1, ( now - fade.start ) / FADE );
	const eased = t * t * ( 3 - 2 * t );
	const mix = ( from, to ) => from + ( to - from ) * eased;
	const mix3 = ( from, to ) => from.map( ( v, i ) => mix( v, to[ i ] ) );
	const { from, to } = fade;
	applyPalette( {
		base: mix3( from.base, to.base ),
		a: mix3( from.a, to.a ),
		b: mix3( from.b, to.b ),
		strength: mix( from.strength, to.strength ),
	} );
	if ( t === 1 ) {
		fade = null;
	}
}

function frame( now ) {
	if ( fade ) {
		stepFade( now );
	}
	pointer[ 0 ] += ( target[ 0 ] - pointer[ 0 ] ) * 0.04;
	pointer[ 1 ] += ( target[ 1 ] - pointer[ 1 ] ) * 0.04;
	gl.uniform1f( uniforms.uTime, now / 1000 );
	gl.uniform2f( uniforms.uPointer, pointer[ 0 ], pointer[ 1 ] );
	gl.drawArrays( gl.TRIANGLES, 0, 3 );

	// With reduced motion, or in a hidden tab, draw this frame and stop.
	running = ! still && visible;
	if ( running ) {
		requestAnimationFrame( frame );
	}
}

function draw() {
	if ( ! running ) {
		running = true;
		requestAnimationFrame( frame );
	}
}

self.onmessage = ( { data } ) => {
	if ( data.canvas ) {
		still = data.still;
		if ( ! self.requestAnimationFrame || ! start( data.canvas ) ) {
			self.postMessage( 'unsupported' );
			return;
		}
		resize( data.width, data.height );
		setTheme( data.base, data.dark );
		requestAnimationFrame( ( now ) => {
			frame( now );
			self.postMessage( 'ready' );
		} );
		return;
	}
	if ( ! gl ) {
		return;
	}
	if ( data.pointer ) {
		target = data.pointer;
		return;
	}
	if ( 'visible' in data ) {
		visible = data.visible;
	}
	if ( data.width ) {
		resize( data.width, data.height );
	}
	if ( data.base ) {
		setTheme( data.base, data.dark );
	}
	draw();
};
