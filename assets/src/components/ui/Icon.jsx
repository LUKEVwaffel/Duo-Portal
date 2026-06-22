/**
 * Icon — line icon set (currentColor, no portraiture).
 * Ported from the approved design system (design-source/shared.jsx).
 */

const PATHS = {
	home:     'M3 11 L12 3 L21 11 V21 H14 V14 H10 V21 H3 Z',
	clients:  'M7 8 a3 3 0 1 1 0.01 0 M17 8 a3 3 0 1 1 0.01 0 M2 20 c0-3 2-5 5-5 s5 2 5 5 M12 20 c0-3 2-5 5-5 s5 2 5 5',
	folder:   'M3 6 H10 L12 8 H21 V19 H3 Z',
	file:     'M6 3 H14 L19 8 V21 H6 Z M14 3 V8 H19',
	inbox:    'M3 13 L7 13 L9 16 H15 L17 13 L21 13 M3 13 V19 H21 V13 M3 13 L6 5 H18 L21 13',
	bell:     'M6 16 V11 a6 6 0 0 1 12 0 V16 L20 18 H4 Z M10 21 H14',
	search:   'M11 11 m-7 0 a7 7 0 1 1 14 0 a7 7 0 1 1 -14 0 M17 17 L21 21',
	plus:     'M12 5 V19 M5 12 H19',
	minus:    'M5 12 H19',
	check:    'M5 12 L10 17 L20 6',
	x:        'M6 6 L18 18 M18 6 L6 18',
	chevR:    'M9 6 L15 12 L9 18',
	chevL:    'M15 6 L9 12 L15 18',
	chevD:    'M6 9 L12 15 L18 9',
	chevU:    'M6 15 L12 9 L18 15',
	arrowR:   'M5 12 H19 M13 6 L19 12 L13 18',
	arrowL:   'M19 12 H5 M11 6 L5 12 L11 18',
	upload:   'M12 16 V4 M6 10 L12 4 L18 10 M4 20 H20',
	download: 'M12 4 V16 M6 10 L12 16 L18 10 M4 20 H20',
	paperclip:'M21 11 L11 21 a5 5 0 0 1 -7 -7 L14 4 a3.5 3.5 0 0 1 5 5 L9 19 a2 2 0 0 1 -3 -3 L15 7',
	send:     'M3 12 L21 4 L13 21 L11 13 Z M11 13 L3 12',
	settings: 'M12 9 a3 3 0 1 0 0.01 0 M19 12 a7 7 0 0 0 -.2 -1.7 l2-1.6 -2-3.4 -2.3 .9 a7 7 0 0 0 -3 -1.7 L13 2 H11 L10.5 4.5 a7 7 0 0 0 -3 1.7 l-2.3 -.9 -2 3.4 2 1.6 a7 7 0 0 0 0 3.4 l-2 1.6 2 3.4 2.3 -.9 a7 7 0 0 0 3 1.7 L11 22 h2 l.5 -2.5 a7 7 0 0 0 3 -1.7 l2.3 .9 2 -3.4 -2 -1.6 a7 7 0 0 0 .2 -1.7',
	logout:   'M16 17 L21 12 L16 7 M21 12 H9 M12 21 H5 a2 2 0 0 1 -2 -2 V5 a2 2 0 0 1 2 -2 H12',
	clock:    'M12 6 V12 L16 14 M12 22 a10 10 0 1 1 0.01 0',
	flag:     'M5 21 V4 M5 4 H17 L15 9 L17 14 H5',
	calendar: 'M3 8 H21 M7 3 V6 M17 3 V6 M3 6 H21 V20 H3 Z',
	pen:      'M16 3 L21 8 L9 20 L3 21 L4 15 Z',
	eye:      'M2 12 s4 -7 10 -7 s10 7 10 7 s-4 7 -10 7 s-10 -7 -10 -7 Z M12 15 a3 3 0 1 1 0.01 0',
	grid:     'M3 3 H10 V10 H3 Z M14 3 H21 V10 H14 Z M3 14 H10 V21 H3 Z M14 14 H21 V21 H14 Z',
	list:     'M3 6 H21 M3 12 H21 M3 18 H21',
	layout:   'M3 3 H21 V21 H3 Z M3 9 H21 M9 9 V21',
	bar:      'M4 20 V12 M10 20 V4 M16 20 V8 M22 20 H2',
	target:   'M12 2 a10 10 0 1 1 0.01 0 M12 6 a6 6 0 1 1 0.01 0 M12 10 a2 2 0 1 1 0.01 0',
	spark:    'M12 2 L14 10 L22 12 L14 14 L12 22 L10 14 L2 12 L10 10 Z',
	book:     'M4 4 H11 a3 3 0 0 1 3 3 V21 a2 2 0 0 0 -2 -2 H4 Z M20 4 H13 a3 3 0 0 0 -3 3 V21 a2 2 0 0 1 2 -2 H20 Z',
	sign:     'M3 17 L7 13 L11 17 L21 7 M14 14 V20 H20',
	money:    'M3 7 H21 V17 H3 Z M12 9 a3 3 0 1 1 0.01 0 M6 7 V17 M18 7 V17',
	chat:     'M21 12 a8 8 0 0 1 -11 7 L3 21 L5 16 a8 8 0 1 1 16 -4 Z',
	activity: 'M22 12 H18 L15 21 L9 3 L6 12 H2',
	filter:   'M3 5 H21 L14 13 V20 L10 18 V13 Z',
	sun:      'M12 2 V4 M12 20 V22 M4 12 H2 M22 12 H20 M5 5 L6.5 6.5 M17.5 17.5 L19 19 M5 19 L6.5 17.5 M17.5 6.5 L19 5 M12 7 a5 5 0 1 1 0.01 0',
	image:    'M3 4 H21 V20 H3 Z M3 16 L9 10 L14 15 L17 12 L21 16 M16 8 a1.5 1.5 0 1 1 0.01 0',
	video:    'M3 5 H15 V19 H3 Z M15 9 L21 6 V18 L15 15',
	archive:  'M3 4 H21 V8 H3 Z M5 8 V20 H19 V8 M9 12 H15',
	doc:      'M6 3 H14 L19 8 V21 H6 Z M14 3 V8 H19 M9 13 H16 M9 16 H14',
};

export default function Icon( { name, size = 16, stroke = 1.6 } ) {
	const d = PATHS[ name ] || PATHS.x;
	return (
		<svg
			width={ size }
			height={ size }
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth={ stroke }
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			style={ { flexShrink: 0, display: 'inline-block' } }
		>
			<path d={ d } />
		</svg>
	);
}

export const ICON_NAMES = Object.keys( PATHS );
