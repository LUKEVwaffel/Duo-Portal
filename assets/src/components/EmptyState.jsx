import React from 'react';

/* Minimal SVG illustrations keyed by type */
const ILLUSTRATIONS = {
	clients: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<circle cx="40" cy="30" r="14" stroke="currentColor" strokeWidth="2.5" />
			<circle cx="80" cy="30" r="14" stroke="currentColor" strokeWidth="2.5" />
			<path d="M12 72c0-15.464 12.536-28 28-28s28 12.536 28 28" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" />
			<path d="M52 72c0-15.464 12.536-28 28-28s28 12.536 28 28" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" />
		</svg>
	),
	milestones: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<circle cx="20" cy="40" r="8" stroke="currentColor" strokeWidth="2.5" />
			<circle cx="60" cy="40" r="8" stroke="currentColor" strokeWidth="2.5" />
			<circle cx="100" cy="40" r="8" stroke="currentColor" strokeWidth="2.5" />
			<path d="M28 40h24M68 40h24" stroke="currentColor" strokeWidth="2.5" />
			<path d="M20 24v-8M60 24v-8M100 24v-8" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
		</svg>
	),
	deliverables: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<rect x="20" y="16" width="80" height="56" rx="6" stroke="currentColor" strokeWidth="2.5" />
			<path d="M36 38l12 12 28-20" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
		</svg>
	),
	invoices: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<rect x="24" y="10" width="72" height="60" rx="6" stroke="currentColor" strokeWidth="2.5" />
			<path d="M38 30h44M38 44h28M38 58h20" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
			<circle cx="86" cy="58" r="10" fill="var(--surface)" stroke="currentColor" strokeWidth="2.5" />
			<path d="M82 58l3 3 5-6" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
		</svg>
	),
	files: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<path d="M40 70V20a6 6 0 0 1 6-6h24l14 14v42a6 6 0 0 1-6 6H46a6 6 0 0 1-6-6z" stroke="currentColor" strokeWidth="2.5" />
			<path d="M70 14v14h14" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
		</svg>
	),
	messages: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<path d="M16 14h88a6 6 0 0 1 6 6v32a6 6 0 0 1-6 6H54l-18 14V58H16a6 6 0 0 1-6-6V20a6 6 0 0 1 6-6z" stroke="currentColor" strokeWidth="2.5" strokeLinejoin="round" />
		</svg>
	),
	contracts: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<rect x="20" y="8" width="80" height="64" rx="6" stroke="currentColor" strokeWidth="2.5" />
			<path d="M36 28h48M36 42h48M36 56h24" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
			<path d="M72 62l6-6 8 8" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
		</svg>
	),
	activity: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<path d="M10 40h20l12-20 16 44 10-24 8 12h34" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
		</svg>
	),
	reports: (
		<svg viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
			<rect x="16" y="8" width="88" height="64" rx="6" stroke="currentColor" strokeWidth="2.5" />
			<path d="M36 52V38M56 52V30M76 52V44M96 52V36" stroke="currentColor" strokeWidth="4" strokeLinecap="round" />
		</svg>
	),
};

/**
 * EmptyState — displayed when a list has no items.
 * @param {string} type  - key for the SVG illustration (see ILLUSTRATIONS)
 * @param {string} title - bold heading
 * @param {string} message - subtext
 * @param {React.ReactNode} action - optional CTA button/link
 */
export default function EmptyState( { type = 'clients', title, message, action } ) {
	const illustration = ILLUSTRATIONS[ type ] || ILLUSTRATIONS.clients;

	return (
		<div className="duo-empty-state">
			<div className="duo-empty-state__illustration">
				{ illustration }
			</div>
			{ title && <p className="duo-empty-state__title">{ title }</p> }
			{ message && <p className="duo-empty-state__message">{ message }</p> }
			{ action && <div className="duo-empty-state__action">{ action }</div> }
		</div>
	);
}
