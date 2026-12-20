import { PresetProvider } from './types';

export const getPresetProvidersFromModule = (): PresetProvider[] => {
	const el = document.getElementById( 'wp-script-module-data-@dresspress/more-connectors' );
	if ( el ) {
		try {
			const data = JSON.parse( el.textContent || '{}' );
			return data.presets || [];
		} catch {}
	}
	return [];
};

export const getCustomProvidersFromModule = (): { slug: string; name: string }[] => {
	const el = document.getElementById( 'wp-script-module-data-@dresspress/more-connectors' );
	if ( el ) {
		try {
			const data = JSON.parse( el.textContent || '{}' );
			return data.customs || [];
		} catch {}
	}
	return [];
};
