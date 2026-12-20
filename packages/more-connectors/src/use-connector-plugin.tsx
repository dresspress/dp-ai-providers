import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { useSelect, useDispatch } from '@wordpress/data';
import { Badge, Link } from '@wordpress/ui';

export const ConnectedBadge = () => (
	<span
		style={ {
			color: '#345b37',
			backgroundColor: '#eff8f0',
			padding: '4px 12px',
			borderRadius: '2px',
			fontSize: '13px',
			fontWeight: 500,
			whiteSpace: 'nowrap',
		} }
	>
		{ __( 'Connected', 'dp-ai-providers' ) }
	</span>
);

export const PluginDirectoryLink = ( { slug }: { slug: string } ) => (
	<Link
		href={ sprintf(
			/* translators: %s: plugin slug. */
			__( 'https://wordpress.org/plugins/%s/', 'dp-ai-providers' ),
			slug
		) }
		openInNewTab
	>
		{ __( 'Learn more', 'dp-ai-providers' ) }
	</Link>
);

export const UnavailableActionBadge = () => <Badge>{ __( 'Not available', 'dp-ai-providers' ) }</Badge>;

export type PluginStatus = 'checking' | 'not-installed' | 'inactive' | 'active';
export type ApiKeySource = 'env' | 'constant' | 'database' | 'none';

export interface UseConnectorPluginOptions {
	file?: string;
	settingName: string;
	connectorName: string;
	isInstalled?: boolean;
	isActivated?: boolean;
	keySource?: ApiKeySource;
	initialIsConnected?: boolean;
}

