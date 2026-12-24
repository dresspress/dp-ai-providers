import { useState } from '@wordpress/element';
import { Button } from '@wordpress/ui';
import { __ } from '@wordpress/i18n';
import {
	registerConnector,
	ConnectorItem,
	setCoreBindings,
} from './core-bindings';
import { getPresetProvidersFromModule, getCustomProvidersFromModule } from './preset-loader';
import { injectStyle } from './dom-styles';
import { PresetConnectorCard } from './preset-connector-card';
import { CustomConnectorCard } from './custom-connector-card';
import { AiProvidersDialog } from './ai-providers-dialog';
import { DefaultConnectorLogo } from './default-connector-logo';

const PRESET_PROVIDERS = getPresetProvidersFromModule();

const init = async () => {
	try {
		const moduleName = '@wordpress/connectors';
		const connectorsModule = await import( moduleName );
		
		setCoreBindings({
			registerConnector: connectorsModule.__experimentalRegisterConnector,
			unregisterConnector: connectorsModule.__experimentalUnregisterConnector,
			ConnectorItem: connectorsModule.__experimentalConnectorItem,
			DefaultConnectorSettings: connectorsModule.__experimentalDefaultConnectorSettings,
		});

		const unregisterConnector = connectorsModule.__experimentalUnregisterConnector;

		let lastActivePresets: Record<string, boolean> = {};
		let lastCustomSlugs: string[] = [];
		let isSyncing = false;

		const syncPresetAndCustomProviders = () => {
			if ( isSyncing ) {
				return;
			}
			const wpData = ( window as any ).wp?.data;
			if ( ! wpData ) {
				return;
			}

			const siteSettings = wpData.select( 'core' )?.getEntityRecord( 'root', 'site' ) as any;
			if ( ! siteSettings ) {
				return;
			}

			isSyncing = true;
			try {
				// 1. Dynamically register/unregister Preset Providers.
				PRESET_PROVIDERS.forEach( ( preset ) => {
					const optionName = `dp_ai_provider_${ preset.slug }_is_active`;
					const isActive = !! siteSettings[ optionName ];
					const wasActive = !! lastActivePresets[ preset.slug ];

					if ( isActive !== wasActive ) {
						lastActivePresets[ preset.slug ] = isActive;

						if ( isActive ) {
							registerConnector( preset.slug, {
								render: ( props: any ) => (
									<PresetConnectorCard { ...props } slug={ preset.slug } />
								)
							} );
						} else {
							unregisterConnector( preset.slug );
						}
					}
				} );

				// 2. Dynamically register/unregister Custom Providers.
				let customProviders: any[] = [];
				const rawCustoms = siteSettings.dp_ai_custom_providers;
				if ( typeof rawCustoms === 'string' ) {
					try { customProviders = JSON.parse( rawCustoms ); } catch {}
				} else if ( Array.isArray( rawCustoms ) ) {
					customProviders = rawCustoms;
				}

				const prevCustomSlugs = lastCustomSlugs;
				const customSlugs = customProviders.map( ( p: any ) => p.slug ).filter( Boolean );
				// Update tracked slugs before dispatching register/unregister to avoid re-entrant recursion.
				lastCustomSlugs = customSlugs;

				// Register newly added custom providers.
				customProviders.forEach( ( provider ) => {
					if ( provider.slug && ! prevCustomSlugs.includes( provider.slug ) ) {
						registerConnector( `dp-custom-${ provider.slug }`, {
							name: provider.name,
							description: provider.description || __( 'Custom OpenAI-compatible provider.', 'dp-ai-providers' ),
							logo: <DefaultConnectorLogo />,
							authentication: {
								method: 'api_key',
								settingName: `connectors_ai_dp_custom_${ provider.slug.replace( /-/g, '_' ) }_api_key`
							},
							render: ( props: any ) => (
								<CustomConnectorCard { ...props } slug={ provider.slug } />
							)
						} );
					}
				} );

				// Unregister deleted custom providers.
				prevCustomSlugs.forEach( ( oldSlug ) => {
					if ( ! customSlugs.includes( oldSlug ) ) {
						unregisterConnector( `dp-custom-${ oldSlug }` );
					}
				} );
			} finally {
				isSyncing = false;
			}
		};

		// 1. Initialize Preset Providers based on initial active state.
		PRESET_PROVIDERS.forEach( ( preset ) => {
			lastActivePresets[ preset.slug ] = !! preset.is_active;
			if ( preset.is_active ) {
				registerConnector( preset.slug, {
					render: ( props: any ) => (
						<PresetConnectorCard { ...props } slug={ preset.slug } />
					)
				} );
			}
		} );

		// 2. Initialize Custom Providers.
		const CUSTOM_PROVIDERS = getCustomProvidersFromModule();
		CUSTOM_PROVIDERS.forEach( ( provider ) => {
			lastCustomSlugs.push( provider.slug );
			registerConnector( `dp-custom-${ provider.slug }`, {
				name: provider.name,
				logo: <DefaultConnectorLogo />,
				render: ( props: any ) => (
					<CustomConnectorCard { ...props } slug={ provider.slug } />
				)
			} );
		} );

		injectStyle();

		const MoreConnectorsRenderer = ( props: Record< string, unknown > ) => {
			const [ isOpen, setIsOpen ] = useState( false );

			return (
				<ConnectorItem
					{ ...props }
					className="dp-ai-more-connectors"
					actionArea={
						<Button variant="outline" tone="brand" size="compact" onClick={ () => setIsOpen( true ) }>
							{ __( 'Set up', 'dp-ai-providers' ) }
						</Button>
					}
				>
					<AiProvidersDialog
						open={ isOpen }
						onOpenChange={ setIsOpen }
					/>
				</ConnectorItem>
			);
		};

		// 3. Register Add Provider Portal.
		registerConnector( 'dp-ai-add-provider', {
			render: MoreConnectorsRenderer,
		} );

		// 4. Subscribe to store changes for live connector registration updates.
		const wpData = ( window as any ).wp?.data;
		if ( wpData && wpData.subscribe ) {
			wpData.subscribe( syncPresetAndCustomProviders );
		}

	} catch ( error ) {
		console.error( 'Failed to initialize AI providers UI:', error );
	}
};

if ( document.readyState === 'complete' || document.readyState === 'interactive' ) {
	init();
} else {
	document.addEventListener( 'DOMContentLoaded', init );
}
