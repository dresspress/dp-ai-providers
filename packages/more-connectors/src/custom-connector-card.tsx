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
import { ConnectedBadge } from './use-connector-plugin';
import { ProviderModelsControl } from './provider-models-control';

export const CustomConnectorCard = ( {
	name,
	description,
	logo,
	slug,
}: {
	name: string;
	description: string;
	logo?: string;
	slug: string;
} ) => {
	const sanitizedSlug = slug.replace( /-/g, '_' );
	const apiKeyOption = `connectors_ai_dp_custom_${ sanitizedSlug }_api_key`;

	const [ isExpanded, setIsExpanded ] = useState( false );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ message, setMessage ] = useState<{ type: 'error' | 'success'; text: string } | null>( null );

	const { siteSettings } = useSelect( ( select ) => {
		const coreSelect = select( 'core' );
		return {
			siteSettings: coreSelect.getEntityRecord( 'root', 'site' ) as any,
		};
	} );

	const { saveEntityRecord } = useDispatch( 'core' ) as any;

	const currentApiKey = siteSettings?.[ apiKeyOption ] || '';
	const isConnected = !! currentApiKey;

	const customProvidersRaw = siteSettings?.dp_ai_custom_providers;
	let customProviders: any[] = [];
	if ( typeof customProvidersRaw === 'string' ) {
		try {
			customProviders = JSON.parse( customProvidersRaw );
		} catch {}
	} else if ( Array.isArray( customProvidersRaw ) ) {
		customProviders = customProvidersRaw;
	}

	const provider = customProviders.find( ( p: any ) => p.slug === slug ) || {};
	const preferred = provider.preferred_models || {};

	const [ draftModels, setDraftModels ] = useState<{ text_generation: string[]; image_generation: string[] }>({
		text_generation: [],
		image_generation: [],
	});

	const [ isEditingModels, setIsEditingModels ] = useState( false );

	// Sync local draft preferred models when option settings load
	useEffect( () => {
		if ( siteSettings && provider ) {
			setDraftModels( {
				text_generation: preferred.text_generation || [],
				image_generation: preferred.image_generation || [],
			} );
		}
	}, [ siteSettings, slug ] );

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
			const updatedProviders = customProviders.map( ( p: any ) => {
				if ( p.slug === slug ) {
					return {
						...p,
						preferred_models: draftModels,
					};
				}
				return p;
			} );

			await saveEntityRecord( 'root', 'site', {
				dp_ai_custom_providers: updatedProviders,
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
			console.error( 'Failed to save custom model preferences:', error );
			setMessage( { type: 'error', text: error.message || __( 'Failed to save model preferences.', 'dp-ai-providers' ) } );
		} finally {
			setIsSaving( false );
		}
	};

	const saveApiKey = async ( apiKey: string ) => {
		try {
			await saveEntityRecord( 'root', 'site', {
				[ apiKeyOption ]: apiKey,
			}, { throwOnError: true } );

			const wpData = ( window as any ).wp?.data;
			if ( wpData ) {
				wpData.dispatch( 'core/notices' )?.createSuccessNotice(
					sprintf( __( '%s connected successfully.', 'dp-ai-providers' ), name ),
					{ type: 'snackbar' }
				);
			}
		} catch ( error ) {
			console.error( 'Failed to save custom API key:', error );
			throw error;
		}
	};

	const removeApiKey = async () => {
		try {
			await saveEntityRecord( 'root', 'site', {
				[ apiKeyOption ]: '',
			}, { throwOnError: true } );

			const wpData = ( window as any ).wp?.data;
			if ( wpData ) {
				wpData.dispatch( 'core/notices' )?.createSuccessNotice(
					sprintf( __( '%s disconnected.', 'dp-ai-providers' ), name ),
					{ type: 'snackbar' }
				);
			}
		} catch ( error ) {
			console.error( 'Failed to remove custom API key:', error );
			throw error;
		}
	};

	return (
		<ConnectorItem
			logo={ logo }
			name={ name }
			description={ description }
			actionArea={
				<HStack spacing={ 3 } expanded={ false }>
					{ isConnected && <ConnectedBadge /> }
					<ComponentsButton
						variant={ isExpanded || isConnected ? 'tertiary' : 'secondary' }
						size="compact"
						onClick={ () => setIsExpanded( ! isExpanded ) }
					>
						{ isExpanded ? __( 'Cancel', 'dp-ai-providers' ) : ( isConnected ? __( 'Edit', 'dp-ai-providers' ) : __( 'Set up', 'dp-ai-providers' ) ) }
					</ComponentsButton>
				</HStack>
			}
		>
			{ isExpanded && (
				<>
					<DefaultConnectorSettings
						key={ isConnected ? 'connected' : 'setup' }
						initialValue={ currentApiKey }
						readOnly={ isConnected }
						onRemove={ async () => {
							await removeApiKey();
						} }
						onSave={ async ( key: string ) => {
							await saveApiKey( key );
							setIsExpanded( false );
						} }
					/>

					{ isConnected && (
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
										providerId={ `dp-custom-${ slug }` }
										value={ draftModels }
										onChange={ setDraftModels }
										isExpanded={ isEditingModels }
										onExpandedChange={ setIsEditingModels }
										credentialKey={ `${ currentApiKey }:${ provider.base_url || '' }` }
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
