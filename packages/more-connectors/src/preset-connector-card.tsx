import { useRef, useState, useEffect } from '@wordpress/element';
import {
	__experimentalHStack as HStack,
	Button as ComponentsButton,
} from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { Button } from '@wordpress/ui';
import { __, sprintf } from '@wordpress/i18n';
import {
	ConnectorItem,
	DefaultConnectorSettings,
} from './core-bindings';
import {
	useConnectorPlugin,
	ConnectedBadge,
	PluginDirectoryLink,
	UnavailableActionBadge,
} from './use-connector-plugin';
import { getPresetProvidersFromModule } from './preset-loader';
import { ProviderModelsControl } from './provider-models-control';

const PRESET_PROVIDERS = getPresetProvidersFromModule();

export const PresetConnectorCard = ( {
	name,
	description,
	logo,
	authentication,
	plugin,
	slug,
}: any ) => {
	const auth =
		authentication?.method === 'api_key' ? authentication : undefined;
	const settingName = auth?.settingName ?? '';
	const helpUrl = auth?.credentialsUrl ?? undefined;
	const pluginFile = plugin?.file?.replace( /\.php$/, '' );
	const pluginSlug = pluginFile?.includes( '/' )
		? pluginFile.split( '/' )[ 0 ]
		: pluginFile;

	let helpLabel: string | undefined;
	try {
		if ( helpUrl ) {
			helpLabel = new URL( helpUrl ).hostname;
		}
	} catch {
		// Invalid URL — leave helpLabel undefined.
	}

	const {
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
	} = useConnectorPlugin( {
		file: plugin?.file,
		settingName,
		connectorName: name,
		isInstalled: plugin?.isInstalled,
		isActivated: plugin?.isActivated,
		keySource: auth?.keySource,
		initialIsConnected: auth?.isConnected,
	} );

	const isOllama = slug === 'ollama';
	const finalIsConnected = isConnected;
	const finalGetButtonLabel = () => {
		if ( isOllama ) {
			return isExpanded ? __( 'Cancel', 'dp-ai-providers' ) : __( 'Edit', 'dp-ai-providers' );
		}
		return getButtonLabel();
	};

	const isExternallyConfigured =
		keySource === 'env' || keySource === 'constant';
	const showUnavailableBadge =
		( pluginStatus === 'not-installed' && canInstallPlugins === false ) ||
		( pluginStatus === 'inactive' && canActivatePlugins === false );
	const showActionButton = ! showUnavailableBadge;

	const actionButtonRef = useRef< HTMLButtonElement >( null );

	// --- Custom Model Preferences Form State ---
	const { siteSettings } = useSelect( ( select ) => {
		const coreSelect = select( 'core' );
		return {
			siteSettings: coreSelect.getEntityRecord( 'root', 'site' ) as any,
		};
	} );
	const { saveEntityRecord } = useDispatch( 'core' ) as any;

	const sanitizedSlug = slug.replace( /-/g, '_' );
	const preferredOption = `dp_preset_${ sanitizedSlug }_preferred_models`;
	const preferred = siteSettings?.[ preferredOption ] || {};

	const [ isSaving, setIsSaving ] = useState( false );
	const [ message, setMessage ] = useState<{ type: 'error' | 'success'; text: string } | null>( null );
	const [ isEditingModels, setIsEditingModels ] = useState( false );
	const [ draftModels, setDraftModels ] = useState<{ text_generation: string[]; image_generation: string[] }>({
		text_generation: [],
		image_generation: [],
	});

	// Sync option settings when they load
	useEffect( () => {
		if ( siteSettings ) {
			setDraftModels( {
				text_generation: preferred.text_generation || [],
				image_generation: preferred.image_generation || [],
			} );
		}
	}, [ siteSettings, preferredOption ] );

	const handleCancel = () => {
		setDraftModels( {
			text_generation: preferred.text_generation || [],
			image_generation: preferred.image_generation || [],
		} );
		setIsEditingModels( false );
		setMessage( null );
	};

	const handleSavePreferences = async () => {
		setIsSaving( true );
		setMessage( null );
		try {
			await saveEntityRecord( 'root', 'site', {
				[ preferredOption ]: draftModels,
			}, { throwOnError: true } );

			setIsEditingModels( false );

			const wpData = ( window as any ).wp?.data;
			if ( wpData ) {
				wpData.dispatch( 'core/notices' )?.createSuccessNotice(
					__( 'Model preferences saved successfully.', 'dp-ai-providers' ),
					{ type: 'snackbar' }
				);
			} else {
				setMessage( { type: 'success', text: __( 'Model preferences saved successfully.', 'dp-ai-providers' ) } );
			}
		} catch ( error: any ) {
			console.error( 'Failed to save model preferences:', error );
			setMessage( { type: 'error', text: error.message || __( 'Failed to save model preferences.', 'dp-ai-providers' ) } );
		} finally {
			setIsSaving( false );
		}
	};

	return (
		<ConnectorItem
			className={
				pluginSlug ? `connector-item--${ pluginSlug }` : undefined
			}
			logo={ logo }
			name={ name }
			description={ description }
			actionArea={
				<HStack spacing={ 3 } expanded={ false }>
					{ finalIsConnected && <ConnectedBadge /> }
					{ showUnavailableBadge &&
						( pluginSlug ? (
							<PluginDirectoryLink slug={ pluginSlug } />
						) : (
							<UnavailableActionBadge />
						) ) }
					{ showActionButton && (
						<ComponentsButton
							ref={ actionButtonRef }
							variant={
								isExpanded || finalIsConnected || isOllama
									? 'tertiary'
									: 'secondary'
							}
							size="compact"
							onClick={ handleButtonClick }
							disabled={ pluginStatus === 'checking' || isBusy }
							isBusy={ isBusy }
							accessibleWhenDisabled
						>
							{ finalGetButtonLabel() }
						</ComponentsButton>
					) }
				</HStack>
			}
		>
			{ isExpanded && pluginStatus === 'active' && (
				<>
					{ ! isOllama && (
						<DefaultConnectorSettings
							key={ isConnected ? 'connected' : 'setup' }
							initialValue={
								isExternallyConfigured
									? '••••••••••••••••'
									: currentApiKey
							}
							helpUrl={ helpUrl }
							helpLabel={ helpLabel }
							readOnly={ isConnected || isExternallyConfigured }
							keySource={ keySource }
							onRemove={
								isExternallyConfigured
									? undefined
									: async () => {
											await removeApiKey();
											actionButtonRef.current?.focus();
									  }
							}
							onSave={ async ( apiKey: string ) => {
								await saveApiKey( apiKey );
								setIsExpanded( false );
								actionButtonRef.current?.focus();
							} }
						/>
					) }

					{/* === Custom content injected below DefaultConnectorSettings === */}
					{ ( finalIsConnected || isOllama ) && (
						<div
							className="dp-custom-render-placeholder"
							style={ {
								marginTop: '16px',
								width: '100%',
								boxSizing: 'border-box'
							} }
						>
							<div style={ { fontWeight: 600, fontSize: '13px', marginBottom: '12px', display: 'flex', alignItems: 'center', justifyContent: 'space-between' } }>
								<span>{ __( 'Model Preferences', 'dp-ai-providers' ) }</span>
							</div>

								<div style={ { display: 'flex', flexDirection: 'column', gap: '16px' } }>
									<ProviderModelsControl
										providerId={ slug }
										value={ draftModels }
										onChange={ setDraftModels }
										isExpanded={ isEditingModels }
										onExpandedChange={ setIsEditingModels }
										credentialKey={ currentApiKey }
									/>

									{ isEditingModels && (
										<div style={ { display: 'flex', alignItems: 'center', gap: '12px', marginTop: '4px' } }>
											<Button
												variant="solid"
												tone="brand"
												onClick={ handleSavePreferences }
												loading={ isSaving }
											>
												{ __( 'Save', 'dp-ai-providers' ) }
											</Button>
											<Button
												variant="outline"
												onClick={ handleCancel }
												disabled={ isSaving }
											>
												{ __( 'Cancel', 'dp-ai-providers' ) }
											</Button>
											{ message && (
												<span
													style={ {
														fontSize: '12px',
														color: message.type === 'error' ? '#cc1818' : '#00a32a',
													} }
												>
													{ message.text }
												</span>
											) }
										</div>
									) }
								</div>
						</div>
					) }
				</>
			) }
		</ConnectorItem>
	);
};
