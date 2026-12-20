export const injectStyle = () => {
	const styleId = 'dp-ai-add-provider-style';
	if ( document.getElementById( styleId ) ) {
		return;
	}
	const style = document.createElement( 'style' );
	style.id = styleId;
	style.textContent = `
		.dp-ai-more-connectors {
			border-style: dashed !important;
			border-color: var( --wp--preset--color--neutral-light, #c3c4c7 ) !important;
		}
		div[role="listitem"]:has(.dp-ai-more-connectors) {
			order: -1 !important;
		}
		.dp-ai-drawer {
			top: var(--wp-admin--admin-bar--height, 0px) !important;
			height: calc(100% - var(--wp-admin--admin-bar--height, 0px)) !important;
		}

	`;
	document.head.appendChild( style );
};
