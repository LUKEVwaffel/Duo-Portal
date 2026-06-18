import React from 'react';
import EmptyState from './EmptyState';

const ACTION_ICONS = {
	milestone_status:    '🏁',
	deliverable_approved: '✅',
	deliverable_changes:  '🔄',
	file_uploaded:        '📎',
	message_sent:         '💬',
	checklist_approved:   '✓',
	checklist_returned:   '↩',
	invoice_created:      '🧾',
	contract_signed:      '✍',
};

function timeAgo( dateStr ) {
	const diff = ( Date.now() - new Date( dateStr ) ) / 1000;
	if ( diff < 60 )          return 'just now';
	if ( diff < 3600 )        return `${ Math.floor( diff / 60 ) }m ago`;
	if ( diff < 86400 )       return `${ Math.floor( diff / 3600 ) }h ago`;
	if ( diff < 86400 * 7 )   return `${ Math.floor( diff / 86400 ) }d ago`;
	return new Date( dateStr ).toLocaleDateString( 'en-US', { month: 'short', day: 'numeric' } );
}

export default function ActivityFeed( { events = [], loading = false } ) {
	if ( loading ) {
		return (
			<div className="duo-activity">
				{ [ 1, 2, 3 ].map( i => (
					<div key={ i } className="duo-activity__item" style={ { opacity: 0.4 } }>
						<div className="duo-activity__dot" />
						<div style={ { height: '0.875rem', width: '60%', background: 'var(--border)', borderRadius: 4 } } />
					</div>
				) ) }
			</div>
		);
	}

	if ( events.length === 0 ) {
		return (
			<EmptyState
				type="activity"
				title="No activity yet"
				message="Events like milestone updates, file uploads, and approvals will appear here."
			/>
		);
	}

	return (
		<div className="duo-activity">
			{ events.map( ( ev, i ) => (
				<div key={ ev.id || i } className="duo-activity__item">
					<div className="duo-activity__dot">
						<span>{ ACTION_ICONS[ ev.action ] || '•' }</span>
					</div>
					<div className="duo-activity__body">
						<p className="duo-activity__desc">{ ev.description }</p>
						<p className="duo-activity__meta">
							{ ev.user_name && <span>{ ev.user_name } · </span> }
							<span>{ timeAgo( ev.created_at ) }</span>
						</p>
					</div>
				</div>
			) ) }
		</div>
	);
}
