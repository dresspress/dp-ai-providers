import { useEffect, useState } from '@wordpress/element';
import { FormTokenField, Button, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { getPresetProvidersFromModule } from './preset-loader';

const PRESET_PROVIDERS = getPresetProvidersFromModule();

interface ModelsByCapability {
	text_generation: string[];
	image_generation: string[];
}

interface ProviderModelsControlProps {
	providerId: string;
	value: ModelsByCapability;
	onChange: ( value: ModelsByCapability ) => void;
	isExpanded: boolean;
	onExpandedChange: ( isExpanded: boolean ) => void;
	credentialKey?: string;
}

interface ModelEntry {
	id: string;
	name: string;
	capabilities: string[];
}

/**
 * Reusable control for selecting preferred models per capability.
 *
 * Toggles an expanded edit panel. Dynamically and lazily fetches
 * model recommendations from our secure REST endpoint only when
 * the user clicks to configure/edit.
 */
export const ProviderModelsControl = ( {
	providerId,
	value,
	onChange,
	isExpanded,
	onExpandedChange,
	credentialKey,
}: ProviderModelsControlProps ) => {
	const [ isLoading, setIsLoading ] = useState( false );
	const [ textModels, setTextModels ] = useState< string[] >( [] );
	const [ imageModels, setImageModels ] = useState< string[] >( [] );
	const [ hasLoaded, setHasLoaded ] = useState( false );
	const [ fetchFailed, setFetchFailed ] = useState( false );

	useEffect( () => {
		setHasLoaded( false );
		setFetchFailed( false );
		setTextModels( [] );
		setImageModels( [] );
	}, [ providerId, credentialKey ] );

	// Resolve declared capabilities statically (for preset) or default to all capabilities (for custom)
	const preset = PRESET_PROVIDERS.find( ( p ) => p.slug === providerId );
	const declaredCapabilities = preset?.capabilities ?? [ 'text_generation', 'image_generation' ];

	const handleConfigureClick = async () => {
		onExpandedChange( true );
		if ( hasLoaded ) return;

		setIsLoading( true );
		setFetchFailed( false );

		interface ProviderModelsResponse {
			success: boolean;
			source: string;
			models: ModelEntry[];
		}

		try {
			const response = await apiFetch< ProviderModelsResponse >( {
				path: `/dp-ai/v1/providers/${ providerId }/models`,
			} );

			const allModels = response.models || [];
			const txt = allModels
				.filter( ( m ) => m.capabilities.includes( 'text_generation' ) )
				.map( ( m ) => m.id );
			const img = allModels
				.filter( ( m ) => m.capabilities.includes( 'image_generation' ) )
				.map( ( m ) => m.id );

			setTextModels( txt );
			setImageModels( img );
			setHasLoaded( true );
		} catch ( error ) {
			console.error(
				`Failed to load models for ${ providerId }:`,
				error
			);
			setFetchFailed( true );
		} finally {
			setIsLoading( false );
		}
	};


	const showTextSummary = declaredCapabilities.includes( 'text_generation' ) && ( value.text_generation?.length ?? 0 ) > 0;
	const showImageSummary = declaredCapabilities.includes( 'image_generation' ) && ( value.image_generation?.length ?? 0 ) > 0;
	const hasConfigured = showTextSummary || showImageSummary;

	// 1. Collapsed state: Show summary of saved preferences and an Edit/Configure button
	if ( ! isExpanded && ! isLoading ) {
		return (
			<div className="dp-provider-models-collapsed" style={ { padding: '4px 0' } }>
				{ hasConfigured ? (
					<div style={ { marginBottom: '16px', fontSize: '13px', color: '#555', lineHeight: 1.5 } }>
						{ showTextSummary && (
							<div style={ { marginBottom: '6px' } }>
								<strong style={ { color: '#1e1e1e' } }>{ __( 'Text Models:', 'dp-ai-providers' ) }</strong>{ ' ' }
								{ value.text_generation?.join( ', ' ) }
							</div>
						) }
						{ showImageSummary && (
							<div>
								<strong style={ { color: '#1e1e1e' } }>{ __( 'Image Models:', 'dp-ai-providers' ) }</strong>{ ' ' }
								{ value.image_generation?.join( ', ' ) }
							</div>
						) }
					</div>
				) : (
					<div style={ { marginBottom: '16px', fontSize: '12px', color: '#757575', fontStyle: 'italic' } }>
						{ __( 'No custom model preferences configured. Using provider defaults.', 'dp-ai-providers' ) }
					</div>
				) }
				<Button
					variant="secondary"
					size="small"
					onClick={ handleConfigureClick }
				>
					{ hasConfigured
						? __( 'Edit Preferences', 'dp-ai-providers' )
						: __( 'Configure Preferences', 'dp-ai-providers' ) }
				</Button>
			</div>
		);
	}

	// 2. Loading state: Render a premium native Spinner
	if ( isLoading ) {
		return (
			<div className="dp-provider-models-loading" style={ { display: 'flex', alignItems: 'center', gap: '8px', padding: '12px 0', color: '#757575', fontSize: '13px' } }>
				<Spinner />
				<span>{ __( 'Loading models…', 'dp-ai-providers' ) }</span>
			</div>
		);
	}

	// 3. Error state: Render retry instructions
	if ( fetchFailed ) {
		return (
			<div className="dp-provider-models-error" style={ { padding: '8px 0', fontSize: '13px' } }>
				<div style={ { color: '#cc1818', marginBottom: '12px' } }>
					{ __( 'Failed to load models. Please verify your credentials and try again.', 'dp-ai-providers' ) }
				</div>
				<Button
					variant="secondary"
					size="small"
					onClick={ handleConfigureClick }
				>
					{ __( 'Retry Loading', 'dp-ai-providers' ) }
				</Button>
			</div>
		);
	}

	// 4. Successful load: Determine which fields should be rendered based on active model support AND declared capabilities
	const showText = declaredCapabilities.includes( 'text_generation' ) && ( textModels.length > 0 || ( value.text_generation?.length ?? 0 ) > 0 );
	const showImage = declaredCapabilities.includes( 'image_generation' ) && ( imageModels.length > 0 || ( value.image_generation?.length ?? 0 ) > 0 );

	if ( hasLoaded && ! showText && ! showImage ) {
		return (
			<div className="dp-provider-models-empty" style={ { padding: '8px 0', color: '#757575', fontSize: '13px', fontStyle: 'italic' } }>
				<span>{ __( 'No models available.', 'dp-ai-providers' ) }</span>
			</div>
		);
	}

	return (
		<div className="dp-provider-models-expanded" style={ { display: 'flex', flexDirection: 'column', gap: '16px' } }>
			{ showText && (
				<FormTokenField
					label={ __( 'Text Generation', 'dp-ai-providers' ) }
					help={ __(
						'The order reflects the fallback priority.',
						'dp-ai-providers'
					) }
					value={ value.text_generation || [] }
					suggestions={ textModels }
					maxSuggestions={ 20 }
					__experimentalExpandOnFocus
					onChange={ ( tokens ) => {
						onChange( {
							...value,
							text_generation: tokens as string[],
						} );
					} }
				/>
			) }
			{ showImage && (
				<FormTokenField
					label={ __( 'Image Generation', 'dp-ai-providers' ) }
					value={ value.image_generation || [] }
					suggestions={ imageModels }
					maxSuggestions={ 20 }
					__experimentalExpandOnFocus
					onChange={ ( tokens ) => {
						onChange( {
							...value,
							image_generation: tokens as string[],
						} );
					} }
				/>
			) }
		</div>
	);
};
