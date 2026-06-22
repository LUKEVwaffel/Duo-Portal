/**
 * StatusBadge / PhaseChip — status pills from the approved design system.
 * Ported from design-source/shared.jsx.
 */

const STATUS_MAP = {
	complete:            { cls: 'badge--ok',      label: 'Complete' },
	active:              { cls: 'badge--gold',    label: 'In Progress' },
	upcoming:            { cls: 'badge--neutral', label: 'Upcoming' },
	pending:             { cls: 'badge--warn',    label: 'Pending Review' },
	approved:            { cls: 'badge--ok',      label: 'Approved' },
	'changes-requested': { cls: 'badge--err',     label: 'Changes Requested' },
	awaiting:            { cls: 'badge--warn',    label: 'Awaiting' },
	submitted:           { cls: 'badge--info',    label: 'Submitted' },
	signed:              { cls: 'badge--ok',      label: 'Signed' },
	paid:                { cls: 'badge--ok',      label: 'Paid' },
	sent:                { cls: 'badge--info',    label: 'Sent' },
	connected:           { cls: 'badge--ok',      label: 'Connected' },
	'not-set':           { cls: 'badge--neutral', label: 'Not set' },
	action:              { cls: 'badge--rust',    label: 'Action needed' },
	waiting:             { cls: 'badge--warn',    label: 'Waiting on client' },
	onboarding:          { cls: 'badge--info',    label: 'Onboarding' },
	'on-track':          { cls: 'badge--ok',      label: 'On track' },
	reporting:           { cls: 'badge--neutral', label: 'Reporting' },
	'out-of-scope':      { cls: 'badge--rust',    label: 'Out of scope' },
};

export function StatusBadge( { status, label } ) {
	const m = STATUS_MAP[ status ] || STATUS_MAP.upcoming;
	return (
		<span className={ `badge ${ m.cls }` }>
			<span className="dot" /> { label || m.label }
		</span>
	);
}

export function PhaseChip( { name, active } ) {
	return (
		<span
			style={ {
				fontFamily: 'var(--font-body)',
				fontSize: 11,
				fontWeight: 600,
				letterSpacing: '0.08em',
				textTransform: 'uppercase',
				padding: '4px 10px',
				borderRadius: 4,
				background: active ? 'rgba(212,160,32,0.10)' : 'transparent',
				color: active ? 'var(--gold-soft)' : 'var(--fg-faint)',
				border: '0.5px solid ' + ( active ? 'rgba(212,160,32,0.30)' : 'var(--line)' ),
			} }
		>
			{ name }
		</span>
	);
}

export default StatusBadge;