export function useConnectorPlugin( {
	file: pluginFileFromServer,
	settingName,
	connectorName,
	isInstalled,
	isActivated,
	keySource = 'none',
	initialIsConnected = false,
}: UseConnectorPluginOptions ) {
	const [ isExpanded, setIsExpanded ] = useState( false );
	const [ isBusy, setIsBusy ] = useState( false );
	const [ connectedState, setConnectedState ] =
		useState( initialIsConnected );
	const [ pluginStatusOverride, setPluginStatusOverride ] =
		useState< PluginStatus | null >( null );

	const pluginBasename = pluginFileFromServer?.replace( /\.php$/, '' );
	const pluginSlug = pluginBasename?.includes( '/' )
		? pluginBasename.split( '/' )[ 0 ]
		: pluginBasename;

	const {
		derivedPluginStatus,
		canManagePlugins,
		currentApiKey,
		canInstallPlugins,
	} = useSelect(
		( select ) => {
			const store = select( 'core' ) as any;
			const siteSettings = store.getEntityRecord( 'root', 'site' ) as
				| Record< string, string >
				| undefined;
			const apiKey = siteSettings?.[ settingName ] ?? '';

			const canCreate = !! store.canUser( 'create', {
				kind: 'root',
				name: 'plugin',
			} );

			if ( ! pluginFileFromServer ) {
				const hasLoaded = store.hasFinishedResolution(
					'getEntityRecord',
					[ 'root', 'site' ]
				);
				return {
					derivedPluginStatus: ( hasLoaded
						? 'active'
						: 'checking' ) as PluginStatus,
					canManagePlugins: undefined as boolean | undefined,
					currentApiKey: apiKey,
					canInstallPlugins: canCreate,
				};
			}

			const plugin = store.getEntityRecord(
				'root',
				'plugin',
				pluginBasename
			) as { plugin: string; status: string } | undefined;

			const hasFinished = store.hasFinishedResolution(
				'getEntityRecord',
				[ 'root', 'plugin', pluginBasename ]
			);

			if ( ! hasFinished ) {
				return {
					derivedPluginStatus: 'checking' as PluginStatus,
					canManagePlugins: undefined as boolean | undefined,
					currentApiKey: apiKey,
					canInstallPlugins: canCreate,
				};
			}

			if ( plugin ) {
				const isPluginActive =
					plugin.status === 'active' ||
					plugin.status === 'network-active';
				return {
					derivedPluginStatus: ( isPluginActive
						? 'active'
						: 'inactive' ) as PluginStatus,
					canManagePlugins: true,
					currentApiKey: apiKey,
					canInstallPlugins: canCreate,
				};
			}

			let status: PluginStatus = 'not-installed';
			if ( isActivated ) {
				status = 'active';
			} else if ( isInstalled ) {
				status = 'inactive';
			}
			return {
				derivedPluginStatus: status,
				canManagePlugins: false,
				currentApiKey: apiKey,
				canInstallPlugins: canCreate,
			};
		},
		[ pluginBasename, settingName, isInstalled, isActivated ]
	);

	const pluginStatus = pluginStatusOverride ?? derivedPluginStatus;
	const canActivatePlugins = canManagePlugins;

	const isConnected =
		( pluginStatus === 'active' && connectedState ) ||
		( pluginStatusOverride === 'active' && !! currentApiKey );

	const { saveEntityRecord, invalidateResolution } = useDispatch( 'core' ) as any;
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( 'core/notices' ) as any;

	const installPlugin = async () => {
		if ( ! pluginSlug ) {
			return;
		}
		setIsBusy( true );
		try {
			await saveEntityRecord(
				'root',
				'plugin',
				{ slug: pluginSlug, status: 'active' },
				{ throwOnError: true }
			);
			setPluginStatusOverride( 'active' );
			invalidateResolution( 'getEntityRecord', [ 'root', 'site' ] );
			setIsExpanded( true );
			createSuccessNotice(
				sprintf(
					/* translators: %s: connector name. */
					__( 'Plugin for %s installed and activated successfully.', 'dp-ai-providers' ),
					connectorName
				),
				{
					id: 'connector-plugin-install-success',
					type: 'snackbar',
				}
			);
		} catch {
			createErrorNotice(
				sprintf(
					/* translators: %s: connector name. */
					__( 'Failed to install plugin for %s.', 'dp-ai-providers' ),
					connectorName
				),
				{
					id: 'connector-plugin-install-error',
					type: 'snackbar',
				}
			);
		} finally {
			setIsBusy( false );
		}
	};

	const activatePlugin = async () => {
		if ( ! pluginFileFromServer ) {
			return;
		}
		setIsBusy( true );
		try {
			await saveEntityRecord(
				'root',
				'plugin',
				{
					plugin: pluginBasename,
					status: 'active',
				},
				{ throwOnError: true }
			);
			setPluginStatusOverride( 'active' );
			invalidateResolution( 'getEntityRecord', [ 'root', 'site' ] );
			setIsExpanded( true );
			createSuccessNotice(
				sprintf(
					/* translators: %s: connector name. */
					__( 'Plugin for %s activated successfully.', 'dp-ai-providers' ),
					connectorName
				),
				{
					id: 'connector-plugin-activate-success',
					type: 'snackbar',
				}
			);
		} catch {
			createErrorNotice(
				sprintf(
					/* translators: %s: connector name. */
					__( 'Failed to activate plugin for %s.', 'dp-ai-providers' ),
					connectorName
				),
				{
					id: 'connector-plugin-activate-error',
					type: 'snackbar',
				}
			);
		} finally {
			setIsBusy( false );
		}
	};

	const handleButtonClick = () => {
		if ( pluginStatus === 'not-installed' ) {
			if ( canInstallPlugins === false ) {
				return;
			}
			installPlugin();
		} else if ( pluginStatus === 'inactive' ) {
			if ( canActivatePlugins === false ) {
				return;
			}
			activatePlugin();
		} else {
			setIsExpanded( ! isExpanded );
		}
	};

	const getButtonLabel = () => {
		if ( isBusy ) {
			return pluginStatus === 'not-installed'
				? __( 'Installing…', 'dp-ai-providers' )
				: __( 'Activating…', 'dp-ai-providers' );
		}
		if ( isExpanded ) {
			return __( 'Cancel', 'dp-ai-providers' );
		}
		if ( isConnected ) {
			return __( 'Edit', 'dp-ai-providers' );
		}
		switch ( pluginStatus ) {
			case 'checking':
				return __( 'Checking…', 'dp-ai-providers' );
			case 'not-installed':
				return __( 'Install', 'dp-ai-providers' );
			case 'inactive':
				return __( 'Activate', 'dp-ai-providers' );
			case 'active':
				return __( 'Set up', 'dp-ai-providers' );
		}
	};

	const saveApiKey = async ( apiKey: string ) => {
		const previousApiKey = currentApiKey;
		try {
			const updatedRecord = await saveEntityRecord(
				'root',
				'site',
				{ [ settingName ]: apiKey },
				{ throwOnError: true }
			);

			const record = updatedRecord as
				| Record< string, string >
				| undefined;
			const returnedKey = record?.[ settingName ];
			if (
				apiKey &&
				( returnedKey === previousApiKey || ! returnedKey )
			) {
				throw new Error(
					'It was not possible to connect to the provider using this key.'
				);
			}

			setConnectedState( true );
			createSuccessNotice(
				sprintf(
					/* translators: %s: connector name. */
					__( '%s connected successfully.', 'dp-ai-providers' ),
					connectorName
				),
				{
					id: 'connector-connect-success',
					type: 'snackbar',
				}
			);
		} catch ( error ) {
			console.error( 'Failed to save API key:', error );
			throw error;
		}
	};

	const removeApiKey = async () => {
		try {
			await saveEntityRecord(
				'root',
				'site',
				{ [ settingName ]: '' },
				{ throwOnError: true }
			);
			setConnectedState( false );
			createSuccessNotice(
				sprintf(
					/* translators: %s: connector name. */
					__( '%s disconnected.', 'dp-ai-providers' ),
					connectorName
				),
				{
					id: 'connector-disconnect-success',
					type: 'snackbar',
				}
			);
		} catch ( error ) {
			console.error( 'Failed to remove API key:', error );
			createErrorNotice(
				sprintf(
					/* translators: %s: connector name. */
					__( 'Failed to disconnect %s.', 'dp-ai-providers' ),
					connectorName
				),
				{
					id: 'connector-disconnect-error',
					type: 'snackbar',
				}
			);
			throw error;
		}
	};

	return {
		pluginStatus,
		canInstallPlugins,
		canActivatePlugins,
		isExpanded,
		setIsExpanded,
		isBusy,
		isConnected,
		currentApiKey,
		keySource,
		handleButtonClick,
		getButtonLabel,
		saveApiKey,
		removeApiKey,
	};
}
